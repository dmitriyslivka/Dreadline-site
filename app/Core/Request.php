<?php

declare(strict_types=1);

namespace Broken\Core;

final class Request
{
    /** @var array<string, mixed>|false */
    private mixed $jsonCache = false;

    /** @param array<string, mixed> $query @param array<string, mixed> $body */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query,
        private readonly array $body,
        private readonly ?string $rawBodyOverride = null,
    ) {
    }

    public static function capture(): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = rawurldecode((string) (parse_url($uri, PHP_URL_PATH) ?: '/'));
        $path = '/' . trim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            $path,
            $_GET,
            $_POST,
        );
    }

    public function withPath(string $path): self
    {
        return new self($this->method, $path, $this->query, $this->body);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->json()[$key] ?? $this->query[$key] ?? $default;
    }

    /**
     * Parsed JSON request body (admin API / webhook payloads). Empty for
     * regular form posts, so legacy routes are unaffected.
     *
     * @return array<string, mixed>
     */
    public function json(): array
    {
        if ($this->jsonCache === false) {
            $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
            $raw = $this->rawBody();
            $decoded = str_contains($contentType, 'json') && $raw !== ''
                ? json_decode($raw, true)
                : null;
            $this->jsonCache = is_array($decoded) ? $decoded : [];
        }
        return $this->jsonCache;
    }

    public function header(string $name): string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $value = (string) ($_SERVER[$key] ?? '');
        if ($value === '' && str_contains($name, '-')) {
            $value = (string) ($_SERVER[str_replace('-', '_', strtoupper($name))] ?? '');
        }
        return trim($value);
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->input($key, $default);
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    public function rawBody(): string
    {
        if ($this->rawBodyOverride !== null) {
            return $this->rawBodyOverride;
        }
        $body = file_get_contents('php://input');
        return is_string($body) ? $body : '';
    }
}
