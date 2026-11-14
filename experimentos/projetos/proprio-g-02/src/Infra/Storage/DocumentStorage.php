<?php

declare(strict_types=1);

namespace Clinica\Infra\Storage;

use RuntimeException;

final class DocumentStorage
{
    private string $root;

    public function __construct(string $root)
    {
        $this->root = rtrim($root, '/');
    }

    public function locate(string $folder, string $fileName): string
    {
        return $this->root . '/' . trim($folder, '/') . '/' . $fileName;
    }

    public function resolveInside(string $folder, string $fileName): ?string
    {
        $base = realpath($this->root . '/' . trim($folder, '/'));
        if ($base === false) {
            return null;
        }

        $candidate = realpath($base . '/' . $fileName);
        if ($candidate === false || !str_starts_with($candidate, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $candidate;
    }

    public function readInside(string $folder, string $fileName): ?string
    {
        $path = $this->resolveInside($folder, $fileName);

        if ($path === null || !is_file($path)) {
            return null;
        }

        $content = file_get_contents($path);

        return $content === false ? null : $content;
    }

    public function storeUploaded(string $folder, string $tmpPath, string $extension): string
    {
        $directory = $this->root . '/' . trim($folder, '/');
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Falha ao preparar a pasta do exame.');
        }

        $storedName = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
        if (!move_uploaded_file($tmpPath, $directory . '/' . $storedName)) {
            throw new RuntimeException('Falha ao mover o arquivo enviado.');
        }

        return $storedName;
    }

    public function listFolder(string $folder): array
    {
        $directory = $this->root . '/' . trim($folder, '/');
        if (!is_dir($directory)) {
            return [];
        }

        $files = [];
        foreach (new \DirectoryIterator($directory) as $entry) {
            if ($entry->isFile()) {
                $files[] = [
                    'nome' => $entry->getFilename(),
                    'tamanho' => $entry->getSize(),
                    'alterado' => $entry->getMTime(),
                ];
            }
        }

        return $files;
    }
}
