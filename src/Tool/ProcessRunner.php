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
        // O stderr vai para um arquivo temporário: se fosse um pipe lido só depois do stdout, um stderr grande
        // encheria o buffer e travaria os dois processos.
        $stderrFile = tempnam(sys_get_temp_dir(), 'tcc-stderr-');

        if ($stderrFile === false) {
            throw new RuntimeException('Não foi possível criar um arquivo temporário.');
        }

        try {
            $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $stderrFile, 'w']];
            $process = proc_open($command, $descriptors, $pipes, $workingDir);

            if (!is_resource($process)) {
                throw new RuntimeException('Falha ao executar: ' . implode(' ', $command));
            }

            fclose($pipes[0]); // nada é enviado pela entrada padrão
            $stdout = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $exitCode = proc_close($process);

            return [
                'stdout' => (string) $stdout,
                'stderr' => (string) file_get_contents($stderrFile),
                'exitCode' => $exitCode,
            ];
        } finally {
            unlink($stderrFile);
        }
    }
}
