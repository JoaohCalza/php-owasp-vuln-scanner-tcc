<?php

declare(strict_types=1);

namespace Clinica\Infra;

final class Cache
{
    private string $directory;

    public function __construct(string $directory)
    {
        $this->directory = rtrim($directory, '/');
    }

    public function remember(string $key, int $ttlSeconds, callable $producer)
    {
        $file = $this->fileFor($key);

        if (is_file($file) && filemtime($file) + $ttlSeconds > time()) {
            $cached = unserialize((string) file_get_contents($file), ['allowed_classes' => false]);
            if ($cached !== false) {
                return $cached;
            }
        }

        $value = $producer();
        @file_put_contents($file, serialize($value), LOCK_EX);

        return $value;
    }

    public function forget(string $key): void
    {
        $file = $this->fileFor($key);
        if (is_file($file)) {
            unlink($file);
        }
    }

    public function flush(): int
    {
        $count = 0;
        foreach (glob($this->directory . '/*.cache') ?: [] as $file) {
            unlink($file);
            $count++;
        }

        return $count;
    }

    private function fileFor(string $key): string
    {
        return $this->directory . '/' . md5($key) . '.cache';
    }
}
