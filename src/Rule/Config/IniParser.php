<?php

declare(strict_types=1);

namespace Tcc\Rule\Config;

use Tcc\ProjectFiles;

/**
 * Lê um arquivo `.ini` (`chave = valor`, seções `[x]` ignoradas, comentários com `;` ou `#` no começo da linha e `;` no
 * fim dela). Não usa parse_ini_file: ele não informa a linha e falha com valores que contêm caracteres especiais.
 */
final class IniParser
{
    /** @return list<ConfigEntry> */
    public static function parse(string $contents): array
    {
        $entries = [];

        foreach (ProjectFiles::splitLines($contents) as $index => $raw) {
            $line = trim($raw);

            if ($line === '' || in_array($line[0], [';', '#', '['], true)) {
                continue;
            }

            if (preg_match('/^([^=]+?)\s*=(.*)$/s', $line, $match) === 1) {
                // lista do PHP: senha[] = x tem a chave "senha"
                $entries[] = new ConfigEntry($index + 1, rtrim($match[1], '[] '), ScalarValue::parse($match[2], ';'));
            }
        }

        return $entries;
    }
}
