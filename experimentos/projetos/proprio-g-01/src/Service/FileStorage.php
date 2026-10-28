<?php

declare(strict_types=1);

namespace Loja\Service;

/**
 * Armazenamento de documentos da loja (notas, comprovantes, mídia do catálogo).
 * Oferece tanto a entrega direta de um documento quanto a leitura restrita a uma pasta.
 */
final class FileStorage
{
    private Disk $disk;
    private string $baseDir;

    public function __construct(Disk $disk, string $baseDir)
    {
        $this->disk = $disk;
        $this->baseDir = rtrim($baseDir, '/');
    }

    /**
     * Entrega ao navegador o documento solicitado pelo cliente.
     */
    public function deliver(string $name): void
    {
        $path = $this->baseDir . '/' . $name;

        $this->disk->stream($path);
    }

    /**
     * Lê um arquivo garantindo que ele esteja dentro da pasta base permitida.
     */
    public function readWithinBase(string $name): ?string
    {
        $candidate = realpath($this->baseDir . '/' . $name);
        $base = realpath($this->baseDir);

        if ($candidate === false || $base === false || !str_starts_with($candidate, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $this->disk->read($candidate);
    }

    /** @return array<int, string> */
    public function listDocuments(): array
    {
        $files = glob($this->baseDir . '/*') ?: [];

        return array_map('basename', array_filter($files, 'is_file'));
    }
}
