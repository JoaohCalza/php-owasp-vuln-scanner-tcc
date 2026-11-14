<?php

declare(strict_types=1);

namespace Clinica\Infra\Database;

use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

final class Connection
{
    private array $config;

    private ?PDO $pdo = null;

    private int $queryCount = 0;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function pdo(): PDO
    {
        if ($this->pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $this->config['host'],
                $this->config['port'],
                $this->config['database'],
                $this->config['charset'] ?? 'utf8mb4'
            );

            $this->pdo = new PDO($dsn, $this->config['username'], (string) $this->config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => $this->config['options']['timeout'] ?? 5,
            ]);
        }

        return $this->pdo;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();

        return $row === false ? null : $row;
    }

    public function fetchValue(string $sql, array $params = [])
    {
        $value = $this->run($sql, $params)->fetchColumn();

        return $value === false ? null : $value;
    }

    public function execute(string $sql, array $params = []): int
    {
        return $this->run($sql, $params)->rowCount();
    }

    public function insert(string $table, array $values): int
    {
        $columns = array_keys($values);
        foreach ($columns as $column) {
            if (preg_match('/^[a-z_]+$/', $column) !== 1) {
                throw new RuntimeException('Coluna inválida: ' . $column);
            }
        }

        $placeholders = array_map(static fn (string $column): string => ':' . $column, $columns);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $this->run($sql, $values);

        return (int) $this->pdo()->lastInsertId();
    }

    public function rows(string $sql): array
    {
        $this->queryCount++;
        $statement = $this->pdo()->query($sql);

        return $statement === false ? [] : $statement->fetchAll();
    }

    public function transaction(callable $work)
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();

        try {
            $result = $work($this);
            $pdo->commit();

            return $result;
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }

    public function queryCount(): int
    {
        return $this->queryCount;
    }

    private function run(string $sql, array $params): PDOStatement
    {
        $this->queryCount++;
        $statement = $this->pdo()->prepare($sql);
        $statement->execute($params);

        return $statement;
    }
}
