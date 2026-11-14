<?php

namespace Escola\Support;

use RuntimeException;

class Filesystem
{
    private const MIME = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'csv' => 'text/csv',
        'txt' => 'text/plain',
    ];

    public function mimeType(string $path): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return self::MIME[$extension] ?? 'application/octet-stream';
    }

    public function stream(string $path, string $downloadName): void
    {
        if (headers_sent()) {
            throw new RuntimeException('Cabeçalhos já enviados.');
        }
        header('Content-Type: ' . $this->mimeType($downloadName));
        header('Content-Disposition: attachment; filename="' . rawurlencode($downloadName) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
    }

    public function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $size = (float) $bytes;
        $unit = 0;
        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }
        return number_format($size, $unit === 0 ? 0 : 1, ',', '.') . ' ' . $units[$unit];
    }
}
