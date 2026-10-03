<?php

declare(strict_types=1);

namespace Tcc\Tool;

use RuntimeException;

/**
 * Utilitário para executar programas externos (Psalm, PHPStan) e capturar stdout, stderr e código de saída.
 * Executa sem passar por shell, evitando Command Injection na própria ferramenta.
 */
final class ProcessRunner
{
    /**
     * @param list<string> $command comando e argumentos (sem shell, evita injeção)
     * @return array{stdout: string, stderr: string, exitCode: int}
     */
    public static function run(array $command, ?string $workingDir = null): array
    {
        $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = proc_open($command, $descriptors, $pipes, $workingDir);

        if (!is_resource($process)) {
            throw new RuntimeException('Falha ao executar: ' . implode(' ', $command));
        }

        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return ['stdout' => (string) $stdout, 'stderr' => (string) $stderr, 'exitCode' => proc_close($process)];
    }
}
