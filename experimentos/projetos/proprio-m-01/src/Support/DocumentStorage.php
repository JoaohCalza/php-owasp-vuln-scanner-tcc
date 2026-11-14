<?php

namespace Escola\Support;

use RuntimeException;

class DocumentStorage
{
    public function __construct(private Filesystem $files, private string $baseDir)
    {
    }

    public function directoryFor(int $studentId): string
    {
        return $this->baseDir . '/' . $studentId;
    }

    public function send(int $studentId, string $file): void
    {
        $path = $this->directoryFor($studentId) . '/' . $file;
        $this->files->stream($path, $file);
    }

    public function preview(int $studentId, string $file): string
    {
        $base = realpath($this->directoryFor($studentId));
        $path = realpath($this->directoryFor($studentId) . '/' . $file);
        if ($base === false || $path === false || !str_starts_with($path, $base . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Documento não encontrado.');
        }
        return base64_encode((string) file_get_contents($path));
    }
}
