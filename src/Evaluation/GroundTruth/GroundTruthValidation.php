<?php

declare(strict_types=1);

namespace Tcc\Evaluation\GroundTruth;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Resultado da validação de um gabarito. Com qualquer erro, $groundTruth é null e o gabarito não pode ser usado.
 * Avisos não bloqueiam (ex.: métricas ainda não calculadas, itens próximos da mesma categoria).
 */
final readonly class GroundTruthValidation
{
    /**
     * @param list<string> $errors
     * @param list<string> $warnings
     */
    public function __construct(
        public array $errors,
        public array $warnings,
        public ?GroundTruth $groundTruth,
    ) {
    }

    public function isValid(): bool
    {
        return $this->errors === [];
    }
}
