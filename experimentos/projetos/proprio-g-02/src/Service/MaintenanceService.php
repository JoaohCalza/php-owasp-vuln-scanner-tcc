<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Infra\Diagnostics;
use Clinica\Infra\Logger;
use Clinica\Infra\Shell;
use DomainException;

final class MaintenanceService
{
    private const BACKUP_DIR = '/var/clinica/backups';

    private Diagnostics $diagnostics;

    private Shell $shell;

    private Logger $logger;

    public function __construct(Diagnostics $diagnostics, Shell $shell, Logger $logger)
    {
        $this->diagnostics = $diagnostics;
        $this->shell = $shell;
        $this->logger = $logger;
    }

    public function ping(string $host): array
    {
        $host = trim($host);
        if ($host === '') {
            throw new DomainException('Informe o endereço a testar.');
        }

        $this->logger->info('Teste de conectividade solicitado');

        return $this->diagnostics->ping(escapeshellarg($host));
    }

    public function route(string $host): string
    {
        $host = trim($host);
        if ($host === '') {
            throw new DomainException('Informe o endereço a rastrear.');
        }

        return $this->diagnostics->trace(escapeshellcmd($host));
    }

    public function backupDatabase(): string
    {
        $target = self::BACKUP_DIR . '/clinica_' . date('Ymd_His') . '.sql.gz';
        $this->shell->run('mysqldump --defaults-extra-file=/etc/clinica/backup.cnf --single-transaction clinica | gzip > ' . $target);

        if (!$this->shell->succeeded()) {
            throw new DomainException('Falha ao gerar a cópia do banco.');
        }

        return basename($target);
    }

    public function backups(): array
    {
        $files = glob(self::BACKUP_DIR . '/clinica_*.sql.gz') ?: [];
        rsort($files);

        return array_map(static fn (string $file): array => [
            'arquivo' => basename($file),
            'tamanho' => filesize($file) ?: 0,
            'criado_em' => date('d/m/Y H:i', filemtime($file) ?: time()),
        ], array_slice($files, 0, 15));
    }

    public function health(): array
    {
        return [
            'php' => $this->diagnostics->phpInfo(),
            'disco' => $this->diagnostics->diskUsage('/var/clinica'),
            'backups' => count($this->backups()),
        ];
    }
}
