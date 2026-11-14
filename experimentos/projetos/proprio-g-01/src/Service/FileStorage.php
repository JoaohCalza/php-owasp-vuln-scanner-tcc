<?php

declare(strict_types=1);

namespace Loja\Service;





final class FileStorage
{
    private Disk $disk;
    private string $baseDir;

    public function __construct(Disk $disk, string $baseDir)
    {
        $this->disk = $disk;
        $this->baseDir = rtrim($baseDir, '/');
    }




    public function deliver(string $name): void
    {
        $path = $this->baseDir . '/' . $name;

        $this->disk->stream($path);
    }




    public function readWithinBase(string $name): ?string
    {
        $candidate = realpath($this->baseDir . '/' . $name);
        $base = realpath($this->baseDir);

        if ($candidate === false || $base === false || !str_starts_with($candidate, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $this->disk->read($candidate);
    }


    public function listDocuments(): array
    {
        $files = glob($this->baseDir . '/*') ?: [];

        return array_map('basename', array_filter($files, 'is_file'));
    }
}
