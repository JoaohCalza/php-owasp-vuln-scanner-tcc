<?php

declare(strict_types=1);

namespace App;

use ZipArchive;

/**
 * Extrai o .zip enviado de forma segura. O código do projeto NUNCA é executado, só gravado em disco para análise.
 * O .rar chega aqui já convertido em .zip pelo RarConverter, e assim passa pelas mesmas proteções.
 *
 * Proteções:
 * - Zip Slip: entradas com "..", caminho absoluto ou letra de unidade fazem o .zip inteiro ser rejeitado;
 * - zip bomb: limite de número de arquivos e de bytes extraídos (o tamanho real é conferido durante a cópia);
 * - links simbólicos são ignorados;
 * - só são extraídos arquivos PHP e de configuração (o que o algoritmo analisa); vendor/, .git/ e node_modules/ ficam fora.
 *
 * Não usa ZipArchive::extractTo: cada arquivo é copiado para um caminho montado e validado aqui.
 */
final class ZipExtractor
{
    private const MAX_ENTRIES = 10_000;
    private const MAX_TOTAL_BYTES = 200 * 1024 * 1024;
    private const ALLOWED_EXTENSIONS = ['php', 'phtml', 'inc', 'ini', 'yml', 'yaml', 'json', 'xml', 'neon', 'conf', 'env'];
    private const IGNORED_DIRS = ['vendor', '.git', 'node_modules'];

    /**
     * @return string pasta raiz do projeto extraído (se o .zip tiver uma única pasta no topo, é ela)
     */
    public function extract(string $zipPath, string $targetDir): string
    {
        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            throw new UploadException('O arquivo enviado não é um .zip válido.');
        }

        try {
            if ($zip->numFiles > self::MAX_ENTRIES) {
                throw new UploadException('O arquivo compactado tem arquivos demais (limite: ' . self::MAX_ENTRIES . ').');
            }

            $totalBytes = 0;
            $phpFiles = 0;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);

                if (str_ends_with($name, '/')) {
                    continue; // entrada de diretório
                }

                $path = $this->safeRelativePath($name);

                if ($this->isSymlink($zip, $i) || !$this->isWanted($path)) {
                    continue;
                }

                $totalBytes += $this->copyEntry($zip, $i, "$targetDir/$path", self::MAX_TOTAL_BYTES - $totalBytes);

                if (in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['php', 'phtml', 'inc'], true)) {
                    $phpFiles++;
                }
            }
        } finally {
            $zip->close();
        }

        if ($phpFiles === 0) {
            throw new UploadException('Nenhum arquivo PHP foi encontrado no arquivo enviado.');
        }

        return $this->projectRoot($targetDir);
    }

    /** Normaliza o nome da entrada e rejeita o .zip se ela tentar sair da pasta de destino (Zip Slip). */
    private function safeRelativePath(string $name): string
    {
        $name = str_replace('\\', '/', $name);

        if (str_contains($name, "\0") || str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name)) {
            throw new UploadException('O arquivo compactado contém caminhos absolutos e foi rejeitado por segurança.');
        }

        $parts = array_filter(explode('/', $name), fn (string $p) => $p !== '' && $p !== '.');

        if (in_array('..', $parts, true)) {
            throw new UploadException('O arquivo compactado contém caminhos com ".." (Zip Slip) e foi rejeitado por segurança.');
        }

        return implode('/', $parts);
    }

    private function isSymlink(ZipArchive $zip, int $index): bool
    {
        $zip->getExternalAttributesIndex($index, $opsys, $attr);

        return $opsys === ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000;
    }

    private function isWanted(string $path): bool
    {
        foreach (explode('/', $path) as $dir) {
            if (in_array($dir, self::IGNORED_DIRS, true)) {
                return false;
            }
        }

        $file = basename($path);

        return str_starts_with($file, '.env')
            || in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), self::ALLOWED_EXTENSIONS, true);
    }

    /** Copia uma entrada respeitando o limite de bytes restante. Devolve quantos bytes foram gravados. */
    private function copyEntry(ZipArchive $zip, int $index, string $dest, int $remainingBytes): int
    {
        if (!is_dir(dirname($dest)) && !mkdir(dirname($dest), 0775, true)) {
            throw new UploadException('Não foi possível extrair o arquivo compactado.');
        }

        $in = $zip->getStreamIndex($index);
        $out = fopen($dest, 'wb');

        if ($in === false || $out === false) {
            throw new UploadException('Não foi possível extrair o arquivo compactado.');
        }

        // Copia 1 byte além do limite para detectar que ele foi ultrapassado
        $copied = stream_copy_to_stream($in, $out, $remainingBytes + 1);
        fclose($in);
        fclose($out);

        if ($copied === false || $copied > $remainingBytes) {
            throw new UploadException('O conteúdo do arquivo compactado passa do limite de ' . (self::MAX_TOTAL_BYTES >> 20) . ' MB.');
        }

        return $copied;
    }

    /** Se a pasta só contém uma subpasta (ex.: "meu-projeto/"), a raiz do projeto é essa subpasta. */
    private function projectRoot(string $dir): string
    {
        $entries = array_values(array_diff(scandir($dir), ['.', '..']));

        if (count($entries) === 1 && is_dir("$dir/$entries[0]")) {
            return $this->projectRoot("$dir/$entries[0]");
        }

        return $dir;
    }
}
