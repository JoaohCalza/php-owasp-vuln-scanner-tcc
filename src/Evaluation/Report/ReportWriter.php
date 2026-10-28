<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Report;

use Tcc\Evaluation\Approach;
use Tcc\Evaluation\EvaluationResult;
use Tcc\Evaluation\Files;
use Tcc\Evaluation\GroundTruth\GroundTruth;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Grava os resultados em metricas/<rotulo>/: um CSV por tabela, o metricas.json (entradas com SHA-256, convenções,
 * avisos e as tabelas agregadas) e o resumo.md. A saída é determinística: as mesmas entradas geram arquivos idênticos
 * (sem data/hora e sem caminhos absolutos).
 */
final class ReportWriter
{
    /** Tabelas de auditoria que ficam só no CSV (no JSON seriam repetição longa). */
    private const CSV_ONLY = ['decisoes', 'quase_acertos'];

    /** @return list<string> arquivos gravados, relativos à pasta de saída */
    public function write(EvaluationResult $result, string $outputDir, string $label): array
    {
        $tables = (new Aggregator($result))->tables();
        $written = [];

        foreach ($tables as $name => $table) {
            Files::writeAtomically("$outputDir/$name.csv", CsvWriter::render($table));
            $written[] = "$name.csv";
        }

        Files::writeAtomically("$outputDir/metricas.json", Files::encodeJson($this->json($result, $tables, $label)));
        Files::writeAtomically("$outputDir/resumo.md", (new SummaryWriter($result, $tables, $label))->render());

        return [...$written, 'metricas.json', 'resumo.md'];
    }

    /**
     * @param array<string, Table> $tables
     * @return array<string, mixed>
     */
    private function json(EvaluationResult $result, array $tables, string $label): array
    {
        $data = [];

        foreach ($tables as $name => $table) {
            if (!in_array($name, self::CSV_ONLY, true)) {
                $data[$name] = array_map(
                    fn (array $row) => array_map(fn ($value) => is_float($value) ? round($value, 6) : $value, $row),
                    $table->rows(),
                );
            }
        }

        return [
            'rotulo' => $label,
            'gerado_por' => 'bin/evaluate',
            'convencoes' => [
                'documentacao' => 'docs/metodologia-avaliacao.md, seções 2, 3 e 7',
                'matching' => 'mesmo arquivo (normalizado, sensível a maiúsculas), mesma categoria e |linha| <= 3; '
                    . 'atribuição gulosa por (distância, ordem no gabarito, ordem na saída)',
                'divisao_por_zero' => 'null (exibido como "—" no resumo e como célula vazia no CSV)',
                'f1' => '2*VP / (2*VP + FP + FN), igual a 2*P*R / (P + R) quando P e R existem',
                'totais' => 'soma das contagens dos projetos (micro)',
                'execucoes' => 'métricas por execução; com 2 ou mais execuções, média e desvio-padrão amostral (n - 1), '
                    . 'null quando a métrica é null em alguma execução',
                'concordancia' => 'item encontrado pela IA na base "maioria" = VP em mais da metade das execuções; '
                    . 'também calculada por execução',
            ],
            'projetos' => array_map(fn (GroundTruth $groundTruth) => [
                'projeto' => $groundTruth->project,
                'fonte' => $groundTruth->source,
                'versao_gabarito' => $groundTruth->version,
                ...$groundTruth->metrics->toArray(),
                'itens' => count($groundTruth->items),
                'casos_seguros' => count($groundTruth->safeCases),
            ], $result->projects),
            'abordagens' => array_map(fn (Approach $approach) => [
                'abordagem' => $approach->name,
                'modelo' => $approach->model,
                'execucoes' => $result->executionsOf($approach),
            ], $result->approaches),
            'registros_algoritmo' => $result->algorithmRecords,
            'entradas_sha256' => $result->inputHashes,
            'avisos' => $result->warnings,
            'tabelas' => $data,
        ];
    }
}
