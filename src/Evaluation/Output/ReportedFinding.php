<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Output;

use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\Severity;
use Tcc\Evaluation\PathNormalizer;
use Tcc\Location;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Um achado VÁLIDO e DENTRO do escopo, lido da saída do algoritmo ou da IA (docs/formato-saida.md). Guarda o caminho
 * como veio e o caminho normalizado, que é o usado no matching.
 */
final readonly class ReportedFinding
{
    public string $normalizedFile;
    public ?string $normalizedOriginFile;

    /**
     * @param int $index posição do achado na lista "achados" do arquivo (começa em 1)
     */
    public function __construct(
        public int $index,
        public Category $category,
        public int $cwe,
        public string $owasp,
        public string $file,
        public int $line,
        public Severity $severity,
        public Confidence $confidence,
        public ?Location $origin,
        public string $description,
    ) {
        $this->normalizedFile = PathNormalizer::normalize($file);
        $this->normalizedOriginFile = $origin === null ? null : PathNormalizer::normalize($origin->file);
    }

    /** O achado declara a origem (source) num arquivo diferente do sink. */
    public function hasCrossFileOrigin(): bool
    {
        return $this->normalizedOriginFile !== null && $this->normalizedOriginFile !== $this->normalizedFile;
    }
}
