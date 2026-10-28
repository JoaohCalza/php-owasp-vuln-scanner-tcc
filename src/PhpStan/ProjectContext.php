<?php

declare(strict_types=1);

namespace Tcc\PhpStan;

/**
 * Pasta raiz do projeto analisado, para as regras que rodam dentro do PHPStan saberem o caminho relativo de cada
 * arquivo (a regra que decide se um .php é arquivo de configuração olha o nome e as pastas dentro do projeto, e não
 * as pastas de fora dele). O PhpStanRunner registra este serviço na configuração gerada, com a raiz como argumento.
 */
final class ProjectContext
{
    private readonly string $root;

    public function __construct(string $projectRoot)
    {
        $this->root = rtrim(str_replace('\\', '/', $projectRoot), '/');
    }

    /** Caminho relativo à raiz, com "/", ou null se o arquivo estiver fora do projeto. */
    public function relative(string $absolutePath): ?string
    {
        $path = str_replace('\\', '/', $absolutePath);

        return str_starts_with($path, $this->root . '/') ? substr($path, strlen($this->root) + 1) : null;
    }
}
