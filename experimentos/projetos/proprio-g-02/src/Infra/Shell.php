<?php

declare(strict_types=1);

namespace Clinica\Infra;

final class Shell
{
    private Logger $logger;

    private int $lastExitCode = 0;

    public function __construct(Logger $logger)
    {
        $this->logger = $logger;
    }

    public function run(string $command): array
    {
        $output = [];
        $exitCode = 0;

        $started = microtime(true);
        exec($command . ' 2>&1', $output, $exitCode);
        $elapsed = round((microtime(true) - $started) * 1000);

        $this->lastExitCode = $exitCode;
        $this->logger->info('Comando externo concluído', [
            'programa' => strtok($command, ' '),
            'codigo' => $exitCode,
            'ms' => $elapsed,
        ]);

        return $output;
    }

    public function succeeded(): bool
    {
        return $this->lastExitCode === 0;
    }

    public function lastExitCode(): int
    {
        return $this->lastExitCode;
    }
}
