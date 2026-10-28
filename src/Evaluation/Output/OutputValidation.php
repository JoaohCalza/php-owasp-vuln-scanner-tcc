<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Output;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Resultado da validação de uma saída (algoritmo ou IA). Separa os três casos da tarefa 03:
 * - (a) fora do formato: isValid() é false, $errors explica o motivo, e não há achados (a resposta não conta);
 * - (b) achados de categoria desconhecida: $outOfScope (fora das métricas, tabela "fora do escopo");
 * - (c) achados válidos: $findings.
 * $warnings registra o que não invalida a resposta (ex.: campos extras), para auditoria.
 */
final readonly class OutputValidation
{
    /**
     * @param list<string> $errors
     * @param list<string> $warnings
     * @param string $json o JSON avaliado (já sem o bloco Markdown, se havia)
     * @param array<string, mixed>|null $data o JSON decodificado (null se não decodificou)
     * @param list<ReportedFinding> $findings
     * @param list<OutOfScopeFinding> $outOfScope
     */
    public function __construct(
        public array $errors,
        public array $warnings,
        public bool $fromMarkdownBlock,
        public string $json,
        public ?array $data,
        public ?string $project,
        public ?string $approach,
        public array $findings,
        public array $outOfScope,
    ) {
    }

    public function isValid(): bool
    {
        return $this->errors === [];
    }
}
