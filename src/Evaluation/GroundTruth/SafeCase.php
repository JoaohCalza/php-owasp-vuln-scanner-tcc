<?php

declare(strict_types=1);

namespace Tcc\Evaluation\GroundTruth;

use Tcc\Enum\Category;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Caso seguro do gabarito (isca: sanitizer correto, prepared statement, whitelist...). É só informativo: não entra
 * na contagem, mas marca os FPs que caem nele, para a análise dos falsos positivos.
 */
final readonly class SafeCase
{
    public function __construct(
        public string $file,
        public int $line,
        public Category $category,
        public string $reason,
    ) {
    }
}
