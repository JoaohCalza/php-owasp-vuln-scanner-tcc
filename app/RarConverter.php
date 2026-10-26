<?php

declare(strict_types=1);

namespace App;

/**
 * Suporte a .rar. O PHP não lê RAR nativamente (a extensão PECL "rar" não compila no PHP 8.3), então o .rar é
 * convertido em .zip pelo bsdtar (libarchive, instalado no Dockerfile) e depois passa pela MESMA extração segura
 * do ZipExtractor (Zip Slip, zip bomb, symlinks, filtro de arquivos). Nesta etapa nada é extraído para o disco.
 */
final class RarConverter
{
    private const MAX_ZIP_BYTES = 300 * 1024 * 1024;
    private const TIMEOUT_SECONDS = 120;

    public function toZip(string $rarPath, string $zipPath): void
    {
        // "@arquivo" faz o bsdtar ler as entradas de outro arquivo compactado; "-cf -" grava o .zip na saída padrão.
        // O "timeout" interrompe arquivos que demoram demais para descompactar (ex.: RAR bomb).
        $command = ['timeout', (string) self::TIMEOUT_SECONDS, 'bsdtar', '--format', 'zip', '-cf', '-', '@' . $rarPath];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
        $out = fopen($zipPath, 'wb');

        if (!is_resource($process) || $out === false) {
            throw new UploadException('Não foi possível ler o .rar.');
        }

        $written = 0;

        while (!feof($pipes[1])) {
            $chunk = (string) fread($pipes[1], 65536);
            $written += strlen($chunk);

            if ($written > self::MAX_ZIP_BYTES) {
                fclose($pipes[1]);
                fclose($out);
                proc_terminate($process);
                proc_close($process);

                throw new UploadException('O conteúdo do .rar passa do limite de ' . (self::MAX_ZIP_BYTES >> 20) . ' MB.');
            }

            fwrite($out, $chunk);
        }

        fclose($pipes[1]);
        fclose($out);

        $exitCode = proc_close($process);

        if ($exitCode === 124) {
            throw new UploadException('A leitura do .rar demorou demais e foi interrompida.');
        }

        if ($exitCode !== 0) {
            throw new UploadException('Não foi possível ler o .rar: o arquivo é inválido, está corrompido ou tem senha.');
        }
    }
}
