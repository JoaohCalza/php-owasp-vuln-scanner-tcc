<?php

declare(strict_types=1);

namespace Tcc\Evaluation;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Faixa de tamanho do projeto, pelas linhas dos arquivos PHP analisados. Limites decididos em 26/10/2026
 * (docs/metodologia-avaliacao.md, seção 5.1): P < 500 linhas; M de 500 a 5.000 (inclusive); G > 5.000.
 */
enum SizeBand: string
{
    case SMALL = 'P';
    case MEDIUM = 'M';
    case LARGE = 'G';

    public const MEDIUM_FROM_LINES = 500;
    public const MEDIUM_UP_TO_LINES = 5000;

    public static function fromLines(int $lines): self
    {
        return match (true) {
            $lines < self::MEDIUM_FROM_LINES => self::SMALL,
            $lines <= self::MEDIUM_UP_TO_LINES => self::MEDIUM,
            default => self::LARGE,
        };
    }
}
