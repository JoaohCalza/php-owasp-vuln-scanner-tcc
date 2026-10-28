<?php

declare(strict_types=1);

namespace Loja\Model;

/**
 * Cliente da loja. O hash de senha nunca é exposto pelo toArray().
 */
final class Customer
{
    public int $id;
    public string $name;
    public string $email;
    public string $document;
    public string $passwordHash;
    public ?string $phone;
    public string $createdAt;

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id = (int) ($row['id'] ?? 0);
        $c->name = (string) ($row['name'] ?? '');
        $c->email = (string) ($row['email'] ?? '');
        $c->document = (string) ($row['document'] ?? '');
        $c->passwordHash = (string) ($row['password_hash'] ?? '');
        $c->phone = isset($row['phone']) ? (string) $row['phone'] : null;
        $c->createdAt = (string) ($row['created_at'] ?? '');

        return $c;
    }

    public function firstName(): string
    {
        $parts = explode(' ', trim($this->name));

        return $parts[0] ?? $this->name;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'created_at' => $this->createdAt,
        ];
    }
}
