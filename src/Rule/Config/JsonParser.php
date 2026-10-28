<?php

declare(strict_types=1);

namespace Tcc\Rule\Config;

/**
 * Leitor de JSON por caracteres, só para achar os valores de texto de cada chave de objeto e a LINHA em que eles
 * começam (json_decode não informa linhas). Tolerante: JSON com erro de sintaxe não derruba a análise, o que foi lido
 * antes do erro é devolvido (uma string que não termina encerra a leitura). Itens de array e valores que não são texto
 * são ignorados.
 */
final class JsonParser
{
    /** @return list<ConfigEntry> */
    public static function parse(string $contents): array
    {
        $entries = [];
        $length = strlen($contents);
        $line = 1;
        /** @var list<array{type: string, key: ?string, expectKey: bool}> $stack */
        $stack = [];

        for ($i = 0; $i < $length; $i++) {
            $char = $contents[$i];

            if ($char === "\n") {
                $line++;
                continue;
            }

            if ($char === '"') {
                $startLine = $line;
                $end = self::stringEnd($contents, $i);

                if ($end === null) {
                    break; // string que não termina: o arquivo está truncado, nada mais é confiável
                }

                $text = self::decode(substr($contents, $i + 1, $end - $i - 1));
                $line += substr_count($contents, "\n", $i, $end - $i);
                $i = $end;
                $top = count($stack) - 1;

                if ($top >= 0 && $stack[$top]['type'] === 'object') {
                    if ($stack[$top]['expectKey']) {
                        $stack[$top]['key'] = $text;
                    } elseif ($stack[$top]['key'] !== null) {
                        $entries[] = new ConfigEntry($startLine, $stack[$top]['key'], $text);
                    }
                }

                continue;
            }

            $top = count($stack) - 1;

            switch ($char) {
                case '{':
                    $stack[] = ['type' => 'object', 'key' => null, 'expectKey' => true];
                    break;
                case '[':
                    $stack[] = ['type' => 'array', 'key' => null, 'expectKey' => false];
                    break;
                case '}':
                case ']':
                    array_pop($stack);
                    break;
                case ':':
                    if ($top >= 0 && $stack[$top]['type'] === 'object') {
                        $stack[$top]['expectKey'] = false;
                    }
                    break;
                case ',':
                    if ($top >= 0 && $stack[$top]['type'] === 'object') {
                        $stack[$top]['expectKey'] = true;
                        $stack[$top]['key'] = null;
                    }
                    break;
            }
        }

        return $entries;
    }

    /** Posição da aspa que fecha a string que abre em $start, ou null se ela não fecha. */
    private static function stringEnd(string $contents, int $start): ?int
    {
        $length = strlen($contents);

        for ($i = $start + 1; $i < $length; $i++) {
            if ($contents[$i] === '\\') {
                $i++;
            } elseif ($contents[$i] === '"') {
                return $i;
            }
        }

        return null;
    }

    private static function decode(string $raw): string
    {
        $decoded = json_decode('"' . $raw . '"');

        return is_string($decoded) ? $decoded : $raw;
    }
}
