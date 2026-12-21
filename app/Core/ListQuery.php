<?php

declare(strict_types=1);

namespace Broken\Core;

/**
 * Shared search / filter / sort / pagination convention for every admin list
 * endpoint. Build it from a Request plus a per-entity config with whitelisted
 * columns, then compose the SQL from its parts — no client input ever reaches
 * SQL outside of bound parameters and the whitelists below.
 */
final class ListQuery
{
    private function __construct(
        public readonly string $q,
        public readonly int $page,
        public readonly int $limit,
        public readonly string $sort,
        public readonly string $direction,
        /** @var array<string, string> */
        public readonly array $filters,
        public readonly ?string $dateFrom,
        public readonly ?string $dateTo,
    ) {
    }

    /**
     * @param Request $request
     * @param array<string, mixed> $config {
     *   searchable: list<string> qualified columns matched with LIKE,
     *   sortable: array<string, string> alias => "Table.column",
     *   default_sort: string alias,
     *   filters: array<string, string> filter name => qualified column,
     *   date_column: ?string qualified column for date_from/date_to,
     * }
     */
    public static function from(Request $request, array $config): self
    {
        $q = mb_substr($request->string('q'), 0, 80);
        $page = max(1, (int) $request->input('page', 1));
        $limit = min(100, max(1, (int) $request->input('limit', 20)));

        $sortable = is_array($config['sortable'] ?? null) ? $config['sortable'] : [];
        $sort = (string) $request->string('sort', (string) ($config['default_sort'] ?? ''));
        if ($sort === '' || !isset($sortable[$sort])) {
            $sort = (string) array_key_first($sortable !== [] ? $sortable : ['id' => 'id']);
        }
        $direction = strtolower($request->string('direction', 'desc')) === 'asc' ? 'ASC' : 'DESC';

        $filters = [];
        foreach (is_array($config['filters'] ?? null) ? $config['filters'] : [] as $name => $column) {
            $value = $request->string($name);
            if ($value !== '') {
                $filters[(string) $name] = $value;
            }
        }

        $dateColumn = $config['date_column'] ?? null;
        $dateFrom = null;
        $dateTo = null;
        if (is_string($dateColumn) && $dateColumn !== '') {
            $from = trim((string) $request->string('date_from'));
            $to = trim((string) $request->string('date_to'));
            $dateFrom = $from !== '' && strtotime($from) !== false ? date('Y-m-d 00:00:00', strtotime($from)) : null;
            $dateTo = $to !== '' && strtotime($to) !== false ? date('Y-m-d 23:59:59', strtotime($to)) : null;
        }

        return new self($q, $page, $limit, $sort, $direction, $filters, $dateFrom, $dateTo);
    }

    /**
     * Composes [whereSql, orderSql, limitSql, params] for a query. Whitelists
     * come from $config exactly as passed to from().
     *
     * @param array<string, mixed> $config
     * @return array{where: string, order: string, limit: string, params: array<string, mixed>}
     */
    public function compose(array $config): array
    {
        $params = [];
        $where = [];

        foreach (is_array($config['searchable'] ?? null) ? $config['searchable'] : [] as $index => $column) {
            if ($this->q !== '') {
                $key = 'lq_q' . $index;
                $where[] = $column . ' LIKE :' . $key;
                $params[$key] = '%' . $this->q . '%';
            }
        }
        // Collapse duplicate q-conditions into one OR group.
        if ($this->q !== '' && $where !== []) {
            $where = ['(' . implode(' OR ', $where) . ')'];
        }

        foreach ($this->filters as $name => $value) {
            $column = $config['filters'][$name] ?? null;
            if (is_string($column) && $column !== '') {
                $key = 'lq_f_' . preg_replace('/[^a-z0-9_]/', '', $name) . '';
                $where[] = $column . ' = :' . $key;
                $params[$key] = $value;
            }
        }

        $dateColumn = $config['date_column'] ?? null;
        if (is_string($dateColumn) && $dateColumn !== '') {
            if ($this->dateFrom !== null) {
                $where[] = $dateColumn . ' >= :lq_date_from';
                $params['lq_date_from'] = $this->dateFrom;
            }
            if ($this->dateTo !== null) {
                $where[] = $dateColumn . ' <= :lq_date_to';
                $params['lq_date_to'] = $this->dateTo;
            }
        }

        $sortable = is_array($config['sortable'] ?? null) ? $config['sortable'] : [];
        $column = $sortable[$this->sort] ?? (string) array_key_first($sortable !== [] ? $sortable : ['id' => 'id']);
        // Secondary id sort keeps pagination deterministic.
        $order = ' ORDER BY ' . $column . ' ' . $this->direction . ', id ' . $this->direction;
        $limit = ' LIMIT ' . $this->limit . ' OFFSET ' . (($this->page - 1) * $this->limit);

        return [
            'where' => $where === [] ? '' : ' WHERE ' . implode(' AND ', $where),
            'order' => $order,
            'limit' => $limit,
            'params' => $params,
        ];
    }

    /** @return array<string, mixed> */
    public function meta(int $total): array
    {
        return [
            'page' => $this->page,
            'limit' => $this->limit,
            'total' => $total,
            'pages' => (int) max(1, ceil($total / $this->limit)),
            'sort' => $this->sort,
            'direction' => strtolower($this->direction),
            'q' => $this->q,
        ];
    }
}
