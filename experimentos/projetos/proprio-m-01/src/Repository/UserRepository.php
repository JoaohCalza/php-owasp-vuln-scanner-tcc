<?php

namespace Escola\Repository;

use Escola\Support\Database;

class UserRepository
{
    public function __construct(private Database $db)
    {
    }

    public function findByLogin(string $login): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, nome, login, email, perfil, hash_acesso, sal, ativo, tentativas FROM usuarios WHERE login = ?',
            [$login]
        );
    }

    public function create(string $name, string $login, string $email, string $profile, string $digest, string $salt): int
    {
        return $this->db->insert('usuarios', [
            'nome' => $name,
            'login' => $login,
            'email' => $email,
            'perfil' => $profile,
            'hash_acesso' => $digest,
            'sal' => $salt,
            'ativo' => 1,
        ]);
    }

    public function updateDigest(int $id, string $digest, string $salt): void
    {
        $this->db->execute('UPDATE usuarios SET hash_acesso = ?, sal = ?, tentativas = 0 WHERE id = ?', [$digest, $salt, $id]);
    }

    public function registerFailure(int $id): int
    {
        $this->db->execute('UPDATE usuarios SET tentativas = tentativas + 1 WHERE id = ?', [$id]);
        $row = $this->db->fetchOne('SELECT tentativas FROM usuarios WHERE id = ?', [$id]);
        return (int) ($row['tentativas'] ?? 0);
    }

    public function registerLogin(int $id): void
    {
        $this->db->execute('UPDATE usuarios SET tentativas = 0, ultimo_acesso = NOW() WHERE id = ?', [$id]);
    }
}
