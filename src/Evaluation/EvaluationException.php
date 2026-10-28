<?php

declare(strict_types=1);

namespace Tcc\Evaluation;

use RuntimeException;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Problemas que impedem calcular as métricas (gabarito inválido, saída fora do formato, saída faltando...).
 * A avaliação nunca "conserta" dados em silêncio: ela para e lista o que precisa ser resolvido.
 */
final class EvaluationException extends RuntimeException
{
    /** @param list<string> $problems */
    public function __construct(public readonly array $problems)
    {
        parent::__construct("A avaliação não pode continuar:\n- " . implode("\n- ", $problems));
    }
}
