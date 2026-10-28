<?php

declare(strict_types=1);

namespace Loja\Support;

use Closure;
use RuntimeException;

/**
 * Contêiner de serviços minimalista com resolução preguiçosa e cache de instâncias.
 * Mantém o acoplamento baixo entre as páginas e a camada de serviços.
 */
final class Container
{
    /** @var array<string, Closure> */
    private array $factories = [];

    /** @var array<string, mixed> */
    private array $instances = [];

    public function set(string $id, Closure $factory): void
    {
        $this->factories[$id] = $factory;
    }

    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }

        if (!isset($this->factories[$id])) {
            throw new RuntimeException("Serviço não registrado: {$id}");
        }

        return $this->instances[$id] = ($this->factories[$id])($this);
    }

    public function has(string $id): bool
    {
        return isset($this->factories[$id]);
    }
}
