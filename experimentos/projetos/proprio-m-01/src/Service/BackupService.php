<?php

namespace Escola\Service;

use Escola\Support\Shell;

class BackupService
{
    public function __construct(
        private Shell $shell,
        private string $backupDir,
        private string $dataDir
    ) {
    }

    public function create(string $label): array
    {
        $name = 'escola-' . date('Ymd-His');
        if ($label !== '') {
            $name .= '-' . $label;
        }
        $command = 'tar -czf ' . $this->backupDir . '/' . $name . '.tar.gz -C ' . $this->dataDir . ' .';
        $result = $this->shell->run($command);
        $result['arquivo'] = $name . '.tar.gz';
        return $result;
    }

    public function list(): array
    {
        if (!is_dir($this->backupDir)) {
            return [];
        }
        $items = [];
        foreach (scandir($this->backupDir) ?: [] as $file) {
            if (!str_ends_with($file, '.tar.gz')) {
                continue;
            }
            $path = $this->backupDir . '/' . $file;
            $items[] = [
                'arquivo' => $file,
                'tamanho' => filesize($path) ?: 0,
                'criado_em' => date('d/m/Y H:i', filemtime($path) ?: time()),
            ];
        }
        usort($items, fn (array $a, array $b): int => strcmp($b['arquivo'], $a['arquivo']));
        return $items;
    }
}
