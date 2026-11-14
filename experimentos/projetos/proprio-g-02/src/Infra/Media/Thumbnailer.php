<?php

declare(strict_types=1);

namespace Clinica\Infra\Media;

final class Thumbnailer
{
    private string $directory;

    private string $size;

    public function __construct(string $directory, string $size = '240x240')
    {
        $this->directory = rtrim($directory, '/');
        $this->size = $size;
    }

    public function supports(string $mime): bool
    {
        return in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true);
    }

    public function create(string $sourcePath, string $originalName): ?string
    {
        $target = $this->directory . '/mini_' . pathinfo($originalName, PATHINFO_FILENAME) . '.png';

        $output = [];
        $code = 0;
        exec('convert "' . $sourcePath . '[0]" -thumbnail ' . $this->size . ' "' . $target . '"', $output, $code);

        return $code === 0 ? $target : null;
    }

    public function dimensions(string $path): ?array
    {
        $info = @getimagesize($path);
        if ($info === false) {
            return null;
        }

        return ['largura' => $info[0], 'altura' => $info[1]];
    }
}
