<?php

declare(strict_types=1);

namespace Tcc\Evaluation;

use RuntimeException;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Executa um programa sem passar por shell (sem risco de injeção) e captura stdout, stderr e o código de saída.
 * O stderr vai para um arquivo temporário, e não para um pipe, para a leitura do stdout nunca travar quando o
 * processo escreve muito nos dois. É separado de Tcc\Tool\ProcessRunner de propósito: o código de avaliação não
 * importa nada do algoritmo (Tcc\Analyzer, Tcc\Tool, Tcc\Rule).
 */
final class Process
{
    /**
     * @param list<string> $command
     * @return array{stdout: string, stderr: string, exitCode: int}
     */
    public static function run(array $command, ?string $workingDir = null): array
    {
        $stderrFile = tempnam(sys_get_temp_dir(), 'tcc-stderr-');

        if ($stderrFile === false) {
            throw new RuntimeException('Não foi possível criar arquivo temporário');
        }

        try {
            $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['file', $stderrFile, 'w']], $pipes, $workingDir);

            if (!is_resource($process)) {
                throw new RuntimeException('Falha ao executar: ' . implode(' ', $command));
            }

            $stdout = (string) stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $exitCode = proc_close($process);

            return ['stdout' => $stdout, 'stderr' => (string) file_get_contents($stderrFile), 'exitCode' => $exitCode];
        } finally {
            @unlink($stderrFile);
        }
    }
}
