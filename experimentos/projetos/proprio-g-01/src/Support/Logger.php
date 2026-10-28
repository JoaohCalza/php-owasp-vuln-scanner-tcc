<?php

declare(strict_types=1);

namespace Loja\Support;

/**
 * Logger simples em arquivo, com níveis. O caminho do arquivo é fixo (definido no
 * construtor), nunca controlado pela requisição.
 */
final class Logger
{
    public const DEBUG = 'debug';
    public const INFO = 'info';
    public const WARNING = 'warning';
    public const ERROR = 'error';

    private string $file;
    private string $minLevel;

    /** @var array<string, int> */
    private const WEIGHTS = [
        self::DEBUG => 10,
        self::INFO => 20,
        self::WARNING => 30,
        self::ERROR => 40,
    ];

    public function __construct(string $file, string $minLevel = self::INFO)
    {
        $this->file = $file;
        $this->minLevel = $minLevel;
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log(self::DEBUG, $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log(self::INFO, $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log(self::WARNING, $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log(self::ERROR, $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function log(string $level, string $message, array $context = []): void
    {
        if ((self::WEIGHTS[$level] ?? 0) < (self::WEIGHTS[$this->minLevel] ?? 0)) {
            return;
        }

        $line = sprintf(
            "[%s] %s: %s %s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            $context === [] ? '' : json_encode($context, JSON_UNESCAPED_UNICODE)
        );

        $dir = dirname($this->file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        @file_put_contents($this->file, $line, FILE_APPEND | LOCK_EX);
    }
}
