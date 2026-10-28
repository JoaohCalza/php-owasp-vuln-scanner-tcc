<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

use JsonException;
use RuntimeException;
use Tcc\Evaluation\Files;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Onde o importador grava (estrutura em experimentos/README.md). Há UMA execução por projeto (execucao-1), e o nome da
 * pasta do modelo é o ModelSlug ("claude-opus-5-5"):
 * - saidas/ia/<modelo>/<projeto>/execucao-1.json: a resposta validada (o que o bin/evaluate lê);
 * - saidas/ia/<modelo>/<projeto>/execucao-1.bruta.txt: o texto original da resposta aceita (ou da última tentativa);
 * - saidas/ia/<modelo>/<projeto>/execucao-1.tentativa-<k>.bruta.txt: o texto de cada tentativa, assim que é importada
 *   (a última vira o .bruta.txt quando a execução termina);
 * - registros/ia/<modelo>/<projeto>/execucao-1.json: metadados da execução (contrato: metodologia, seção 7.8);
 * - registros/ia/<modelo>/<projeto>/execucao-1.pendente.json: as tentativas já feitas, enquanto a execução não termina.
 *
 * A existência do execucao-1.json é o que marca a execução como concluída. Por isso ele é gravado por último, e o estado
 * pendente só some depois dele: uma interrupção no meio nunca deixa uma saída sem o registro.
 */
final readonly class ExecutionStore
{
    public const EXECUTION = 1;

    private string $baseDir;

    public function __construct(string $baseDir)
    {
        $this->baseDir = rtrim(str_replace('\\', '/', $baseDir), '/');
    }

    public function hasOutput(string $folder, string $project): bool
    {
        return is_file($this->outputPath($folder, $project));
    }

    public function outputPath(string $folder, string $project): string
    {
        return "$this->baseDir/saidas/ia/$folder/$project/execucao-" . self::EXECUTION . '.json';
    }

    public function rawPath(string $folder, string $project, ?int $attempt = null): string
    {
        $suffix = $attempt === null ? 'bruta.txt' : "tentativa-$attempt.bruta.txt";

        return "$this->baseDir/saidas/ia/$folder/$project/execucao-" . self::EXECUTION . ".$suffix";
    }

    public function recordPath(string $folder, string $project): string
    {
        return "$this->baseDir/registros/ia/$folder/$project/execucao-" . self::EXECUTION . '.json';
    }

    public function pendingPath(string $folder, string $project): string
    {
        return "$this->baseDir/registros/ia/$folder/$project/execucao-" . self::EXECUTION . '.pendente.json';
    }

    /** Caminho relativo à pasta dos experimentos, como aparece nos registros e nas mensagens. */
    public function relative(string $path): string
    {
        return Files::relative($path, $this->baseDir);
    }

    /**
     * As tentativas já importadas e ainda sem desfecho, ou null se não há execução em andamento.
     *
     * @return array<string, mixed>|null
     * @throws RuntimeException estado ilegível
     */
    public function readPending(string $folder, string $project): ?array
    {
        $path = $this->pendingPath($folder, $project);

        if (!is_file($path)) {
            return null;
        }

        try {
            $state = json_decode(Files::read($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException("O estado das tentativas ($path) está ilegível; refaça com --force.", 0, $e);
        }

        if (!is_array($state) || !is_array($state['tentativas'] ?? null)) {
            throw new RuntimeException("O estado das tentativas ($path) está incompleto; refaça com --force.");
        }

        return $state;
    }

    /** @param array<string, mixed> $state */
    public function writePending(string $folder, string $project, array $state): void
    {
        Files::writeAtomically($this->pendingPath($folder, $project), Files::encodeJson($state));
    }

    /** Guarda o texto original de uma tentativa assim que ela chega, antes de qualquer decisão. */
    public function writeAttempt(string $folder, string $project, int $attempt, string $text): void
    {
        Files::writeAtomically($this->rawPath($folder, $project, $attempt), $text);
    }

    /**
     * Fecha a execução: a última tentativa vira o .bruta.txt, grava o registro e, por último, a resposta validada; só
     * então o estado pendente some.
     *
     * @param array<string, mixed> $record
     * @param array<string, mixed> $output
     */
    public function finalize(string $folder, string $project, int $lastAttempt, array $record, array $output): void
    {
        $last = $this->rawPath($folder, $project, $lastAttempt);

        Files::writeAtomically($this->rawPath($folder, $project), Files::read($last));
        Files::writeAtomically($this->recordPath($folder, $project), Files::encodeJson($record));
        Files::writeAtomically($this->outputPath($folder, $project), Files::encodeJson($output));
        @unlink($last);
        @unlink($this->pendingPath($folder, $project));
    }

    /** Apaga tudo o que a execução gravou (a saída validada primeiro, que é o marcador de concluída). */
    public function clear(string $folder, string $project): void
    {
        $outputDir = dirname($this->outputPath($folder, $project));
        $paths = [
            $this->outputPath($folder, $project),
            $this->rawPath($folder, $project),
            ...(glob("$outputDir/execucao-" . self::EXECUTION . '.tentativa-*.bruta.txt') ?: []),
            $this->recordPath($folder, $project),
            $this->pendingPath($folder, $project),
        ];

        foreach ($paths as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
