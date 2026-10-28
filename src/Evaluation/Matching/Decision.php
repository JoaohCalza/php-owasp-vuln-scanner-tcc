<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Matching;

use Tcc\Enum\Category;
use Tcc\Evaluation\GroundTruth\GroundTruthItem;
use Tcc\Evaluation\GroundTruth\SafeCase;
use Tcc\Evaluation\Output\ReportedFinding;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Uma decisão do matching, rastreável até o item do gabarito e o achado:
 * - VP: $item e $finding casados;
 * - FN: $item sem par ($finding null);
 * - FP: $finding sem par. Se $misclassification, $item é o item de OUTRA categoria no mesmo arquivo e a ±3 linhas
 *   (erro de classificação), e $itemMatchedElsewhere diz se esse item foi casado por outro achado;
 * - DUPLICATA: $finding repete o $item já casado com $countedFinding.
 * $safeCase marca o FP que cai num caso seguro do gabarito (mesmo arquivo e categoria, a ±3 linhas).
 */
final readonly class Decision
{
    public function __construct(
        public Outcome $outcome,
        public ?GroundTruthItem $item,
        public ?ReportedFinding $finding,
        public ?ReportedFinding $countedFinding = null,
        public bool $misclassification = false,
        public bool $itemMatchedElsewhere = false,
        public ?SafeCase $safeCase = null,
    ) {
    }

    /** Categoria em que a decisão é contada: a do gabarito em VP, FN e duplicata; a do achado em FP. */
    public function countedCategory(): Category
    {
        return $this->outcome === Outcome::FALSE_POSITIVE ? $this->finding->category : $this->item->category;
    }

    /** |linha do achado − linha do item|, quando os dois existem. */
    public function distance(): ?int
    {
        return $this->item === null || $this->finding === null ? null : abs($this->finding->line - $this->item->line);
    }
}
