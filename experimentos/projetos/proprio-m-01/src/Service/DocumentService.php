<?php

namespace Escola\Service;

use Escola\Repository\DocumentRepository;
use Escola\Support\DocumentStorage;
use RuntimeException;

class DocumentService
{
    public const TYPES = [
        'rg' => 'RG / Certidão de nascimento',
        'historico' => 'Histórico escolar',
        'vacinacao' => 'Carteira de vacinação',
        'residencia' => 'Comprovante de residência',
        'laudo' => 'Laudo médico',
    ];

    public function __construct(
        private DocumentRepository $documents,
        private DocumentStorage $storage
    ) {
    }

    public function listFor(int $studentId): array
    {
        $rows = $this->documents->byStudent($studentId);
        foreach ($rows as &$row) {
            $row['tipo_rotulo'] = self::TYPES[$row['tipo']] ?? $row['tipo'];
        }
        unset($row);
        return $rows;
    }

    public function download(int $studentId, string $file, int $userId): void
    {
        $this->documents->logDownload($studentId, $file, $userId);
        $this->storage->send($studentId, $file);
    }

    public function preview(int $studentId, string $file): string
    {
        return $this->storage->preview($studentId, $file);
    }
}
