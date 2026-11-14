<?php

declare(strict_types=1);

namespace Clinica\Infra;

use RuntimeException;

final class Filesystem
{
    public function stream(string $path, string $mime, string $downloadName): void
    {
        if (!headers_sent()) {
            header('Content-Type: ' . $mime);
            header('Content-Disposition: inline; filename="' . rawurlencode($downloadName) . '"');
            header('Cache-Control: private, max-age=0, no-store');
        }

        readfile($path);
    }

    public function write(string $path, string $content): void
    {
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Não foi possível criar a pasta de destino.');
        }

        if (file_put_contents($path, $content, LOCK_EX) === false) {
            throw new RuntimeException('Falha ao gravar o arquivo.');
        }
    }

    public function mimeOf(string $fileName): string
    {
        $map = [
            'pdf' => 'application/pdf',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'dcm' => 'application/dicom',
            'xml' => 'application/xml',
            'txt' => 'text/plain; charset=utf-8',
        ];

        return $map[strtolower(pathinfo($fileName, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
    }
}
