<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Metrics;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Contagens VP, FP e FN de um recorte (projeto, categoria, faixa, total...) e as métricas derivadas
 * (docs/metodologia-avaliacao.md, seções 4 e 7):
 *
 *   Precision = VP / (VP + FP)        null quando VP + FP = 0 (a abordagem não reportou nada no recorte)
 *   Recall    = VP / (VP + FN)        null quando VP + FN = 0 (o recorte não tem itens no gabarito)
 *   F1        = 2·VP / (2·VP + FP + FN)
 *
 * A fórmula do F1 é a mesma 2·P·R / (P + R) escrita com as contagens: as duas dão o mesmo valor sempre que P e R
 * existem e P + R > 0. Nos casos-limite, esta forma vale 0 quando há erros e nenhum acerto (em vez de ficar
 * indefinida) e só é null quando VP = FP = FN = 0. Divisão por zero → null, exibido como "—".
 */
final readonly class Counts
{
    public function __construct(
        public int $truePositives = 0,
        public int $falsePositives = 0,
        public int $falseNegatives = 0,
    ) {
    }

    public function plus(self $other): self
    {
        return new self(
            $this->truePositives + $other->truePositives,
            $this->falsePositives + $other->falsePositives,
            $this->falseNegatives + $other->falseNegatives,
        );
    }

    public function precision(): ?float
    {
        return self::ratio($this->truePositives, $this->truePositives + $this->falsePositives);
    }

    public function recall(): ?float
    {
        return self::ratio($this->truePositives, $this->truePositives + $this->falseNegatives);
    }

    public function f1(): ?float
    {
        return self::ratio(
            2 * $this->truePositives,
            2 * $this->truePositives + $this->falsePositives + $this->falseNegatives,
        );
    }

    /** Divisão com a convenção do trabalho: denominador zero → null. */
    public static function ratio(int|float $numerator, int|float $denominator): ?float
    {
        return $denominator == 0 ? null : $numerator / $denominator;
    }
}
