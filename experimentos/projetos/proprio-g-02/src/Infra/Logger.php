<?php

declare(strict_types=1);

namespace Clinica\Infra;

final class Logger
{
    private string $directory;

    public function __construct(string $directory)
    {
        $this->directory = rtrim($directory, '/');
    }

    public function info(string $message, array $context = []): void
    {
        $this->write('INFO', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->write('WARN', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->write('ERROR', $message, $context);
    }

    public function tail(int $lines = 100): array
    {
        $file = $this->currentFile();
        if (!is_file($file)) {
            return [];
        }

        $content = file($file, FILE_IGNORE_NEW_LINES) ?: [];

        return array_slice($content, -$lines);
    }

    private function write(string $level, string $message, array $context): void
    {
        $line = sprintf(
            "[%s] %s %s %s\n",
            date('Y-m-d H:i:s'),
            $level,
            str_replace(["\r", "\n"], ' ', $message),
            $context === [] ? '' : json_encode($context, JSON_UNESCAPED_UNICODE)
        );

        @file_put_contents($this->currentFile(), $line, FILE_APPEND | LOCK_EX);
    }

    private function currentFile(): string
    {
        return $this->directory . '/clinica-' . date('Y-m-d') . '.log';
    }
}
