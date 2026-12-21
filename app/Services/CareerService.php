<?php
declare(strict_types=1);
namespace Broken\Services;

use Broken\Core\{
    Audit,
    Cache,
    Database,
    ListQuery,
    Locale,
    Request,
    ValidationException,
    Validator,
};

final class CareerService
{
    public const STATUSES = ["draft", "open", "closed"];
    public const DEPARTMENTS = [
        "development",
        "art",
        "testing",
        "community",
        "operations",
        "other",
    ];
    public const ENGAGEMENTS = ["paid", "contract", "volunteer", "unspecified"];
    public const WORK_FORMATS = ["remote", "hybrid", "onsite", "unspecified"];
    public const APPLICATION_STATUSES = [
        "new",
        "reviewing",
        "contacted",
        "accepted",
        "declined",
        "archived",
    ];
    public const APPLICATION_KINDS = ["vacancy", "general", "franchise", "sponsorship"];
    public const CONSENT_VERSION = "career-intake-2026-11";

    public static function listing(Request $request): array
    {
        $config = [
            "searchable" => ["v.title_uk", "v.title_en", "v.slug"],
            "sortable" => [
                "id" => "v.id",
                "created_at" => "v.created_at",
                "updated_at" => "v.updated_at",
                "status" => "v.status",
            ],
            "default_sort" => "updated_at",
            "filters" => ["status" => "v.status", "department" => "v.department"],
            "date_column" => "v.created_at",
        ];
        $query = ListQuery::from($request, $config);
        $parts = $query->compose($config);
        $where =
            $parts["where"] .
            ($parts["where"] === "" ? " WHERE " : " AND ") .
            "v.archived_at IS NULL";
        $total =
            (int) (Database::one(
                "SELECT COUNT(*) AS total FROM career_vacancies v" . $where,
                $parts["params"],
            )["total"] ?? 0);
        $rows = Database::all(
            "SELECT v.* FROM career_vacancies v" . $where . $parts["order"] . $parts["limit"],
            $parts["params"],
        );
        return ["rows" => array_map(self::decorate(...), $rows), "meta" => $query->meta($total)];
    }

    public static function find(int $id): array
    {
        return self::decorate(ServiceHelper::findOrFail("career_vacancies", $id, "vacancy"));
    }

    public static function create(array $input, Request $request, int $actorId): array
    {
        $data = self::validate($input, null);
        $now = date("Y-m-d H:i:s");
        $data += [
            "published_at" => $data["status"] === "open" ? $now : null,
            "created_by" => $actorId,
            "updated_by" => $actorId,
            "created_at" => $now,
            "updated_at" => $now,
        ];
        $columns = array_keys($data);
        Database::execute(
            "INSERT INTO career_vacancies (" .
                implode(",", $columns) .
                ") VALUES (:" .
                implode(",:", $columns) .
                ")",
            $data,
        );
        $id = Database::lastInsertId();
        self::invalidate();
        Audit::log(
            "career.vacancy.created",
            "career_vacancy",
            $id,
            null,
            ["slug" => $data["slug"], "status" => $data["status"]],
            $request,
            $actorId,
        );
        return self::find($id);
    }

    public static function update(int $id, array $input, Request $request, int $actorId): array
    {
        $previous = self::find($id);
        if (!empty($previous["archived_at"])) {
            throw new ValidationException(["vacancy: запис архівовано"]);
        }
        if (
            !empty($previous["published_at"]) &&
            isset($input["slug"]) &&
            $input["slug"] !== $previous["slug"]
        ) {
            throw new ValidationException([
                "slug: адреса опублікованої ролі залишається незмінною",
            ]);
        }
        $data = self::validate(array_replace($previous, $input), $id);
        $now = date("Y-m-d H:i:s");
        $data += [
            "published_at" =>
                $previous["published_at"] ?: ($data["status"] === "open" ? $now : null),
            "updated_by" => $actorId,
            "updated_at" => $now,
        ];
        $set = implode(
            ",",
            array_map(static fn(string $key): string => $key . "=:" . $key, array_keys($data)),
        );
        Database::execute(
            "UPDATE career_vacancies SET " . $set . " WHERE id=:id",
            $data + ["id" => $id],
        );
        self::invalidate();
        Audit::log(
            "career.vacancy.updated",
            "career_vacancy",
            $id,
            ["status" => $previous["status"]],
            ["status" => $data["status"]],
            $request,
            $actorId,
        );
        return self::find($id);
    }

