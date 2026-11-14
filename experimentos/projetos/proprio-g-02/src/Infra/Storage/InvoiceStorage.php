<?php

declare(strict_types=1);

namespace Clinica\Infra\Storage;

final class InvoiceStorage
{
    private string $directory;

    public function __construct(string $directory)
    {
        $this->directory = rtrim($directory, '/');
    }

    public function output(string $guideFile): bool
    {
        $path = $this->pathFor($guideFile);

        if (!is_file($path)) {
            return false;
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="guia.pdf"');
        readfile($path);

        return true;
    }

    private function pathFor(string $guideFile): string
    {
        return $this->directory . '/' . $guideFile;
    }
}
