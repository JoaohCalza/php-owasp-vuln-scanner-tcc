<?php

declare(strict_types=1);

namespace Clinica\Infra;

final class Diagnostics
{
    private const PING_COUNT = 3;

    public function ping(string $host): array
    {
        $output = [];
        $code = 0;
        exec('ping -c ' . self::PING_COUNT . ' -W 2 ' . $host, $output, $code);

        return [
            'ok' => $code === 0,
            'linhas' => $output,
            'perda' => $this->packetLoss($output),
        ];
    }

    public function trace(string $host): string
    {
        $result = shell_exec('traceroute -m 12 -w 2 ' . $host);

        return is_string($result) ? $result : '';
    }

    public function diskUsage(string $mountPoint): array
    {
        $total = @disk_total_space($mountPoint) ?: 0;
        $free = @disk_free_space($mountPoint) ?: 0;

        return [
            'total' => $total,
            'livre' => $free,
            'uso' => $total > 0 ? round((1 - $free / $total) * 100, 1) : 0.0,
        ];
    }

    public function phpInfo(): array
    {
        return [
            'versao' => PHP_VERSION,
            'memoria' => ini_get('memory_limit'),
            'upload' => ini_get('upload_max_filesize'),
            'extensoes' => array_values(array_intersect(
                ['pdo_mysql', 'mysqli', 'openssl', 'curl', 'gd', 'mbstring', 'intl'],
                get_loaded_extensions()
            )),
        ];
    }

    private function packetLoss(array $lines): ?float
    {
        foreach ($lines as $line) {
            if (preg_match('/(\d+(?:\.\d+)?)% packet loss/', $line, $match) === 1) {
                return (float) $match[1];
            }
        }

        return null;
    }
}