    public static function archive(int $id, Request $request, int $actorId): array
    {
        self::find($id);
        $now = date("Y-m-d H:i:s");
        Database::execute(
            "UPDATE career_vacancies SET status='closed',archived_at=:archived,updated_at=:updated,updated_by=:actor WHERE id=:id",
            ["archived" => $now, "updated" => $now, "actor" => $actorId, "id" => $id],
        );
        self::invalidate();
        Audit::log(
            "career.vacancy.archived",
            "career_vacancy",
            $id,
            null,
            null,
            $request,
            $actorId,
        );
        return self::find($id);
    }

    public static function publicOpen(?string $department = null): array
    {
        $params = ["now" => date("Y-m-d H:i:s")];
        $where = "status='open' AND archived_at IS NULL AND (closes_at IS NULL OR closes_at>:now)";
        if ($department !== null && in_array($department, self::DEPARTMENTS, true)) {
            $where .= " AND department=:department";
            $params["department"] = $department;
        }
        return array_map(
            self::decorate(...),
            Database::all(
                "SELECT * FROM career_vacancies WHERE " .
                    $where .
                    " ORDER BY published_at DESC,id DESC",
                $params,
            ),
        );
    }

    public static function publicBySlug(string $slug): ?array
    {
        $row = Database::one(
            "SELECT * FROM career_vacancies WHERE slug=:slug AND status IN ('open','closed') AND published_at IS NOT NULL AND archived_at IS NULL LIMIT 1",
            ["slug" => $slug],
        );
        return $row ? self::decorate($row) : null;
    }

    public static function isOpen(array $row): bool
    {
        return ($row["status"] ?? "") === "open" &&
            empty($row["archived_at"]) &&
            (empty($row["closes_at"]) || (string) $row["closes_at"] > date("Y-m-d H:i:s"));
    }

    public static function applications(Request $request): array
    {
        $config = [
            "searchable" => ["a.reference", "a.name", "a.contact", "a.project_name"],
            "sortable" => ["id" => "a.id", "created_at" => "a.created_at", "status" => "a.status"],
            "default_sort" => "created_at",
            "filters" => [
                "status" => "a.status",
                "kind" => "a.kind",
                "vacancy_id" => "a.vacancy_id",
            ],
            "date_column" => "a.created_at",
        ];
        $query = ListQuery::from($request, $config);
        $parts = $query->compose($config);
        $base = " FROM career_applications a LEFT JOIN career_vacancies v ON v.id=a.vacancy_id";
        $total =
            (int) (Database::one(
                "SELECT COUNT(*) AS total" . $base . $parts["where"],
                $parts["params"],
            )["total"] ?? 0);
        // Qualify the generic secondary sort when a joined vacancy also has an id.
        $order = preg_replace("/, id /", ", a.id ", $parts["order"]);
        $rows = Database::all(
            "SELECT a.*,v.title_uk AS vacancy_title_uk,v.title_en AS vacancy_title_en" .
                $base .
                $parts["where"] .
                $order .
                $parts["limit"],
            $parts["params"],
        );
        return ["rows" => $rows, "meta" => $query->meta($total)];
    }

