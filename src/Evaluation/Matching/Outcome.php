<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Matching;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Resultado de uma decisão do matching (coluna "resultado" do decisoes.csv). Duplicata não é FP: entra só na métrica
 * secundária de ruído (docs/metodologia-avaliacao.md, seção 3).
 */
enum Outcome: string
{
    case TRUE_POSITIVE = 'VP';
    case FALSE_POSITIVE = 'FP';
    case FALSE_NEGATIVE = 'FN';
    case DUPLICATE = 'DUPLICATA';
}
