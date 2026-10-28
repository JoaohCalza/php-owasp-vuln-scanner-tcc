<?php

declare(strict_types=1);

namespace Tcc\Evaluation;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * O que o bin/evaluate lê do registro de uma execução da IA, gravado pelo executor da tarefa 05 em
 * registros/ia/<modelo>/<projeto>/execucao-<n>.json (contrato em docs/metodologia-avaliacao.md, seção 7.8):
 * - "status_formato": VALIDO | VALIDO_MARKDOWN | FALHA_FORMATO | RECUSA (o estado final da execução);
 * - "tentativas": nº de respostas importadas na execução (1 a 3).
 * Os demais campos do registro (modelo, data da consulta, raciocínio estendido...) não entram nas métricas.
 */
final readonly class ExecutionRecord
{
    public const VALID = 'VALIDO';
    public const VALID_MARKDOWN = 'VALIDO_MARKDOWN';
    public const FORMAT_FAILURE = 'FALHA_FORMATO';
    public const REFUSAL = 'RECUSA';
    public const STATUSES = [self::VALID, self::VALID_MARKDOWN, self::FORMAT_FAILURE, self::REFUSAL];

    public function __construct(
        public ?string $formatStatus,
        public ?int $attempts,
    ) {
    }

    /** A execução terminou sem resposta aproveitável e foi gravada com "achados": []. */
    public function isFailure(): bool
    {
        return in_array($this->formatStatus, [self::FORMAT_FAILURE, self::REFUSAL], true);
    }
}
