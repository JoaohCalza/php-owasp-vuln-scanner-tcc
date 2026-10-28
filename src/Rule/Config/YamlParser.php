<?php

declare(strict_types=1);

namespace Tcc\Rule\Config;

use Tcc\ProjectFiles;

/**
 * Leitor de YAML por linha, só para achar `chave: valor` e a linha do valor (não é um parser de YAML completo). Entende
 * mapas aninhados (a chave é o último nome do caminho), itens de lista com mapa (`- chave: valor`), itens de lista no
 * estilo de ambiente do docker-compose (`- CHAVE=valor`), valores entre aspas e comentários com ` #`.
 *
 * Ignora o que não é valor de texto: chave sem valor (o mapa vem nas linhas de baixo), blocos `|` e `>` (o texto deles
 * não é lido como mapa), âncoras, aliases, tags e coleções em linha (`{...}`, `[...]`).
 */
final class YamlParser
{
    /** @return list<ConfigEntry> */
    public static function parse(string $contents): array
    {
        $entries = [];
        $blockIndent = null;

        foreach (ProjectFiles::splitLines($contents) as $index => $raw) {
            $trimmed = trim($raw);
            $indent = strlen($raw) - strlen(ltrim($raw));

            if ($blockIndent !== null) {
                if ($trimmed === '' || $indent > $blockIndent) {
                    continue; // corpo de um bloco | ou >
                }

                $blockIndent = null;
            }

            if ($trimmed === '' || $trimmed[0] === '#' || $trimmed === '---' || $trimmed === '...') {
                continue;
            }

            // marcadores de item de lista: "- ", "- - "
            $isListItem = false;
            $body = $trimmed;

            while (preg_match('/^-(?:\s+(.*))?$/', $body, $match) === 1) {
                $isListItem = true;
                $body = trim($match[1] ?? '');
            }

            if ($body === '') {
                continue;
            }

            // - CHAVE=valor (variáveis de ambiente do docker-compose)
            if ($isListItem && preg_match('/^([A-Za-z_][A-Za-z0-9_.\-]*)=(.*)$/s', $body, $env) === 1) {
                $entries[] = new ConfigEntry($index + 1, $env[1], ScalarValue::parse($env[2], '#'));
                continue;
            }

            $pair = self::pair($body);

            if ($pair === null) {
                continue;
            }

            [$key, $rawValue] = $pair;
            $rawValue = trim($rawValue);

            if (preg_match('/^[|>][+\-0-9]*(?:\s+#.*)?$/', $rawValue) === 1) {
                $blockIndent = $indent;
                continue;
            }

            if ($rawValue === '' || str_contains('&*!{[#', $rawValue[0])) {
                continue;
            }

            $entries[] = new ConfigEntry($index + 1, $key, ScalarValue::parse($rawValue, '#'));
        }

        return $entries;
    }

    /**
     * Separa `chave: valor` no primeiro `:` seguido de espaço ou do fim da linha (assim `url: http://x` mantém a URL).
     *
     * @return array{string, string}|null
     */
    private static function pair(string $body): ?array
    {
        if ($body[0] === '"' || $body[0] === "'") {
            if (preg_match('/^(["\'])(.*?)\1\s*:(?:\s+(.*))?$/', $body, $match) !== 1) {
                return null;
            }

            return [$match[2], $match[3] ?? ''];
        }

        if (preg_match('/^([^\s#][^#]*?)\s*:(?:\s+(.*))?$/', $body, $match) !== 1) {
            return null;
        }

        return [$match[1], $match[2] ?? ''];
    }
}
