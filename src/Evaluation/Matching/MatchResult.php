<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Matching;

use Tcc\Enum\Category;
use Tcc\Evaluation\GroundTruth\GroundTruthItem;
use Tcc\Evaluation\Metrics\Counts;
use Tcc\Evaluation\Output\OutOfScopeFinding;
use Tcc\Evaluation\Output\ReportedFinding;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Resultado do matching de UMA saída (um projeto, uma abordagem, uma execução) contra o gabarito.
 */
final readonly class MatchResult
{
    /**
     * @param list<Decision> $decisions VP e FN na ordem do gabarito; depois FP e duplicatas na ordem dos achados
     * @param list<OutOfScopeFinding> $outOfScope fora das métricas
     * @param list<NearMiss> $nearMisses diagnóstico, fora das métricas
     */
    public function __construct(
        public array $decisions,
        public array $outOfScope,
        public array $nearMisses,
    ) {
    }

    public function counts(): Counts
    {
        return new Counts(
            count($this->withOutcome(Outcome::TRUE_POSITIVE)),
            count($this->withOutcome(Outcome::FALSE_POSITIVE)),
            count($this->withOutcome(Outcome::FALSE_NEGATIVE)),
        );
    }

    /**
     * VP e FN pela categoria do gabarito; FP pela categoria do achado.
     *
     * @return array<string, Counts> valor da categoria => contagens, na ordem de Category::cases()
     */
    public function countsByCategory(): array
    {
        $counts = [];

        foreach (Category::cases() as $category) {
            $counts[$category->value] = new Counts();
        }

        foreach ($this->decisions as $decision) {
            $key = $decision->countedCategory()->value;
            $counts[$key] = $counts[$key]->plus(match ($decision->outcome) {
                Outcome::TRUE_POSITIVE => new Counts(1, 0, 0),
                Outcome::FALSE_POSITIVE => new Counts(0, 1, 0),
                Outcome::FALSE_NEGATIVE => new Counts(0, 0, 1),
                Outcome::DUPLICATE => new Counts(),
            });
        }

        return $counts;
    }

    /** @return list<Decision> */
    public function withOutcome(Outcome $outcome): array
    {
        return array_values(array_filter($this->decisions, fn (Decision $d) => $d->outcome === $outcome));
    }

    /** O achado que casou com o item (VP), ou null se o item ficou como FN. */
    public function matchFor(GroundTruthItem $item): ?ReportedFinding
    {
        foreach ($this->decisions as $decision) {
            if ($decision->outcome === Outcome::TRUE_POSITIVE && $decision->item->id === $item->id) {
                return $decision->finding;
            }
        }

        return null;
    }

    public function misclassifications(): int
    {
        return count(array_filter($this->decisions, fn (Decision $d) => $d->misclassification));
    }

    /** FPs que caem num caso seguro do gabarito (iscas reportadas). */
    public function falsePositivesOnSafeCases(): int
    {
        return count(array_filter($this->decisions, fn (Decision $d) => $d->safeCase !== null));
    }
}
