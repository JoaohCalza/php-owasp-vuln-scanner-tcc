<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Output;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Achado com categoria fora da lista fechada das 8 (ex.: a IA reporta "CSRF"). Fica fora das métricas e vai para a
 * tabela "fora do escopo" (docs/formato-saida.md, regra 2). Os outros campos não são validados e ficam como vieram.
 */
final readonly class OutOfScopeFinding
{
    /**
     * @param int $index posição na lista "achados" (começa em 1)
     * @param array<string, mixed> $data o achado como veio
     */
    public function __construct(
        public int $index,
        public string $category,
        public array $data,
    ) {
    }

    /** Valor de um campo em texto, para a tabela (vazio se ausente). */
    public function field(string $name): string
    {
        $value = $this->data[$name] ?? null;

        return match (true) {
            $value === null => '',
            is_string($value) => $value,
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => (string) $value,
            default => json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '',
        };
    }
}
