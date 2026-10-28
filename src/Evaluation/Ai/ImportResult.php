<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * O desfecho de um import (uma tentativa):
 * - ACCEPTED: a resposta foi aceita e a execução está concluída;
 * - RETRY: a tentativa falhou e ainda há tentativas: o usuário reenvia o MESMO arquivo exportado num chat novo;
 * - FAILED: a última tentativa também falhou: a execução foi gravada com "achados": [] e o estado final registrado.
 */
final readonly class ImportResult
{
    public const ACCEPTED = 'ACEITA';
    public const RETRY = 'REENVIAR';
    public const FAILED = 'FALHA_REGISTRADA';

    /**
     * @param string $attemptResult o que aconteceu com esta tentativa (VALIDO, VALIDO_MARKDOWN, FORMATO_INVALIDO, VAZIA, RECUSA)
     * @param string|null $status status_formato final da execução (null enquanto há tentativas pela frente)
     * @param list<string> $errors por que a tentativa não foi aceita
     * @param list<string> $paths arquivos gravados, relativos à pasta dos experimentos
     * @param list<string> $warnings
     */
    public function __construct(
        public string $outcome,
        public int $attempt,
        public int $maxAttempts,
        public string $attemptResult,
        public ?string $status,
        public array $errors,
        public int $findings,
        public int $outOfScope,
        public array $paths,
        public array $warnings,
    ) {
    }
}
