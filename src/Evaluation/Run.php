<?php

declare(strict_types=1);

namespace Tcc\Evaluation;

use Tcc\Evaluation\GroundTruth\GroundTruth;
use Tcc\Evaluation\Matching\MatchResult;
use Tcc\Evaluation\Output\OutputValidation;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Uma saída avaliada: um projeto, uma abordagem, uma execução, com o resultado do matching.
 */
final readonly class Run
{
    /**
     * @param string $outputPath caminho da saída, relativo à pasta base dos experimentos
     * @param ExecutionRecord|null $record registro da execução (só IA; null se ausente)
     */
    public function __construct(
        public GroundTruth $groundTruth,
        public Approach $approach,
        public int $execution,
        public string $outputPath,
        public OutputValidation $output,
        public MatchResult $match,
        public ?ExecutionRecord $record,
    ) {
    }
}
