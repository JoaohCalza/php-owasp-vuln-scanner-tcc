<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Entity\Patient;
use Clinica\Support\Csv;

final class PatientExporter
{
    public function export(array $patients, string $format): string
    {
        $formatter = match ($format) {
            'contato' => [self::class, 'contactRow'],
            'convenio' => [self::class, 'insuranceRow'],
            default => [self::class, 'basicRow'],
        };

        $rows = array_map($formatter, $patients);

        if ($rows === []) {
            return Csv::build(['info' => 'Sem pacientes'], []);
        }

        $header = array_combine(array_keys($rows[0]), array_keys($rows[0]));

        return Csv::build($header, $rows);
    }

    public static function basicRow(Patient $patient): array
    {
        return [
            'codigo' => $patient->id,
            'nome' => $patient->name,
            'nascimento' => date_br($patient->birthDate),
            'sexo' => $patient->sex,
        ];
    }

    public static function contactRow(Patient $patient): array
    {
        return [
            'codigo' => $patient->id,
            'nome' => $patient->name,
            'email' => (string) $patient->email,
            'telefone' => (string) $patient->phone,
        ];
    }

    public static function insuranceRow(Patient $patient): array
    {
        return [
            'codigo' => $patient->id,
            'nome' => $patient->name,
            'convenio' => (string) $patient->insuranceId,
            'carteirinha' => (string) $patient->insuranceCard,
        ];
    }
}
