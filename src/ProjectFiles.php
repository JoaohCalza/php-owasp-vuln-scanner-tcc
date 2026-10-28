<?php

declare(strict_types=1);

namespace Tcc;

use FilesystemIterator;
use InvalidArgumentException;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Filtro de arquivos do projeto analisado. É compartilhado por todos que precisam ver o MESMO conjunto de arquivos:
 * a extração do upload (app/ZipExtractor.php), as métricas do dataset (bin/project-stats) e a montagem da entrada da
 * IA nos experimentos. Assim o algoritmo e a IA recebem exatamente os mesmos arquivos.
 *
 * Também define a regra de contagem de linhas, a mesma do analisador léxico do PHP ("\r\n", "\r" ou "\n"), para que
 * "linha N" signifique o mesmo no algoritmo, no gabarito, nas métricas e na entrada numerada da IA.
 */
final class ProjectFiles
{
    /**
     * Extensões aceitas: código PHP e os arquivos de configuração que o algoritmo lê (credenciais em configs,
     * categoria 7): .env (e .env.*), .ini, .yml/.yaml e .json. Decidido em 27/10/2026: .xml, .neon e .conf ficam de
     * fora, porque o algoritmo não os lê e a IA não deve receber o que ele não analisa. Isso também impede que o
     * psalm.xml ou o phpstan.neon de um upload cheguem ao disco.
     */
    public const ALLOWED_EXTENSIONS = [
        'php', 'phtml', 'inc', 'ini', 'yml', 'yaml', 'json', 'env',
    ];

    /** Extensões tratadas como código PHP (contagem de arquivos e linhas do projeto, grafo de includes). */
    public const PHP_EXTENSIONS = ['php', 'phtml', 'inc'];

    /** Pastas ignoradas em qualquer nível (dependências e metadados de versionamento). */
    public const IGNORED_DIRS = ['vendor', '.git', 'node_modules'];

    /** Diz se um caminho relativo (com "/") entra na análise. */
    public static function isWanted(string $relativePath): bool
    {
        foreach (explode('/', $relativePath) as $part) {
            if (in_array($part, self::IGNORED_DIRS, true)) {
                return false;
            }
        }

        $file = basename($relativePath);

        return str_starts_with($file, '.env')
            || in_array(self::extension($file), self::ALLOWED_EXTENSIONS, true);
    }

    /** Diz se o arquivo é código PHP (pela extensão). */
    public static function isPhp(string $path): bool
    {
        return in_array(self::extension($path), self::PHP_EXTENSIONS, true);
    }

    /**
     * Lista os arquivos do projeto que entram na análise: caminhos relativos à raiz, com "/", ordenados por
     * comparação de bytes (strcmp, independente de locale). Links simbólicos são ignorados, como na extração do upload,
     * e as pastas de IGNORED_DIRS nem são percorridas.
     *
     * @return list<string>
     */
    public static function list(string $projectDir): array
    {
        $root = realpath($projectDir);

        if ($root === false || !is_dir($root)) {
            throw new InvalidArgumentException("Pasta do projeto não encontrada: $projectDir");
        }

        $root = rtrim(str_replace('\\', '/', $root), '/');
        $directory = new RecursiveDirectoryIterator(
            $root,
            FilesystemIterator::SKIP_DOTS | FilesystemIterator::UNIX_PATHS,
        );
        $filter = new RecursiveCallbackFilterIterator(
            $directory,
            static function (SplFileInfo $item): bool {
                if ($item->isLink()) {
                    return false;
                }

                return !$item->isDir() || !in_array($item->getFilename(), self::IGNORED_DIRS, true);
            },
        );

        $files = [];

        /** @var SplFileInfo $item */
        foreach (new RecursiveIteratorIterator($filter) as $item) {
            $relative = substr(str_replace('\\', '/', $item->getPathname()), strlen($root) + 1);

            if ($item->isFile() && self::isWanted($relative)) {
                $files[] = $relative;
            }
        }

        usort($files, strcmp(...));

        return $files;
    }

    /**
     * Divide o conteúdo em linhas pela regra do PHP ("\r\n", "\r" ou "\n"). A quebra no fim do arquivo não cria
     * uma linha a mais. A linha N do arquivo é o elemento N - 1.
     *
     * @return list<string>
     */
    public static function splitLines(string $contents): array
    {
        if ($contents === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $contents);

        if (end($lines) === '') {
            array_pop($lines);
        }

        return $lines;
    }

    /** Número de linhas do conteúdo (mesma regra de splitLines, sem montar a lista). */
    public static function countLines(string $contents): int
    {
        if ($contents === '') {
            return 0;
        }

        $breaks = preg_match_all('/\r\n|\r|\n/', $contents);
        $endsWithBreak = str_ends_with($contents, "\n") || str_ends_with($contents, "\r");

        return $breaks + ($endsWithBreak ? 0 : 1);
    }

    private static function extension(string $path): string
    {
        return strtolower(pathinfo($path, PATHINFO_EXTENSION));
    }
}
