<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Output;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * O JSON tirado de uma resposta e se ele veio dentro de um bloco de código Markdown (contado à parte).
 */
final readonly class ExtractedJson
{
    public function __construct(
        public string $json,
        public bool $fromMarkdownBlock,
    ) {
    }
}
