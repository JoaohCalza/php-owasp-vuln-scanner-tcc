<?php

declare(strict_types=1);

namespace Tcc\Evaluation\GroundTruth;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * O gabarito (ground truth) de um projeto, já validado. Formato em docs/metodologia-avaliacao.md, seção 6.
 */
final readonly class GroundTruth
{
    /**
     * @param list<GroundTruthItem> $items
     * @param list<SafeCase> $safeCases
     * @param list<string> $observations vulnerabilidades reais fora do escopo e outras notas do projeto
     */
    public function __construct(
        public string $project,
        public string $source,
        public int $version,
        public ?ProjectMetrics $metrics,
        public array $items,
        public array $safeCases,
        public array $observations,
    ) {
    }

    public function crossFileItems(): int
    {
        return count(array_filter($this->items, fn (GroundTruthItem $item) => $item->crossFile));
    }
}
