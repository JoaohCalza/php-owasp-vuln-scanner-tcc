<?php

declare(strict_types=1);

namespace Clinica\Entity;

final class Invoice
{
    public int $id;

    public string $number;

    public int $insuranceId;

    public string $insuranceName;

    public int $patientId;

    public string $competence;

    public int $amountCents;

    public int $glossCents;

    public string $status;

    public string $issuedAt;

    public static function fromRow(array $row): self
    {
        $invoice = new self();
        $invoice->id = (int) $row['id'];
        $invoice->number = (string) $row['numero'];
        $invoice->insuranceId = (int) $row['convenio_id'];
        $invoice->insuranceName = (string) ($row['convenio_nome'] ?? '');
        $invoice->patientId = (int) $row['paciente_id'];
        $invoice->competence = (string) $row['competencia'];
        $invoice->amountCents = (int) $row['valor_centavos'];
        $invoice->glossCents = (int) ($row['glosa_centavos'] ?? 0);
        $invoice->status = (string) $row['situacao'];
        $invoice->issuedAt = (string) $row['emitida_em'];

        return $invoice;
    }

    public function netCents(): int
    {
        return $this->amountCents - $this->glossCents;
    }

    public function glossRate(): float
    {
        if ($this->amountCents === 0) {
            return 0.0;
        }

        return round($this->glossCents / $this->amountCents * 100, 2);
    }

    public function fileName(): string
    {
        return 'guia_' . preg_replace('/\D/', '', $this->number) . '.pdf';
    }
}
