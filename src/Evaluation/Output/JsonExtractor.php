<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Output;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção). Reutilizado pelo executor da IA (tarefa 05).
 *
 * Tira o JSON do texto de uma resposta. Decisão de 26/10/2026: JSON dentro de bloco Markdown é aceito e contado à
 * parte. Interpretação conservadora (docs/metodologia-avaliacao.md, seção 7): só é aceito quando a resposta INTEIRA
 * é um único bloco (```json ... ``` ou ``` ... ```), sem texto antes ou depois. Qualquer outro texto segue como veio
 * e falha na decodificação, ou seja, conta como fora do formato.
 */
final class JsonExtractor
{
    private const FENCED_BLOCK = '/\A```[ \t]*(?:json)?[ \t]*\R(.*?)\R?[ \t]*```\z/is';

    public static function extract(string $text): ExtractedJson
    {
        if (str_starts_with($text, "\u{FEFF}")) {
            $text = substr($text, 3);
        }

        $text = trim($text);

        if (preg_match(self::FENCED_BLOCK, $text, $match) === 1) {
            return new ExtractedJson($match[1], true);
        }

        return new ExtractedJson($text, false);
    }
}
