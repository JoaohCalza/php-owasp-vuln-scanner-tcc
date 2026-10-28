<?php

declare(strict_types=1);

namespace Tcc\Ast;

use FilesystemIterator;
use PhpParser\ErrorHandler\Collecting;
use PhpParser\ParserFactory;
use PhpParser\PhpVersion;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Procura arquivos de código com erro de sintaxe. O Psalm não analisa os fluxos de um arquivo que não consegue ler e
 * não avisa nada no modo taint: sem esta verificação, as vulnerabilidades desse arquivo sumiriam em silêncio
 * (falsos negativos invisíveis nos experimentos). O Analyzer registra cada arquivo como aviso.
 *
 * Usa o mesmo conjunto de arquivos da análise (config/psalm.xml e app/ZipExtractor.php).
 */
final class SyntaxCheck
{
    public const EXTENSIONS = ['php', 'phtml', 'inc'];
    public const IGNORED_DIRS = ['vendor', 'node_modules', '.git'];

    /** @return array<string, string> caminho relativo (com "/") => primeiro erro encontrado, em ordem de caminho */
    public static function errors(string $projectDir): array
    {
        $parser = (new ParserFactory())->createForVersion(PhpVersion::fromString(PhpFile::PHP_VERSION));
        $errors = [];

        foreach (self::files($projectDir) as $relative => $path) {
            $handler = new Collecting();
            $parser->parse((string) file_get_contents($path), $handler);

            if ($handler->hasErrors()) {
                $errors[$relative] = $handler->getErrors()[0]->getMessage();
            }
        }

        ksort($errors, SORT_STRING);

        return $errors;
    }

    /** @return array<string, string> caminho relativo => caminho absoluto */
    private static function files(string $projectDir): array
    {
        $root = rtrim(str_replace('\\', '/', $projectDir), '/');
        $iterator = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            fn (SplFileInfo $file) => !$file->isLink()
                && ($file->isDir()
                    ? !in_array($file->getFilename(), self::IGNORED_DIRS, true)
                    : in_array(strtolower($file->getExtension()), self::EXTENSIONS, true)),
        ));
        $files = [];

        foreach ($iterator as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            $files[substr($path, strlen($root) + 1)] = $path;
        }

        return $files;
    }
}
