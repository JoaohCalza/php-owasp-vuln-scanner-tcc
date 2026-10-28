<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Stats;

use Tcc\Evaluation\GroundTruth\ProjectMetrics;
use Tcc\Evaluation\SizeBand;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Métricas calculadas de um projeto (bin/project-stats) e o diagnóstico usado para conferi-las.
 */
final readonly class ProjectStats
{
    /**
     * @param int $phpFiles arquivos PHP do conjunto analisado
     * @param int $lines linhas desses arquivos PHP
     * @param int|null $crossFileFlows itens do gabarito com "entre_arquivos": true (null sem gabarito)
     * @param int $otherFiles arquivos de configuração do conjunto analisado (não entram em arquivos/linhas)
     * @param list<array{arquivo: string, linha: int, destino: string}> $resolvedIncludes
     * @param list<array{arquivo: string, linha: int}> $unresolvedIncludes
     * @param list<string> $parseErrors
     */
    public function __construct(
        public int $phpFiles,
        public int $lines,
        public ?int $crossFileFlows,
        public int $includeDepth,
        public SizeBand $band,
        public int $otherFiles,
        public array $resolvedIncludes,
        public array $unresolvedIncludes,
        public array $parseErrors,
    ) {
    }

    /** O campo "metricas" do gabarito (exige a contagem de fluxos, que vem do gabarito). */
    public function metrics(): ?ProjectMetrics
    {
        if ($this->crossFileFlows === null) {
            return null;
        }

        return new ProjectMetrics($this->phpFiles, $this->lines, $this->crossFileFlows, $this->includeDepth, $this->band);
    }

    /** @return array{arquivos: int, linhas: int, fluxos_entre_arquivos: int|null, profundidade_include: int, faixa: string} */
    public function toArray(): array
    {
        return [
            'arquivos' => $this->phpFiles,
            'linhas' => $this->lines,
            'fluxos_entre_arquivos' => $this->crossFileFlows,
            'profundidade_include' => $this->includeDepth,
            'faixa' => $this->band->value,
        ];
    }
}
