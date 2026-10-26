<?php

declare(strict_types=1);

namespace Tcc;

use Tcc\Enum\Confidence;
use Tcc\Enum\Severity;

/**
 * Score de segurança do projeto (0 a 100; quanto maior, mais seguro). Decidido em 26/10/2026.
 *
 *   P     = Σ peso da severidade × peso da confiança   (soma sobre todos os achados)
 *   score = round(100 × e^(−P / 25))
 *
 * O decaimento exponencial faz cada achado novo pesar um pouco menos que o anterior, e assim o score ainda
 * diferencia projetos muito vulneráveis entre si (só chega a 0 com P ≥ ~133, ex.: 14 achados críticos).
 * Não faz parte do JSON de saída (docs/formato-saida.md) e não afeta VP/FP/FN: serve só para o relatório.
 */
final class SecurityScore
{
    /** Com 25, um único achado Crítico de confiança alta (P = 10) leva o score a 67. */
    public const SCALE = 25;

    /** @param list<Finding> $findings */
    public static function calculate(array $findings): int
    {
        return self::fromPenalty(self::penalty($findings));
    }

    /** @param list<Finding> $findings */
    public static function penalty(array $findings): float
    {
        $penalty = 0.0;

        foreach ($findings as $finding) {
            $penalty += self::severityWeight($finding->severity) * self::confidenceWeight($finding->confidence);
        }

        return $penalty;
    }

    public static function fromPenalty(float $penalty): int
    {
        return (int) round(100 * exp(-$penalty / self::SCALE));
    }

    public static function severityWeight(Severity $severity): int
    {
        return match ($severity) {
            Severity::CRITICAL => 10,
            Severity::HIGH => 5,
            Severity::MEDIUM => 2,
            Severity::LOW => 1,
        };
    }

    /** Achados por heurística (confiança média) pesam metade. */
    public static function confidenceWeight(Confidence $confidence): float
    {
        return match ($confidence) {
            Confidence::HIGH => 1.0,
            Confidence::MEDIUM => 0.5,
        };
    }
}
