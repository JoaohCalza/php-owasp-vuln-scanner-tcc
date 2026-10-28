<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * A entrada de um projeto como a IA a recebe: os arquivos do filtro Tcc\ProjectFiles (os mesmos do algoritmo), em
 * ordem de caminho, cada um com o cabeçalho "=== arquivo: <caminho> ===" e as linhas numeradas ("  12| código").
 * O nome do projeto não entra no texto.
 */
final readonly class ProjectInput
{
    /**
     * @param string $text a listagem, pronta para entrar no prompt (no lugar de {{PROJETO}})
     * @param string $sha256 SHA-256 do texto (identifica exatamente o que a IA recebeu do projeto)
     * @param int $files arquivos na listagem (PHP e configuração)
     * @param int $lines linhas de código somadas, pela regra Tcc\ProjectFiles::countLines
     * @param int $characters caracteres (UTF-8) do texto (o tamanho do que vai para o chat)
     * @param list<string> $warnings ajustes feitos no envio (ex.: arquivo convertido para UTF-8)
     */
    public function __construct(
        public string $text,
        public string $sha256,
        public int $files,
        public int $lines,
        public int $characters,
        public array $warnings,
    ) {
    }
}