    public static function findApplication(int $id): array
    {
        $row = Database::one(
            "SELECT a.*,v.title_uk AS vacancy_title_uk,v.title_en AS vacancy_title_en FROM career_applications a LEFT JOIN career_vacancies v ON v.id=a.vacancy_id WHERE a.id=:id",
            ["id" => $id],
        );
        if (!$row) {
            throw new ValidationException(["application: запис не знайдено"]);
        }
        return $row;
    }

    public static function updateApplication(
        int $id,
        array $input,
        Request $request,
        int $actorId,
    ): array {
        $old = self::findApplication($id);
        $data = [
            "status" => Validator::enum(
                $input["status"] ?? $old["status"],
                self::APPLICATION_STATUSES,
                "status",
            ),
            "internal_note" => Validator::nullableString(
                $input["internal_note"] ?? $old["internal_note"],
                6000,
                "internal_note",
            ),
            "assigned_admin_id" => Validator::nullableInt(
                $input["assigned_admin_id"] ?? $old["assigned_admin_id"],
                1,
                9999999999,
                "assigned_admin_id",
            ),
            "updated_at" => date("Y-m-d H:i:s"),
            "id" => $id,
        ];
        if (
            $data["assigned_admin_id"] !== null &&
            Database::one("SELECT id FROM users WHERE id=:id", [
                "id" => $data["assigned_admin_id"],
            ]) === null
        ) {
            throw new ValidationException(["assigned_admin_id: користувача не знайдено"]);
        }
        Database::execute(
            "UPDATE career_applications SET status=:status,internal_note=:internal_note,assigned_admin_id=:assigned_admin_id,updated_at=:updated_at WHERE id=:id",
            $data,
        );
        Audit::log(
            "career.application.updated",
            "career_application",
            $id,
            ["status" => $old["status"]],
            ["status" => $data["status"]],
            $request,
            $actorId,
        );
        return self::findApplication($id);
    }

    /** The caller owns CSRF/rate limiting. The returned record is private admin data. */
    public static function submitApplication(
        array $input,
        Request $request,
        ?int $userId,
        ?int $vacancyId = null,
    ): array {
        if (!Validator::boolean($input["consent"] ?? false)) {
            throw new ValidationException(["consent: потрібна згода на обробку заявки"]);
        }
        $kind =
            $vacancyId !== null
                ? "vacancy"
                : Validator::enum(
                    $input["kind"] ?? "general",
                    ["general", "franchise", "sponsorship"],
                    "kind",
                );
        $portfolio = Validator::url($input["portfolio_url"] ?? null, 500, "portfolio_url");
        if ($portfolio !== null && !preg_match("~^https?://~i", $portfolio)) {
            throw new ValidationException(["portfolio_url: потрібне повне http(s)-посилання"]);
        }
        $now = date("Y-m-d H:i:s");
        $data = [
            "reference" => "KRAI-" . strtoupper(bin2hex(random_bytes(6))),
            "kind" => $kind,
            "vacancy_id" => $vacancyId,
            "applicant_user_id" => $userId,
            "name" => Validator::string($input["name"] ?? "", 2, 120, "name"),
            "contact" => Validator::string($input["contact"] ?? "", 3, 190, "contact"),
            "project_name" => Validator::nullableString(
                $input["project_name"] ?? "",
                160,
                "project_name",
            ),
            "portfolio_url" => $portfolio,
            "experience" => Validator::nullableString(
                $input["experience"] ?? "",
                6000,
                "experience",
            ),
            "availability" => Validator::nullableString(
                $input["availability"] ?? "",
                500,
                "availability",
            ),
            "message" => Validator::string($input["message"] ?? "", 20, 6000, "message"),
            "locale" => Locale::current(),
            "consent_version" => self::CONSENT_VERSION,
            "consented_at" => $now,
            "created_at" => $now,
            "updated_at" => $now,
        ];
        $id = Database::transaction(static function () use ($data, $vacancyId): int {
            if ($vacancyId !== null) {
                $vacancy = Database::one("SELECT * FROM career_vacancies WHERE id=:id FOR UPDATE", [
                    "id" => $vacancyId,
                ]);
                if (!$vacancy || !self::isOpen($vacancy)) {
                    throw new ValidationException(["vacancy: набір на цю роль закрито"]);
                }
            }
            $columns = array_keys($data);
            Database::execute(
                "INSERT INTO career_applications (" .
                    implode(",", $columns) .
                    ") VALUES (:" .
                    implode(",:", $columns) .
                    ")",
                $data,
            );
            return Database::lastInsertId();
        });
        // Contact details and application text never enter the general audit log.
        Audit::log(
            "career.application.submitted",
            "career_application",
            $id,
            null,
            ["kind" => $kind, "vacancy_id" => $vacancyId],
            $request,
            $userId,
        );
        return self::findApplication($id);
    }

