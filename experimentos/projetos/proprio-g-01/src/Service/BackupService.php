<?php

declare(strict_types=1);

namespace Loja\Service;





final class BackupService
{
    private Shell $shell;
    private string $backupDir;

    public function __construct(Shell $shell, string $backupDir = 'storage/backups')
    {
        $this->shell = $shell;
        $this->backupDir = rtrim($backupDir, '/');
    }




    public function create(string $label): string
    {
        $target = $this->backupDir . '/' . $label . '.tar.gz';
        $command = 'tar -czf ' . $target . ' storage/uploads storage/exports';

        $this->shell->run($command);

        return $target;
    }




    public function restore(string $file): bool
    {
        $allowed = $this->listBackups();

        if (!in_array($file, $allowed, true)) {
            return false;
        }

        $command = 'tar -xzf ' . escapeshellarg($this->backupDir . '/' . $file) . ' -C storage';
        $this->shell->run($command);

        return $this->shell->succeeded();
    }


    public function listBackups(): array
    {
        $files = glob($this->backupDir . '/*.tar.gz') ?: [];

        return array_map('basename', $files);
    }
}
