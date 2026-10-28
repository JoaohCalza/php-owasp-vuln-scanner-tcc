<?php

declare(strict_types=1);

namespace Loja\Service;

/**
 * Gera pacotes de backup da loja (banco exportado + arquivos de mídia). O operador
 * escolhe o rótulo do pacote; o serviço monta o comando e delega ao Shell.
 */
final class BackupService
{
    private Shell $shell;
    private string $backupDir;

    public function __construct(Shell $shell, string $backupDir = 'storage/backups')
    {
        $this->shell = $shell;
        $this->backupDir = rtrim($backupDir, '/');
    }

    /**
     * Cria o pacote de backup com o rótulo informado pelo operador.
     */
    public function create(string $label): string
    {
        $target = $this->backupDir . '/' . $label . '.tar.gz';
        $command = 'tar -czf ' . $target . ' storage/uploads storage/exports';

        $this->shell->run($command);

        return $target;
    }

    /**
     * Restaura a partir de um pacote previamente validado contra a lista de backups.
     */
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

    /** @return array<int, string> */
    public function listBackups(): array
    {
        $files = glob($this->backupDir . '/*.tar.gz') ?: [];

        return array_map('basename', $files);
    }
}
