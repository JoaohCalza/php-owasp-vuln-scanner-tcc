<?php

declare(strict_types=1);

namespace Tcc\Tool;

/**
 * Executa o Psalm em modo --taint-analysis sobre o projeto e devolve os fluxos source -> sink encontrados
 * (base das categorias 1 a 6: SQLi, XSS, Command/Code Injection, File Inclusion, Path Traversal),
 * inclusive os que atravessam vários arquivos.
 */
final class PsalmRunner implements ToolInterface
{
    public function __construct(
        private readonly string $binary = __DIR__ . '/../../vendor/bin/psalm',
    ) {
    }

    public function name(): string
    {
        return 'psalm';
    }

    public function version(): string
    {
        return trim(ProcessRunner::run([PHP_BINARY, $this->binary, '--version'])['stdout']);
    }

    public function run(string $projectDir): array
    {
        // TODO: gerar a config a partir de config/psalm.xml, rodar com
        // --taint-analysis --output-format=json --no-cache e decodificar a saída.
        return [];
    }
}
