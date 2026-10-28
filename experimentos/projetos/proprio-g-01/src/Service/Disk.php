<?php

declare(strict_types=1);

namespace Loja\Service;

/**
 * Operações de baixo nível com arquivos no disco local. É a camada mais interna do
 * armazenamento; quem chama é responsável por validar o nome recebido.
 */
final class Disk
{
    /**
     * Envia o conteúdo de um arquivo diretamente para a saída.
     */
    public function stream(string $path): void
    {
        readfile($path);
    }

    public function read(string $path): string
    {
        return (string) file_get_contents($path);
    }

    public function write(string $path, string $contents): bool
    {
        $dir = dirname($path);

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return file_put_contents($path, $contents) !== false;
    }

    public function size(string $path): int
    {
        return is_file($path) ? (int) filesize($path) : 0;
    }
}
