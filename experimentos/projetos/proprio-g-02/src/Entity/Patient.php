<?php

declare(strict_types=1);

namespace Clinica\Entity;

final class Patient
{
    public int $id;

    public string $name;

    public string $cpf;

    public string $birthDate;

    public string $sex;

    public ?string $email;

    public ?string $phone;

    public ?int $insuranceId;

    public ?string $insuranceCard;

    public string $createdAt;

    public static function fromRow(array $row): self
    {
        $patient = new self();
        $patient->id = (int) $row['id'];
        $patient->name = (string) $row['nome'];
        $patient->cpf = (string) $row['cpf'];
        $patient->birthDate = (string) $row['data_nascimento'];
        $patient->sex = (string) ($row['sexo'] ?? 'N');
        $patient->email = $row['email'] ?? null;
        $patient->phone = $row['telefone'] ?? null;
        $patient->insuranceId = isset($row['convenio_id']) ? (int) $row['convenio_id'] : null;
        $patient->insuranceCard = $row['carteirinha'] ?? null;
        $patient->createdAt = (string) ($row['criado_em'] ?? date('Y-m-d H:i:s'));

        return $patient;
    }

    public function age(): int
    {
        return age_from($this->birthDate);
    }

    public function isMinor(): bool
    {
        return $this->age() < 18;
    }

    public function hasInsurance(): bool
    {
        return $this->insuranceId !== null && $this->insuranceCard !== null && $this->insuranceCard !== '';
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->name,
            'cpf' => mask_cpf($this->cpf),
            'idade' => $this->age(),
            'sexo' => $this->sex,
            'email' => $this->email,
            'telefone' => $this->phone,
            'convenio_id' => $this->insuranceId,
        ];
    }
}
