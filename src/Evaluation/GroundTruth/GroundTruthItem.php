<?php

declare(strict_types=1);

namespace Tcc\Evaluation\GroundTruth;

use Tcc\Enum\Category;
use Tcc\Location;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Uma vulnerabilidade do gabarito: um sink (arquivo + linha + categoria). O caminho já está na forma canônica
 * (o validador exige), e a posição na lista é a "ordem de g" usada como desempate no matching.
 */
final readonly class GroundTruthItem
{
    /**
     * @param int $position posição na lista "vulnerabilidades" (começa em 0)
     */
    public function __construct(
        public int $position,
        public string $id,
        public Category $category,
        public int $cwe,
        public string $file,
        public int $line,
        public bool $crossFile,
        public ?Location $origin,
        public string $note,
    ) {
    }
}
