<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

use RuntimeException;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Monta o que o usuário cola no chat do claude.ai (a consulta à IA é manual): o prompt versionado, que já traz as regras
 * e o formato da resposta, com o código do projeto no lugar de {{PROJETO}}. O chat não tem mensagem de sistema, então
 * tudo vai num texto só. O código vem do filtro Tcc\ProjectFiles (os mesmos arquivos que o algoritmo analisa), em ordem
 * de caminho, com o cabeçalho `=== arquivo: <caminho> ===` e as linhas `  12| código` (ProjectInputBuilder).
 *
 * A saída é DETERMINÍSTICA: só depende do prompt e do código do projeto, então a mesma entrada gera os mesmos bytes e o
 * mesmo SHA-256 (o importador o recalcula para o registro). O texto que o exportador acrescenta (o prompt) nunca tem o
 * nome do projeto, nem nada de gabaritos, saídas, registros ou docs. Se o próprio código do projeto contém o nome dele
 * (ex.: o DVWA tem "dvwa" nos nomes de arquivo), isso é do dataset, não do exportador: vira só um aviso.
 */
final class PromptExporter
{
    public function __construct(
        private readonly string $projectsDir,
        private readonly PromptVersion $prompt,
        private readonly ProjectInputBuilder $builder = new ProjectInputBuilder(),
    ) {
    }

    /**
     * @throws RuntimeException projeto sem arquivos do escopo, ou prompt que traz o nome do projeto
     */
    public function build(string $project): ExportedPrompt
    {
        if (stripos($this->prompt->template, $project) !== false) {
            throw new RuntimeException(
                "O texto do prompt {$this->prompt->version} contém o nome do projeto ($project): o nome nunca pode ir para a IA.",
            );
        }

        $input = $this->builder->build(rtrim($this->projectsDir, '/') . "/$project");

        if ($input->files === 0) {
            throw new RuntimeException("O projeto $project não tem arquivos do escopo para enviar à IA.");
        }

        $text = $this->prompt->render($input->text);
        $warnings = [];
        $occurrences = substr_count(strtolower($input->text), strtolower($project));

        if ($occurrences > 0) {
            $warnings[] = "o nome do projeto aparece $occurrences vez(es) no próprio código (nomes de arquivo ou texto); "
                . 'é do dataset, o exportador não o acrescentou';
        }

        return new ExportedPrompt($project, $text, hash('sha256', $text), $input, $warnings);
    }
}
