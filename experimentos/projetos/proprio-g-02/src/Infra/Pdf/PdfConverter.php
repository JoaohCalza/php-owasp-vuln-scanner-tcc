<?php

declare(strict_types=1);

namespace Clinica\Infra\Pdf;

use Clinica\Infra\Shell;
use RuntimeException;

final class PdfConverter
{
    private Shell $shell;

    private string $exportDir;

    private array $options = [
        '--encoding' => 'utf-8',
        '--page-size' => 'A4',
        '--margin-top' => '15mm',
        '--margin-bottom' => '15mm',
    ];

    public function __construct(Shell $shell, string $exportDir)
    {
        $this->shell = $shell;
        $this->exportDir = rtrim($exportDir, '/');
    }

    public function landscape(): self
    {
        $clone = clone $this;
        $clone->options['--orientation'] = 'Landscape';

        return $clone;
    }

    public function convert(string $html, string $outputName): string
    {
        $source = tempnam(sys_get_temp_dir(), 'rel_') . '.html';
        file_put_contents($source, $html);

        $target = $this->exportDir . '/' . $outputName . '.pdf';
        $command = 'wkhtmltopdf ' . $this->renderOptions() . ' ' . $source . ' "' . $target . '"';

        $this->shell->run($command);
        @unlink($source);

        if (!$this->shell->succeeded()) {
            throw new RuntimeException('Falha ao gerar o PDF do relatório.');
        }

        return $target;
    }

    private function renderOptions(): string
    {
        $parts = [];
        foreach ($this->options as $flag => $value) {
            $parts[] = $flag . ' ' . $value;
        }

        return implode(' ', $parts);
    }
}
