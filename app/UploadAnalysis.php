<?php

declare(strict_types=1);

namespace App;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tcc\AnalysisResult;
use Tcc\Analyzer;
use Throwable;

/**
 * Fluxo da interface web para um .zip/.rar enviado: converte o .rar em .zip, extrai com segurança, chama o
 * Analyzer (núcleo), calcula as métricas do projeto, grava no banco e apaga os arquivos extraídos.
 */
final class UploadAnalysis
{
    /** Formatos aceitos no upload (extensão do arquivo). */
    public const FORMATS = ['zip', 'rar'];

    public function __construct(
        private readonly Analyzer $analyzer,
        private readonly AnalysisRepository $repository,
        private readonly ZipExtractor $extractor,
        private readonly RarConverter $rarConverter,
        private readonly string $uploadsDir,
    ) {
    }

    /**
     * @param string $format uma de self::FORMATS
     * @return int id da análise gravada (com status SUCESSO ou ERRO)
     * @throws UploadException se o arquivo for inválido (nesse caso nada é gravado)
     */
    public function run(string $archivePath, string $format, string $projectName): int
    {
        $workDir = $this->uploadsDir . '/' . bin2hex(random_bytes(8));
        $convertedZip = "$workDir.zip";
        $start = hrtime(true);

        try {
            if ($format === 'rar') {
                $this->rarConverter->toZip($archivePath, $convertedZip);
                $archivePath = $convertedZip;
            }

            $root = $this->extractor->extract($archivePath, $workDir);

            try {
                $result = $this->analyzer->analyze($root, $projectName);

                return $this->repository->saveSuccess(
                    $result,
                    $this->projectStats($root, $result),
                    $this->elapsedMs($start),
                    $this->analyzer->toolVersions(),
                );
            } catch (Throwable $e) {
                error_log((string) $e);

                return $this->repository->saveError($projectName, $e->getMessage(), $this->elapsedMs($start));
            }
        } finally {
            $this->remove($workDir);

            if (is_file($convertedZip)) {
                unlink($convertedZip);
            }
        }
    }

    /**
     * Métricas usadas no relatório e na análise de degradação (tamanho e fluxo entre arquivos).
     *
     * @return array{total_arquivos: int, total_linhas: int, fluxos_entre_arquivos: int}
     */
    private function projectStats(string $root, AnalysisResult $result): array
    {
        $files = 0;
        $lines = 0;

        foreach ($this->files($root) as $file) {
            if (in_array(strtolower($file->getExtension()), ['php', 'phtml', 'inc'], true)) {
                $files++;
                $lines += substr_count((string) file_get_contents($file->getPathname()), "\n") + 1;
            }
        }

        $crossFile = 0;

        foreach ($result->findings() as $f) {
            if ($f->source !== null && $f->source->file !== $f->sink->file) {
                $crossFile++;
            }
        }

        return ['total_arquivos' => $files, 'total_linhas' => $lines, 'fluxos_entre_arquivos' => $crossFile];
    }

    /** @return iterable<\SplFileInfo> */
    private function files(string $dir): iterable
    {
        return new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        );
    }

    private function remove(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($dir);
    }

    private function elapsedMs(int $start): int
    {
        return intdiv(hrtime(true) - $start, 1_000_000);
    }
}
