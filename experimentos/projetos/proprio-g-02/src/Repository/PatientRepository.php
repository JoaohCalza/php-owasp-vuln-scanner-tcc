<?php

declare(strict_types=1);

namespace Clinica\Repository;

use Clinica\Entity\Patient;
use Clinica\Infra\Database\Connection;

final class PatientRepository
{
    private const COLUMNS = 'p.id, p.nome, p.cpf, p.data_nascimento, p.sexo, p.email, p.telefone, p.convenio_id, p.carteirinha, p.criado_em';

    private Connection $db;

    public function __construct(Connection $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?Patient
    {
        $row = $this->db->fetchOne('SELECT ' . self::COLUMNS . ' FROM pacientes p WHERE p.id = :id AND p.excluido_em IS NULL', [
            'id' => $id,
        ]);

        return $row === null ? null : Patient::fromRow($row);
    }

    public function findByCpf(string $cpf): ?Patient
    {
        $row = $this->db->fetchOne('SELECT ' . self::COLUMNS . ' FROM pacientes p WHERE p.cpf = ? AND p.excluido_em IS NULL', [$cpf]);

        return $row === null ? null : Patient::fromRow($row);
    }

    public function searchByName(string $term, int $limit): array
    {
        $sql = 'SELECT ' . self::COLUMNS . ', c.nome AS convenio_nome
                FROM pacientes p
                LEFT JOIN convenios c ON c.id = p.convenio_id
                WHERE p.excluido_em IS NULL
                  AND (p.nome LIKE \'%' . $term . '%\' OR p.cpf LIKE \'' . $term . '%\')
                ORDER BY p.nome
                LIMIT ' . $limit;

        return array_map([Patient::class, 'fromRow'], $this->db->rows($sql));
    }

    public function listPage(string $column, string $direction, int $limit, int $offset): array
    {
        $sql = 'SELECT ' . self::COLUMNS . ' FROM pacientes p WHERE p.excluido_em IS NULL'
            . ' ORDER BY p.' . $column . ' ' . $direction
            . ' LIMIT ' . $limit . ' OFFSET ' . $offset;

        $statement = $this->db->pdo()->query($sql);

        return $statement === false ? [] : $statement->fetchAll();
    }

    public function countActive(): int
    {
        return (int) $this->db->fetchValue('SELECT COUNT(*) FROM pacientes WHERE excluido_em IS NULL');
    }

    public function recent(int $limit): array
    {
        $rows = $this->db->fetchAll(
            'SELECT ' . self::COLUMNS . ' FROM pacientes p WHERE p.excluido_em IS NULL ORDER BY p.criado_em DESC LIMIT ' . (int) $limit
        );

        return array_map([Patient::class, 'fromRow'], $rows);
    }

    public function create(array $data): int
    {
        return $this->db->insert('pacientes', [
            'nome' => $data['nome'],
            'cpf' => $data['cpf'],
            'data_nascimento' => $data['data_nascimento'],
            'sexo' => $data['sexo'],
            'email' => $data['email'] ?: null,
            'telefone' => $data['telefone'] ?: null,
            'convenio_id' => $data['convenio_id'] ?: null,
            'carteirinha' => $data['carteirinha'] ?: null,
            'criado_em' => date('Y-m-d H:i:s'),
        ]);
    }

    public function update(int $id, array $data): void
    {
        $this->db->execute(
            'UPDATE pacientes
                SET nome = :nome, data_nascimento = :nascimento, sexo = :sexo, email = :email,
                    telefone = :telefone, convenio_id = :convenio, carteirinha = :carteirinha
              WHERE id = :id',
            [
                'nome' => $data['nome'],
                'nascimento' => $data['data_nascimento'],
                'sexo' => $data['sexo'],
                'email' => $data['email'] ?: null,
                'telefone' => $data['telefone'] ?: null,
                'convenio' => $data['convenio_id'] ?: null,
                'carteirinha' => $data['carteirinha'] ?: null,
                'id' => $id,
            ]
        );
    }

    public function softDelete(int $id): void
    {
        $this->db->execute('UPDATE pacientes SET excluido_em = NOW() WHERE id = ?', [$id]);
    }

    public function birthdaysOf(string $monthDay): array
    {
        return $this->db->fetchAll(
            'SELECT id, nome, telefone FROM pacientes WHERE DATE_FORMAT(data_nascimento, \'%m-%d\') = ? AND excluido_em IS NULL',
            [$monthDay]
        );
    }
}
