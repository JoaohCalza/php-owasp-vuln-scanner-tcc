<?php

declare(strict_types=1);

namespace Tcc\Evaluation;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Normalização de caminhos usada no matching (docs/metodologia-avaliacao.md, seção 7): "\" vira "/", barras
 * repetidas são colapsadas e "./" e "/" iniciais são removidos. Nada além disso: ".." e "./" no meio do caminho não
 * são resolvidos, e a comparação continua sensível a maiúsculas e minúsculas.
 */
final class PathNormalizer
{
    public static function normalize(string $path): string
    {
        $path = (string) preg_replace('#/{2,}#', '/', str_replace('\\', '/', $path));

        do {
            $previous = $path;
            $path = ltrim($path, '/');

            if (str_starts_with($path, './')) {
                $path = substr($path, 2);
            }
        } while ($path !== $previous);

        return $path;
    }

    /** Último segmento de um caminho já normalizado (usado só na tabela diagnóstica de quase acertos). */
    public static function fileName(string $normalizedPath): string
    {
        $position = strrpos($normalizedPath, '/');

        return $position === false ? $normalizedPath : substr($normalizedPath, $position + 1);
    }
}
