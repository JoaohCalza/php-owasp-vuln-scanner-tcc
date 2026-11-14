<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Entity\User;
use Clinica\Repository\UserRepository;
use DomainException;

final class UserService
{
    private UserRepository $users;

    private AuditService $audit;

    public function __construct(UserRepository $users, AuditService $audit)
    {
        $this->users = $users;
        $this->audit = $audit;
    }

    public function all(): array
    {
        return $this->users->all();
    }

    public function create(string $name, string $login, string $profile, string $password, int $adminId): int
    {
        if (!in_array($profile, User::PROFILES, true)) {
            throw new DomainException('Perfil inválido.');
        }

        if (preg_match('/^[a-z][a-z0-9.]{2,30}$/', $login) !== 1) {
            throw new DomainException('O login deve ter de 3 a 31 caracteres minúsculos.');
        }

        if ($this->users->findByLogin($login) !== null) {
            throw new DomainException('Login já utilizado.');
        }

        $this->assertStrong($password);

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $id = $this->users->create(trim($name), $login, $profile, $hash);
        $this->audit->log($adminId, 'criar', 'usuario', $id, ['perfil' => $profile]);

        return $id;
    }

    public function resetPassword(int $userId, string $newPassword, int $adminId): void
    {
        $this->assertStrong($newPassword);
        $this->users->updatePasswordHash($userId, password_hash($newPassword, PASSWORD_DEFAULT), 'bcrypt');
        $this->audit->log($adminId, 'redefinir_senha', 'usuario', $userId, []);
    }

    public function toggle(int $userId, bool $active, int $adminId): void
    {
        $this->users->setActive($userId, $active);
        $this->audit->log($adminId, $active ? 'ativar' : 'desativar', 'usuario', $userId, []);
    }

    private function assertStrong(string $password): void
    {
        if (mb_strlen($password) < 10
            || preg_match('/[A-Z]/', $password) !== 1
            || preg_match('/[a-z]/', $password) !== 1
            || preg_match('/\d/', $password) !== 1) {
            throw new DomainException('A senha deve ter 10 caracteres, com maiúsculas, minúsculas e números.');
        }
    }
}
