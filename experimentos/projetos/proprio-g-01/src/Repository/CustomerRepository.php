<?php

declare(strict_types=1);

namespace Loja\Repository;

use Loja\Database\Connection;
use Loja\Model\Customer;
use PDO;

/**
 * Acesso aos clientes. Todas as consultas são parametrizadas.
 */
final class CustomerRepository
{
    private PDO $pdo;

    public function __construct(Connection $connection)
    {
        $this->pdo = $connection->pdo();
    }

    public function findByEmail(string $email): ?Customer
    {
        $stmt = $this->pdo->prepare('SELECT * FROM customers WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        return $row ? Customer::fromRow($row) : null;
    }

    public function findById(int $id): ?Customer
    {
        $stmt = $this->pdo->prepare('SELECT * FROM customers WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? Customer::fromRow($row) : null;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM customers WHERE email = :email');
        $stmt->execute(['email' => $email]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /** @param array<string, mixed> $data */
    public function insert(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO customers (name, email, document, password_hash, phone, created_at)
             VALUES (:name, :email, :document, :password_hash, :phone, NOW())'
        );
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    public function updatePassword(int $customerId, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare('UPDATE customers SET password_hash = :h WHERE id = :id');
        $stmt->execute(['h' => $passwordHash, 'id' => $customerId]);
    }
}
