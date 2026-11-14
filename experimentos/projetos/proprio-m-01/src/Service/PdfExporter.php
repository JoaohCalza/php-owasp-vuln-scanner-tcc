<?php

namespace Escola\Service;

use RuntimeException;

class PdfExporter
{
    public function __construct(
        private string $binary,
        private string $tempDir,
        private string $outputDir,
        private string $margin = '12mm'
    ) {
    }

    public function export(string $html, string $title): string
    {
        $id = date('YmdHis') . '-' . bin2hex(random_bytes(4));
        $source = $this->tempDir . '/boletim-' . $id . '.html';
        $target = $this->outputDir . '/boletim-' . $id . '.pdf';

        if (file_put_contents($source, $html) === false) {
            throw new RuntimeException('Não foi possível preparar o boletim para impressão.');
        }

        $command = sprintf(
            '%s --quiet --encoding utf-8 --margin-top %s --margin-bottom %s --title %s %s %s',
            $this->binary,
            $this->margin,
            $this->margin,
            $title,
            $source,
            $target
        );
        shell_exec(escapeshellcmd($command));
        @unlink($source);

        if (!is_file($target)) {
            throw new RuntimeException('A geração do PDF falhou.');
        }
        return $target;
    }

    public function cleanup(int $maxAgeSeconds = 3600): int
    {
        $removed = 0;
        foreach (glob($this->outputDir . '/boletim-*.pdf') ?: [] as $file) {
            if (filemtime($file) < time() - $maxAgeSeconds) {
                $removed += @unlink($file) ? 1 : 0;
            }
        }
        return $removed;
    }
}
