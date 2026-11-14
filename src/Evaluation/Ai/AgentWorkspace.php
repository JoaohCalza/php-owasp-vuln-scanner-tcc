<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Tcc\Evaluation\Files;
use Tcc\ProjectFiles;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * A pasta que o agente da IA lê no protocolo v2 (revisão de 14/11/2026, docs/metodologia-avaliacao.md, seção 5.3): uma
 * cópia dos arquivos do filtro Tcc\ProjectFiles (os mesmos do algoritmo), com os mesmos caminhos relativos, numa pasta
 * FORA do repositório e de nome neutro (alias()). O agente roda com essa pasta como diretório de trabalho e só com
 * ferramentas de leitura, então não alcança gabaritos, saídas do algoritmo nem o nome do projeto.
 *
 * Cada export recria a cópia do zero, para não sobrar arquivo de uma versão anterior do projeto.
 */
final class AgentWorkspace
{
    public function __construct(private readonly string $projectsDir)
    {
    }

    /** Nome neutro da pasta: não revela fonte nem faixa. O bin/run-ai-agente calcula o mesmo valor. */
    public static function alias(string $project): string
    {
        return 'projeto-' . substr(hash('sha256', $project), 0, 8);
    }

    /**
     * @param string $directory pasta base já resolvida fora do repositório (ExportWriter::resolve)
     * @return string a pasta criada
     * @throws RuntimeException arquivo ilegível ou falha ao gravar
     */
    public function write(string $directory, string $project): string
    {
        $source = rtrim($this->projectsDir, '/') . "/$project";
        $target = rtrim($directory, '/') . '/' . self::alias($project);

        if (is_dir($target)) {
            self::remove($target);
        }

        foreach (ProjectFiles::list($source) as $path) {
            $contents = @file_get_contents("$source/$path");

            if ($contents === false) {
                throw new RuntimeException("Não foi possível ler $source/$path");
            }

            Files::writeAtomically("$target/$path", $contents);
        }

        return $target;
    }

    private static function remove(string $dir): void
    {
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            $item->isDir() && !$item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($dir);
    }
}
