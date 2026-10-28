<?php

declare(strict_types=1);

namespace Tcc\PhpStan;

/**
 * Uma evidência numa linha do arquivo analisado: o sink das categorias 7 e 8 (docs/metodologia-avaliacao.md, seção 1).
 * Na categoria 7 a linha é a do LITERAL do segredo, mesmo que ele seja usado em outro lugar; na 8 é a da CHAMADA
 * insegura, mesmo que a cifra ou o IV venham de uma constante ou variável definida em outra linha.
 */
final readonly class Occurrence
{
    public function __construct(
        public int $line,
        public Evidence $evidence,
    ) {
    }
}