    private static function validate(array $input, ?int $id): array
    {
        $status = Validator::enum($input["status"] ?? "draft", self::STATUSES, "status");
        $title = is_scalar($input["title_uk"] ?? null) ? (string) $input["title_uk"] : "role";
        $slug = Validator::slug($input["slug"] ?? ServiceHelper::slugify($title), 120, "slug");
        $existing = Database::one("SELECT id FROM career_vacancies WHERE slug=:slug", [
            "slug" => $slug,
        ]);
        if ($existing && (int) $existing["id"] !== $id) {
            throw new ValidationException(["slug: цей slug уже зайнятий"]);
        }
        $data = [
            "slug" => $slug,
            "status" => $status,
            "department" => Validator::enum(
                $input["department"] ?? "other",
                self::DEPARTMENTS,
                "department",
            ),
            "game" => Validator::nullableString($input["game"] ?? "", 80, "game"),
            "engagement" => Validator::enum(
                $input["engagement"] ?? "unspecified",
                self::ENGAGEMENTS,
                "engagement",
            ),
            "work_format" => Validator::enum(
                $input["work_format"] ?? "unspecified",
                self::WORK_FORMATS,
                "work_format",
            ),
            "closes_at" => Validator::datetime($input["closes_at"] ?? null, "closes_at"),
        ];
        foreach (["uk", "en"] as $locale) {
            foreach (
                [
                    "title" => 180,
                    "summary" => 360,
                    "location" => 180,
                    "reward" => 500,
                    "time" => 500,
                    "responsibilities" => 10000,
                    "requirements" => 10000,
                    "offer" => 10000,
                    "application_note" => 6000,
                ]
                as $field => $max
            ) {
                $key = $field . "_" . $locale;
                $text = is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : "";
                if (strip_tags($text) !== $text) {
                    throw new ValidationException([
                        $key . ": використовуй звичайний текст без HTML",
                    ]);
                }
                $required =
                    $status === "open" &&
                    in_array(
                        $field,
                        ["title", "summary", "responsibilities", "requirements"],
                        true,
                    );
                $data[$key] = $required
                    ? Validator::string($text, $field === "title" ? 3 : 20, $max, $key)
                    : Validator::nullableString($text, $max, $key);
                if (in_array($field, ["title", "summary"], true)) {
                    $data[$key] ??= "";
                }
            }
        }
        if (
            $status === "open" &&
            $data["closes_at"] !== null &&
            $data["closes_at"] <= date("Y-m-d H:i:s")
        ) {
            throw new ValidationException(["closes_at: дата завершення має бути в майбутньому"]);
        }
        return $data;
    }

    private static function decorate(array $row): array
    {
        return [
            ...$row,
            "is_open" => self::isOpen($row),
            "effective_status" => self::isOpen($row)
                ? "open"
                : (($row["status"] ?? "") === "draft"
                    ? "draft"
                    : "closed"),
        ];
    }
    private static function invalidate(): void
    {
        Cache::forget("sitemap:v1");
        Cache::forget("atlas:sitemap:v1");
    }
}
