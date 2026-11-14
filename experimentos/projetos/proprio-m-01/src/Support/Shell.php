<?php

namespace Escola\Support;

class Shell
{
    private array $history = [];

    public function __construct(private string $workdir)
    {
    }

    public function run(string $command): array
    {
        $previous = getcwd();
        if (is_dir($this->workdir)) {
            chdir($this->workdir);
        }

        $started = microtime(true);
        $output = [];
        $code = 0;
        exec($command . ' 2>&1', $output, $code);

        if ($previous !== false) {
            chdir($previous);
        }

        $entry = [
            'comando' => $command,
            'codigo' => $code,
            'saida' => $output,
            'duracao' => round(microtime(true) - $started, 3),
        ];
        $this->history[] = $entry;

        return $entry;
    }
}
