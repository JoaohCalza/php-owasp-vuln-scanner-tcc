<?php

declare(strict_types=1);

namespace Tcc\Rule\Config;

use Tcc\ProjectFiles;

/**
 * Lê um arquivo `.env` (`CHAVE=valor`, com `export` opcional, aspas e comentários com `#`). Cada linha com valor vira uma
 * entrada na linha do valor. Linhas que não são `CHAVE=valor` são ignoradas.
 */
final class EnvParser
{
    /** @return list<ConfigEntry> */
    public static function parse(string $contents): array
    {
        $entries = [];

        foreach (ProjectFiles::splitLines($contents) as $index => $raw) {
            $line = trim($raw);

            if ($line === '' || $line[0] === '#') {
                continue;
            }

            if (preg_match('/^(?:export\s+)?([A-Za-z_][A-Za-z0-9_.\-]*)\s*=(.*)$/s', $line, $match) === 1) {
                $entries[] = new ConfigEntry($index + 1, $match[1], ScalarValue::parse($match[2], '#'));
            }
        }

        return $entries;
    }
}
