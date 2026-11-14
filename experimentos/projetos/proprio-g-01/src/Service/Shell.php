<?php

declare(strict_types=1);

namespace Loja\Service;





final class Shell
{

    private array $lastOutput = [];
    private int $lastCode = 0;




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


    public function lastOutput(): array
    {
        return $this->lastOutput;
    }

    public function succeeded(): bool
    {
        return $this->lastCode === 0;
    }
}
