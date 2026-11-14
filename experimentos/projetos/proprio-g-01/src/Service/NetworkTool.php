<?php

declare(strict_types=1);

namespace Loja\Service;





final class NetworkTool
{
    public function ping(string $host): string
    {
        $argument = escapeshellcmd($host);

        return (string) shell_exec('ping -c 2 ' . $argument);
    }

    public function lookup(string $host): string
    {
        return (string) shell_exec('nslookup ' . escapeshellarg($host));
    }

    public function reachable(string $host, int $port): bool
    {
        $connection = @fsockopen($host, $port, $errno, $errstr, 2.0);

        if ($connection === false) {
            return false;
        }

        fclose($connection);

        return true;
    }
}
