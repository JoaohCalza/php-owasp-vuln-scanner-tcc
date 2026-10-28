<?php

declare(strict_types=1);

namespace Tcc\Rule\Config;

/**
 * Valor de texto de uma linha `chave = valor` (.env, .ini) ou `chave: valor` (.yml): tira as aspas, resolve os escapes
 * mais comuns de aspas duplas e corta o comentário no fim da linha, que só começa depois de um espaço (assim
 * `senha=abc#123` mantém o `#123`, como no .env e no YAML).
 */
final class ScalarValue
{
    /**
     * @param string $raw o que vem depois do `=` ou do `:`
     * @param string $comment caractere que inicia o comentário no fim da linha ('#' no .env e no YAML, ';' no .ini)
     */
    public static function parse(string $raw, string $comment): string
    {
        $raw = trim($raw);

        if ($raw === '') {
            return '';
        }

        if ($raw[0] === '"') {
            return self::quoted($raw, '"');
        }

        if ($raw[0] === "'") {
            return self::quoted($raw, "'");
        }

        $cut = preg_match('/(?:^|\s)' . preg_quote($comment, '/') . '/', $raw, $match, PREG_OFFSET_CAPTURE) === 1
            ? $match[0][1]
            : strlen($raw);

        return rtrim(substr($raw, 0, $cut));
    }

    /** Texto entre aspas; sem a aspa de fechamento, vale até o fim da linha (valores de várias linhas, como chaves PEM). */
    private static function quoted(string $raw, string $quote): string
    {
        $value = '';
        $length = strlen($raw);

        for ($i = 1; $i < $length; $i++) {
            $char = $raw[$i];

            if ($quote === '"' && $char === '\\' && $i + 1 < $length) {
                $next = $raw[++$i];
                $value .= match ($next) {
                    'n' => "\n",
                    't' => "\t",
                    default => $next,
                };
                continue;
            }

            if ($char === $quote) {
                if ($quote === "'" && ($raw[$i + 1] ?? '') === "'") {
                    $value .= "'"; // '' dentro de aspas simples (YAML)
                    $i++;
                    continue;
                }

                return $value;
            }

            $value .= $char;
        }

        return $value;
    }
}
