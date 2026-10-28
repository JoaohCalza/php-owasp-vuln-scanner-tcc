<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Matching;

use Tcc\Evaluation\GroundTruth\GroundTruthItem;
use Tcc\Evaluation\Output\ReportedFinding;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * "Quase acerto" (tabela diagnóstica, NÃO muda a contagem): achado com o mesmo nome de arquivo de um item do gabarito,
 * linha a ±3, mas caminho diferente depois da normalização (ex.: prefixo com o nome da pasta do projeto).
 */
final readonly class NearMiss
{
    public function __construct(
        public ReportedFinding $finding,
        public GroundTruthItem $item,
        public Outcome $findingOutcome,
    ) {
    }
}
