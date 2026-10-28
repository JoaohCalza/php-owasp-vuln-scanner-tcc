<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * O texto de um projeto pronto para colar como primeira mensagem de um chat novo: o prompt versionado com o código do
 * projeto no lugar do marcador. $text é exatamente o conteúdo do arquivo exportado, e $sha256 é o hash dele (vai no
 * registro da execução).
 */
final readonly class ExportedPrompt
{
    /**
     * @param ProjectInput $input a listagem do projeto que entrou no texto (arquivos, linhas, caracteres)
     * @param list<string> $warnings avisos que não impedem o export (ex.: o nome do projeto aparece no próprio código)
     */
    public function __construct(
        public string $project,
        public string $text,
        public string $sha256,
        public ProjectInput $input,
        public array $warnings,
    ) {
    }
}
