<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\After;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/** Pastas temporárias para os testes, apagadas depois de cada teste. */
trait TemporaryDirectory
{
    /** @var list<string> */
    private array $temporaryDirs = [];

    protected function temporaryDir(): string
    {
        $dir = sys_get_temp_dir() . '/tcc-teste-' . bin2hex(random_bytes(6));
        mkdir($dir, 0775, true);
        $this->temporaryDirs[] = $dir;

        return $dir;
    }

    /** @param array<string, string> $files caminho relativo => conteúdo */
    protected static function writeFiles(string $dir, array $files): void
    {
        foreach ($files as $path => $contents) {
            if (!is_dir(dirname("$dir/$path"))) {
                mkdir(dirname("$dir/$path"), 0775, true);
            }

            file_put_contents("$dir/$path", $contents);
        }
    }

    protected static function copyTree(string $from, string $to): void
    {
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );

        /** @var SplFileInfo $item */
        foreach ($items as $item) {
            $target = $to . substr($item->getPathname(), strlen($from));

            if ($item->isDir()) {
                if (!is_dir($target)) {
                    mkdir($target, 0775, true);
                }
            } else {
                copy($item->getPathname(), $target);
            }
        }
    }

    protected static function removeTree(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        /** @var SplFileInfo $item */
        foreach ($items as $item) {
            $item->isDir() && !$item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($dir);
    }

    #[After]
    protected function removeTemporaryDirs(): void
    {
        foreach ($this->temporaryDirs as $dir) {
            self::removeTree($dir);
        }

        $this->temporaryDirs = [];
    }
}
