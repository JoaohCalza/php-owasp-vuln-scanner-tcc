<?php

class AttachmentStore
{
    public function __construct(private string $baseDir)
    {
    }

    public function send(string $name): void
    {
        $path = $this->baseDir . '/' . $name;
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($name) . '"');
        readfile($path);
    }

    public function preview(string $name): string
    {
        $base = realpath($this->baseDir);
        $path = realpath($this->baseDir . '/' . $name);
        if ($base === false || $path === false || !str_starts_with($path, $base . DIRECTORY_SEPARATOR)) {
            return '';
        }
        return file_get_contents($path, false, null, 0, 2048);
    }
}
