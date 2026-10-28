<?php

declare(strict_types=1);

namespace Loja\Repository;

use Loja\Database\Connection;
use Loja\Model\Address;
use PDO;

/**
 * Acesso aos endereços dos clientes. Todas as consultas são parametrizadas.
 */
final class AddressRepository
{
    private PDO $pdo;

    public function __construct(Connection $connection)
    {
        $this->pdo = $connection->pdo();
    }

    /** @return array<int, Address> */
    public function findByCustomer(int $customerId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM addresses WHERE customer_id = :c ORDER BY id DESC');
        $stmt->execute(['c' => $customerId]);

        return array_map([Address::class, 'fromRow'], $stmt->fetchAll());
    }

    public function findById(int $id): ?Address
    {
        $stmt = $this->pdo->prepare('SELECT * FROM addresses WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? Address::fromRow($row) : null;
    }

    /** @param array<string, mixed> $data */
    public function insert(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO addresses (customer_id, label, street, number, complement, district, city, state, zip)
             VALUES (:customer_id, :label, :street, :number, :complement, :district, :city, :state, :zip)'
        );
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $stmt = $this->pdo->prepare(
            'UPDATE addresses SET label = :label, street = :street, number = :number, complement = :complement,
             district = :district, city = :city, state = :state, zip = :zip WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public function delete(int $id, int $customerId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM addresses WHERE id = :id AND customer_id = :c');
        $stmt->execute(['id' => $id, 'c' => $customerId]);
    }
}
