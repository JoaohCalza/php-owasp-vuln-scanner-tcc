<?php

declare(strict_types=1);

namespace Tcc\Tool;

/**
 * Executa o PHPStan sobre o projeto e devolve os problemas estruturais encontrados.
 * Apoio às categorias 7 (credenciais hardcoded) e 8 (criptografia insegura).
 */
final class PhpStanRunner implements ToolInterface
{
    public function __construct(
        private readonly string $binary = __DIR__ . '/../../vendor/bin/phpstan',
    ) {
    }

    public function name(): string
    {
        return 'phpstan';
    }

    public function version(): string
    {
        return trim(ProcessRunner::run([PHP_BINARY, $this->binary, '--version'])['stdout']);
    }

    public function run(string $projectDir): array
    {
        // TODO: rodar "analyse --error-format=json --no-progress -c config/phpstan.neon <dir>"
        // e decodificar a saída.
        return [];
    }
}
