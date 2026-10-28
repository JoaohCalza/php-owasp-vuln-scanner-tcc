<?php

declare(strict_types=1);

namespace Tcc\Rule\Config;

/**
 * Um valor de texto lido de um arquivo de configuração: a linha DO VALOR (a que o escopo pede para o achado, ver
 * docs/metodologia-avaliacao.md, seção 1), a chave a que ele pertence (o último nome do caminho, ex.: `password` em
 * `db.password`; null para itens de lista sem chave) e o valor, já sem aspas.
 */
final readonly class ConfigEntry
{
    public function __construct(
        public int $line,
        public ?string $key,
        public string $value,
    ) {
    }
}
