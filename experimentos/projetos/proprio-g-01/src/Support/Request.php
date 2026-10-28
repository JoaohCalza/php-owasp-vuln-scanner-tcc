<?php

declare(strict_types=1);

namespace Loja\Support;

/**
 * Leitura conveniente dos dados da requisição. Oferece acessores tipados sobre as
 * superglobais, sem alterar o conteúdo (a validação e o escape ficam a cargo de quem usa).
 */
final class Request
{
    public function method(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }

    public function query(string $key, ?string $default = null): ?string
    {
        return isset($_GET[$key]) ? (string) $_GET[$key] : $default;
    }

    public function post(string $key, ?string $default = null): ?string
    {
        return isset($_POST[$key]) ? (string) $_POST[$key] : $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? null;

        return $value === null ? $default : (int) $value;
    }

    public function has(string $key): bool
    {
        return isset($_POST[$key]) || isset($_GET[$key]);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return array_merge($_GET, $_POST);
    }

    public function path(): string
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $position = strpos($uri, '?');

        return $position === false ? $uri : substr($uri, 0, $position);
    }
}
