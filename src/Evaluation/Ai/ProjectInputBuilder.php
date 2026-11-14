<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

use RuntimeException;
use Tcc\ProjectFiles;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Monta a entrada da IA (decisão de 26/10/2026, docs/metodologia-avaliacao.md, seção 5.3):
 * - os mesmos arquivos que o algoritmo analisa: Tcc\ProjectFiles::list(), o filtro compartilhado com o upload;
 * - ordem de caminho (a de ProjectFiles::list(), comparação de bytes), um bloco por arquivo, blocos separados por
 *   uma linha em branco;
 * - cabeçalho "=== arquivo: <caminho> ===" e linhas numeradas "  12| código" (número alinhado à direita em 4 colunas,
 *   ou mais se o arquivo tiver mais de 9.999 linhas), com a mesma regra de linhas do gabarito e das métricas
 *   (ProjectFiles::splitLines: \r\n, \r ou \n). As quebras de linha do texto enviado são sempre "\n".
 *
 * O texto é determinístico: a mesma pasta gera sempre os mesmos bytes (e o mesmo SHA-256). Um arquivo que não é UTF-8
 * válido é convertido de ISO-8859-1 (o texto colado no chat tem de ser UTF-8) e isso vai para os avisos do registro.
 *
 * Com $listOnly (protocolo v2, entrada "pasta": o agente lê os arquivos sozinho), o texto traz só a lista dos mesmos
 * arquivos, uma linha "- <caminho> (<n> linhas)" por arquivo, na mesma ordem. Arquivos, linhas e avisos são contados
 * da mesma forma, para o registro.
 */
final class ProjectInputBuilder
{
    private const MIN_NUMBER_WIDTH = 4;

    public function __construct(private readonly bool $listOnly = false)
    {
    }

    public function build(string $projectDir): ProjectInput
    {
        $root = rtrim(str_replace('\\', '/', $projectDir), '/');
        $blocks = [];
        $warnings = [];
        $totalLines = 0;
        $paths = ProjectFiles::list($projectDir);

        foreach ($paths as $path) {
            $contents = @file_get_contents("$root/$path");

            if ($contents === false) {
                throw new RuntimeException("Não foi possível ler $root/$path");
            }

            if (!mb_check_encoding($contents, 'UTF-8')) {
                $contents = mb_convert_encoding($contents, 'UTF-8', 'ISO-8859-1');
                $warnings[] = "$path: não é UTF-8 válido; convertido de ISO-8859-1 para o envio";
            }

            $lines = ProjectFiles::splitLines($contents);
            $totalLines += count($lines);

            if ($this->listOnly) {
                $blocks[] = "- $path (" . count($lines) . ' linhas)';

                continue;
            }

            $width = max(self::MIN_NUMBER_WIDTH, strlen((string) count($lines)));
            $block = "=== arquivo: $path ===";

            foreach ($lines as $index => $line) {
                $block .= "\n" . str_pad((string) ($index + 1), $width, ' ', STR_PAD_LEFT) . '| ' . $line;
            }

            $blocks[] = $block;
        }

        $text = implode($this->listOnly ? "\n" : "\n\n", $blocks);

        return new ProjectInput(
            $text,
            hash('sha256', $text),
            count($paths),
            $totalLines,
            mb_strlen($text, 'UTF-8'),
            $warnings,
        );
    }
}
