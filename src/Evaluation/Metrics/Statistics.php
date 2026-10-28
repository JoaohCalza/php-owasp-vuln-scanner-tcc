<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Metrics;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Média e desvio-padrão amostral de uma métrica entre as execuções da IA (decisão de 26/10/2026: 3 execuções por
 * projeto). Convenção conservadora: se a métrica for null em ALGUMA execução, a média e o desvio também são null.
 * Assim nenhuma média é calculada sobre um subconjunto das execuções sem que isso apareça; os valores de cada execução
 * continuam nas linhas por execução.
 */
final class Statistics
{
    /** @param list<int|float|null> $values */
    public static function mean(array $values): ?float
    {
        if ($values === [] || in_array(null, $values, true)) {
            return null;
        }

        return array_sum($values) / count($values);
    }

    /**
     * Desvio-padrão amostral (divisor n − 1). null com menos de 2 valores ou com algum null.
     *
     * @param list<int|float|null> $values
     */
    public static function sampleStandardDeviation(array $values): ?float
    {
        $mean = self::mean($values);

        if ($mean === null || count($values) < 2) {
            return null;
        }

        $squares = 0.0;

        foreach ($values as $value) {
            $squares += ($value - $mean) ** 2;
        }

        return sqrt($squares / (count($values) - 1));
    }
}
