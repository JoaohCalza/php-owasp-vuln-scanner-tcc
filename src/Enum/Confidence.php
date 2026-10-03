<?php

declare(strict_types=1);

namespace Tcc\Enum;

/**
 * Nível de confiança de um achado: o quanto o algoritmo tem certeza de que é uma vulnerabilidade real.
 * Alta = fluxo confirmado ou padrão inequívoco; Média = heurística. Será usado no cálculo do score.
 */
enum Confidence: string
{
    /** Fluxo confirmado pelo taint do Psalm ou padrão inequívoco. */
    case HIGH = 'ALTA';

    /** Detecção por heurística (ex.: credencial identificada pelo nome da variável). */
    case MEDIUM = 'MEDIA';
}
