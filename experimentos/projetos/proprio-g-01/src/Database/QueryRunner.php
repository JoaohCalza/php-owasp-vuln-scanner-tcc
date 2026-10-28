<?php

declare(strict_types=1);

namespace Loja\Database;

use PDO;
use PDOStatement;

/**
 * Camada fina de acesso a dados sobre o PDO. Oferece tanto consultas parametrizadas
 * (select/selectOne) quanto execução direta de SQL já montado (raw), usada por
 * relatórios e filtros dinâmicos do catálogo.
 */
final class QueryRunner
{
    private PDO $pdo;

    public function __construct(Connection $connection)
    {
        $this->pdo = $connection->pdo();
    }

    /**
     * Executa uma string SQL já montada e devolve o statement.
     */
    public function raw(string $sql): PDOStatement
    {
        return $this->pdo->query($sql);
    }

    /**
     * @param array<string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public function select(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>|null
     */
    public function selectOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    public function scalar(string $sql, array $params = []): mixed
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn();
    }
}
