<?php

declare(strict_types=1);

namespace Tcc;

/**
 * Representa uma posição no código: arquivo (caminho relativo à raiz do projeto, com "/") e linha.
 * Usada para o sink (onde a vulnerabilidade acontece) e para a origem (de onde vem o dado do usuário).
 */
final readonly class Location
{
    public function __construct(
        public string $file,
        public int $line,
    ) {
    }

    /** @return array{arquivo: string, linha: int} */
    public function toArray(): array
    {
        return ['arquivo' => $this->file, 'linha' => $this->line];
    }
}
