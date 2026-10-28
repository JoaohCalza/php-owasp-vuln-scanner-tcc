<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

use InvalidArgumentException;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * O nome da pasta de um modelo em saidas/ia/ e registros/ia/. O modelo é informado à mão, como texto livre
 * ("Claude Opus 5.5"); a pasta é a forma sem espaços e sem pontos ("claude-opus-5-5"), que é também o nome que o
 * `bin/evaluate --modelos` usa. O texto original fica no registro.
 */
final class ModelSlug
{
    public static function from(string $model): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $model), '-'));

        if ($slug === '') {
            throw new InvalidArgumentException('O modelo precisa ter pelo menos uma letra ou dígito.');
        }

        return $slug;
    }
}
