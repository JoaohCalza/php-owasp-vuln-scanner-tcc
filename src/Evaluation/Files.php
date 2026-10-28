<?php

declare(strict_types=1);

namespace Tcc\Evaluation;

use RuntimeException;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Leitura e gravação dos arquivos dos experimentos: JSON sempre no mesmo formato (determinístico) e gravação atômica
 * (arquivo temporário + rename), para uma execução interrompida não deixar arquivo pela metade.
 */
final class Files
{
    public const JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR;

    public static function encodeJson(mixed $data): string
    {
        return json_encode($data, self::JSON_FLAGS) . "\n";
    }

    public static function read(string $path): string
    {
        $contents = is_file($path) ? file_get_contents($path) : false;

        if ($contents === false) {
            throw new RuntimeException("Não foi possível ler $path");
        }

        return $contents;
    }

    public static function writeAtomically(string $path, string $contents): void
    {
        $dir = dirname($path);

        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("Não foi possível criar a pasta $dir");
        }

        $temporary = $dir . '/.' . basename($path) . '.' . bin2hex(random_bytes(4)) . '.tmp';

        if (file_put_contents($temporary, $contents) === false || !rename($temporary, $path)) {
            @unlink($temporary);

            throw new RuntimeException("Não foi possível gravar $path");
        }
    }

    public static function sha256(string $path): string
    {
        return hash('sha256', self::read($path));
    }

    /** Caminho relativo a $base (com "/"), para os registros não dependerem da máquina. */
    public static function relative(string $path, string $base): string
    {
        $path = str_replace('\\', '/', $path);
        $base = rtrim(str_replace('\\', '/', $base), '/') . '/';

        return str_starts_with($path, $base) ? substr($path, strlen($base)) : $path;
    }
}
