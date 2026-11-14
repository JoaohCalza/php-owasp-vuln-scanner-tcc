<?php

declare(strict_types=1);

namespace Clinica\Infra\Http;

final class Request
{
    private array $query;

    private array $body;

    private array $files;

    private string $method;

    public function __construct(array $query, array $body = [], array $files = [], string $method = 'GET')
    {
        $this->query = $query;
        $this->body = $body;
        $this->files = $files;
        $this->method = strtoupper($method);
    }

    public static function fromArrays(array $query, array $body = [], array $files = []): self
    {
        $method = $body === [] ? 'GET' : 'POST';

        return new self($query, $body, $files, $method);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function get(string $key, string $default = ''): string
    {
        $value = $this->body[$key] ?? $this->query[$key] ?? $default;

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->body[$key] ?? $this->query[$key] ?? null;

        if ($value === null || $value === '') {
            return $default;
        }

        return (int) $value;
    }

    public function bool(string $key): bool
    {
        $value = $this->body[$key] ?? $this->query[$key] ?? null;

        return in_array($value, ['1', 'on', 'true', 'sim'], true);
    }

    public function date(string $key, ?string $default = null): ?string
    {
        $value = $this->get($key);
        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            return $default;
        }

        return $value;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->body) || array_key_exists($key, $this->query);
    }

    public function only(string ...$keys): array
    {
        $values = [];
        foreach ($keys as $key) {
            $values[$key] = $this->get($key);
        }

        return $values;
    }

    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;

        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }

        return $file;
    }

    public function page(): int
    {
        return max(1, $this->int('pagina', 1));
    }
}
