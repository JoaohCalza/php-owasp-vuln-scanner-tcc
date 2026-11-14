<?php

declare(strict_types=1);

namespace Clinica\Repository;

use Clinica\Entity\User;
use Clinica\Infra\Database\Connection;

final class UserRepository
{
    private Connection $db;

    public function __construct(Connection $db)
    {
        $this->db = $db;
    }

    public function findByLogin(string $login): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, nome, login, perfil, ativo, senha_hash, formato_senha, ultimo_acesso, tentativas
               FROM usuarios WHERE login = ?',
            [$login]
        );
    }

    public function find(int $id): ?User
    {
        $row = $this->db->fetchOne('SELECT id, nome, login, perfil, ativo, ultimo_acesso FROM usuarios WHERE id = ?', [$id]);

        return $row === null ? null : User::fromRow($row);
    }

    public function all(): array
    {
        $rows = $this->db->fetchAll('SELECT id, nome, login, perfil, ativo, ultimo_acesso FROM usuarios ORDER BY nome');

        return array_map([User::class, 'fromRow'], $rows);
    }

    public function create(string $name, string $login, string $profile, string $hash): int
    {
        return $this->db->insert('usuarios', [
            'nome' => $name,
            'login' => $login,
            'perfil' => $profile,
            'senha_hash' => $hash,
            'formato_senha' => 'bcrypt',
            'ativo' => 1,
            'tentativas' => 0,
        ]);
    }

    public function updatePasswordHash(int $id, string $hash, string $format): void
    {
        $this->db->execute(
            'UPDATE usuarios SET senha_hash = ?, formato_senha = ? WHERE id = ?',
            [$hash, $format, $id]
        );
    }

    public function registerLogin(int $id): void
    {
        $this->db->execute('UPDATE usuarios SET ultimo_acesso = NOW(), tentativas = 0 WHERE id = ?', [$id]);
    }

    public function registerFailure(int $id): int
    {
        $this->db->execute('UPDATE usuarios SET tentativas = tentativas + 1 WHERE id = ?', [$id]);

        return (int) $this->db->fetchValue('SELECT tentativas FROM usuarios WHERE id = ?', [$id]);
    }

    public function setActive(int $id, bool $active): void
    {
        $this->db->execute('UPDATE usuarios SET ativo = ? WHERE id = ?', [$active ? 1 : 0, $id]);
    }
}
