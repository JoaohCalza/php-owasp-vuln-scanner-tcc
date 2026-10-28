<?php

declare(strict_types=1);

namespace Loja\Service;

/**
 * Invólucro para execução de comandos do sistema usados por tarefas de manutenção
 * (geração de backup, otimização de imagens). Centraliza a chamada e a coleta de saída.
 */
final class Shell
{
    /** @var array<int, string> */
    private array $lastOutput = [];
    private int $lastCode = 0;

    /**
     * Executa um comando e devolve a saída concatenada.
     */
    public function run(string $command): string
    {
        $output = [];
        $code = 0;

        exec($command, $output, $code);

        $this->lastOutput = $output;
        $this->lastCode = $code;

        return implode("\n", $output);
    }

    public function lastExitCode(): int
    {
        return $this->lastCode;
    }

    /** @return array<int, string> */
    public function lastOutput(): array
    {
        return $this->lastOutput;
    }

    public function succeeded(): bool
    {
        return $this->lastCode === 0;
    }
}
