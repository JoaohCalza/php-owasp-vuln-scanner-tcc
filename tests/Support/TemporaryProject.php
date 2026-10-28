<?php

declare(strict_types=1);

namespace Tcc\Tests\Support;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\After;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Projetos de teste montados em pastas temporárias, apagadas depois de cada teste. Os tokens de formato conhecido
 * (ghp_, sk_live_...) são montados em pedaços dentro do próprio teste, para os arquivos versionados não casarem com os
 * detectores de segredos do Git.
 */
trait TemporaryProject
{
    /** @var list<string> */
    private array $temporaryProjects = [];

    /**
     * Cria uma pasta temporária com os arquivos dados.
     *
     * @param array<string, string> $files caminho relativo => conteúdo
     */
    protected function temporaryProject(array $files = []): string
    {
        $dir = sys_get_temp_dir() . '/tcc-estrutural-' . bin2hex(random_bytes(6));
        mkdir($dir, 0775, true);
        $this->temporaryProjects[] = $dir;

        foreach ($files as $path => $contents) {
            if (!is_dir(dirname("$dir/$path"))) {
                mkdir(dirname("$dir/$path"), 0775, true);
            }

            file_put_contents("$dir/$path", $contents);
        }

        return $dir;
    }

    #[After]
    protected function removeTemporaryProjects(): void
    {
        foreach ($this->temporaryProjects as $dir) {
            if (!is_dir($dir)) {
                continue;
            }

            $items = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST,
            );

            foreach ($items as $item) {
                $item->isDir() && !$item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
            }

            rmdir($dir);
        }

        $this->temporaryProjects = [];
    }
}
