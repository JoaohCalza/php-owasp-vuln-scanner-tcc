<?php

declare(strict_types=1);

namespace Loja\Model;

/**
 * Endereço de entrega ou cobrança de um cliente.
 */
final class Address
{
    public int $id;
    public int $customerId;
    public string $label;
    public string $street;
    public string $number;
    public string $complement;
    public string $district;
    public string $city;
    public string $state;
    public string $zip;

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        $a = new self();
        $a->id = (int) ($row['id'] ?? 0);
        $a->customerId = (int) ($row['customer_id'] ?? 0);
        $a->label = (string) ($row['label'] ?? 'Endereço');
        $a->street = (string) ($row['street'] ?? '');
        $a->number = (string) ($row['number'] ?? '');
        $a->complement = (string) ($row['complement'] ?? '');
        $a->district = (string) ($row['district'] ?? '');
        $a->city = (string) ($row['city'] ?? '');
        $a->state = (string) ($row['state'] ?? '');
        $a->zip = (string) ($row['zip'] ?? '');

        return $a;
    }

    public function oneLine(): string
    {
        $parts = array_filter([
            $this->street . ($this->number !== '' ? ', ' . $this->number : ''),
            $this->complement,
            $this->district,
            $this->city . '/' . $this->state,
            $this->zip,
        ]);

        return implode(' - ', $parts);
    }

    public function isComplete(): bool
    {
        return $this->street !== '' && $this->city !== '' && $this->state !== '' && $this->zip !== '';
    }
}
