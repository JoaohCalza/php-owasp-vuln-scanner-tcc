<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Repository\RecordRepository;
use DomainException;

final class RecordService
{
    public const ENTRY_TYPES = ['anamnese', 'evolucao', 'exame_fisico', 'conduta', 'atestado'];

    private RecordRepository $records;

    private AuditService $audit;

    public function __construct(RecordRepository $records, AuditService $audit)
    {
        $this->records = $records;
        $this->audit = $audit;
    }

    public function overview(int $patientId, int $viewerId): array
    {
        $this->audit->log($viewerId, 'visualizar', 'prontuario', $patientId, []);

        $vitals = $this->records->vitalSignsOf($patientId);

        return [
            'entradas' => $this->records->entriesOf($patientId),
            'alergias' => $this->records->allergiesOf($patientId),
            'receitas' => $this->records->prescriptionsOf($patientId),
            'sinais' => $vitals,
            'imc' => $this->bodyMassIndex($vitals[0] ?? null),
        ];
    }

    public function addEntry(int $patientId, int $doctorId, string $type, string $text, ?string $cid10): int
    {
        if (!in_array($type, self::ENTRY_TYPES, true)) {
            throw new DomainException('Tipo de registro inválido.');
        }

        if (mb_strlen(trim($text)) < 5) {
            throw new DomainException('Descreva o atendimento com mais detalhes.');
        }

        if ($cid10 !== null && $cid10 !== '' && preg_match('/^[A-Z]\d{2}(\.\d)?$/', $cid10) !== 1) {
            throw new DomainException('Código CID-10 em formato inválido.');
        }

        $id = $this->records->addEntry($patientId, $doctorId, $type, trim($text), $cid10 ?: null);
        $this->audit->log($doctorId, 'registrar', 'prontuario', $patientId, ['entrada' => $id, 'tipo' => $type]);

        return $id;
    }

    public function addVitalSigns(int $patientId, array $values, int $userId): int
    {
        if (preg_match('/^\d{2,3}x\d{2,3}$/', (string) ($values['pressao'] ?? '')) !== 1) {
            throw new DomainException('Informe a pressão no formato 120x80.');
        }

        $id = $this->records->addVitalSigns($patientId, $values);
        $this->audit->log($userId, 'registrar', 'sinais_vitais', $patientId, ['registro' => $id]);

        return $id;
    }

    public function tabs(): array
    {
        return [
            'resumo' => 'Resumo',
            'evolucao' => 'Evolução',
            'receitas' => 'Receitas',
            'sinais' => 'Sinais vitais',
            'anexos' => 'Anexos',
        ];
    }

    private function bodyMassIndex(?array $vitals): ?float
    {
        if ($vitals === null || (float) $vitals['peso_kg'] <= 0 || (int) $vitals['altura_cm'] <= 0) {
            return null;
        }

        $height = (int) $vitals['altura_cm'] / 100;

        return round((float) $vitals['peso_kg'] / ($height * $height), 1);
    }
}
