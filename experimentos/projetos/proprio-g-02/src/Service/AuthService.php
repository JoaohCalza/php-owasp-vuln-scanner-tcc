<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Repository\UserRepository;

final class AuthService
{
    private const MAX_ATTEMPTS = 5;

    private UserRepository $users;

    private AuditService $audit;

    private ?string $lastError = null;

    public function __construct(UserRepository $users, AuditService $audit)
    {
        $this->users = $users;
        $this->audit = $audit;
    }

    public function attempt(string $login, string $password): ?array
    {
        $this->lastError = null;
        $row = $this->users->findByLogin(mb_strtolower(trim($login)));

        if ($row === null || !(bool) $row['ativo']) {
            $this->lastError = 'Usuário ou senha inválidos.';

            return null;
        }

        if ((int) $row['tentativas'] >= self::MAX_ATTEMPTS) {
            $this->lastError = 'Conta bloqueada por excesso de tentativas. Procure o administrador.';

            return null;
        }

        if (!$this->matches($row, $password)) {
            $this->users->registerFailure((int) $row['id']);
            $this->audit->log((int) $row['id'], 'login_falhou', 'usuario', (int) $row['id'], []);
            $this->lastError = 'Usuário ou senha inválidos.';

            return null;
        }

        if ($row['formato_senha'] !== 'bcrypt' || password_needs_rehash($row['senha_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePasswordHash((int) $row['id'], password_hash($password, PASSWORD_DEFAULT), 'bcrypt');
        }

        $this->users->registerLogin((int) $row['id']);
        $this->audit->log((int) $row['id'], 'login', 'usuario', (int) $row['id'], []);

        return [
            'id' => (int) $row['id'],
            'nome' => $row['nome'],
            'login' => $row['login'],
            'perfil' => $row['perfil'],
        ];
    }

    public function lastError(): ?string
    {
        return $this->lastError;
    }

    private function matches(array $row, string $password): bool
    {
        if ($row['formato_senha'] === 'legado') {
            return hash_equals((string) $row['senha_hash'], md5($password));
        }

        return password_verify($password, (string) $row['senha_hash']);
    }
}
