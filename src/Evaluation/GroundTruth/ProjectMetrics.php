<?php

declare(strict_types=1);

namespace Tcc\Evaluation\GroundTruth;

use stdClass;
use Tcc\Evaluation\SizeBand;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * O campo "metricas" do gabarito. É sempre calculado pelo bin/project-stats, nunca à mão.
 */
final readonly class ProjectMetrics
{
    public function __construct(
        public int $files,
        public int $lines,
        public int $crossFileFlows,
        public int $includeDepth,
        public SizeBand $band,
    ) {
    }

    /** @return array{arquivos: int, linhas: int, fluxos_entre_arquivos: int, profundidade_include: int, faixa: string} */
    public function toArray(): array
    {
        return [
            'arquivos' => $this->files,
            'linhas' => $this->lines,
            'fluxos_entre_arquivos' => $this->crossFileFlows,
            'profundidade_include' => $this->includeDepth,
            'faixa' => $this->band->value,
        ];
    }

    /**
     * Cópia do gabarito decodificado (json_decode(..., false)) com estas métricas em "metricas". Os outros campos e
     * a ordem são mantidos; se "metricas" não existia, entra depois de "versao_gabarito", como no formato.
     */
    public function insertInto(stdClass $groundTruth): stdClass
    {
        $result = new stdClass();
        $metrics = (object) $this->toArray();
        $hasMetrics = property_exists($groundTruth, 'metricas');
        $inserted = false;

        foreach (get_object_vars($groundTruth) as $key => $value) {
            $result->{$key} = $key === 'metricas' ? $metrics : $value;
            $inserted = $inserted || $key === 'metricas';

            if ($key === 'versao_gabarito' && !$hasMetrics) {
                $result->metricas = $metrics;
                $inserted = true;
            }
        }

        if (!$inserted) {
            $result->metricas = $metrics;
        }

        return $result;
    }
}
