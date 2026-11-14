<?php

declare(strict_types=1);

namespace Clinica\Infra\Lab;

final class ResultInbox
{
    private string $directory;

    public function __construct(string $directory)
    {
        $this->directory = rtrim($directory, '/');
    }

    public function save(string $fileName, string $content): string
    {
        $path = $this->directory . '/recebidos/' . $fileName;

        file_put_contents($path, $content, LOCK_EX);

        return $path;
    }

    public function pending(): array
    {
        $files = glob($this->directory . '/recebidos/*.pdf') ?: [];
        sort($files);

        return array_map(static fn (string $path): array => [
            'arquivo' => basename($path),
            'recebido_em' => date('Y-m-d H:i', filemtime($path) ?: time()),
        ], $files);
    }

    public function markProcessed(string $storedPath): void
    {
        $target = $this->directory . '/processados/' . date('Ym');
        if (!is_dir($target)) {
            mkdir($target, 0750, true);
        }

        rename($storedPath, $target . '/' . basename($storedPath));
    }
}
