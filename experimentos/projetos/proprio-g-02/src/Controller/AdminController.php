<?php

declare(strict_types=1);

namespace Clinica\Controller;

use Clinica\Entity\User;
use Clinica\Infra\View;
use Clinica\Service\MaintenanceService;
use Clinica\Service\UserService;
use DomainException;

final class AdminController
{
    private UserService $users;

    private MaintenanceService $maintenance;

    private View $view;

    public function __construct(UserService $users, MaintenanceService $maintenance, View $view)
    {
        $this->users = $users;
        $this->maintenance = $maintenance;
        $this->view = $view;
    }

    public function users(): array
    {
        return $this->users->all();
    }

    public function profiles(): array
    {
        return array_combine(User::PROFILES, array_map('ucfirst', User::PROFILES));
    }

    public function createUser(array $input, int $adminId): array
    {
        try {
            $id = $this->users->create(
                (string) ($input['nome'] ?? ''),
                mb_strtolower(trim((string) ($input['login'] ?? ''))),
                (string) ($input['perfil'] ?? ''),
                (string) ($input['senha'] ?? ''),
                $adminId
            );
        } catch (DomainException $error) {
            return ['ok' => false, 'erro' => $error->getMessage()];
        }

        return ['ok' => true, 'id' => $id];
    }

    public function toggleUser(int $userId, bool $active, int $adminId): void
    {
        $this->users->toggle($userId, $active, $adminId);
    }

    public function connectivity(string $host): array
    {
        try {
            return ['ok' => true] + $this->maintenance->ping($host);
        } catch (DomainException $error) {
            return ['ok' => false, 'erro' => $error->getMessage()];
        }
    }

    public function route(string $host): array
    {
        try {
            return ['ok' => true, 'saida' => $this->maintenance->route($host)];
        } catch (DomainException $error) {
            return ['ok' => false, 'erro' => $error->getMessage()];
        }
    }

    public function backup(): array
    {
        try {
            return ['ok' => true, 'arquivo' => $this->maintenance->backupDatabase()];
        } catch (DomainException $error) {
            return ['ok' => false, 'erro' => $error->getMessage()];
        }
    }

    public function health(): array
    {
        return $this->maintenance->health() + ['backups_recentes' => $this->maintenance->backups()];
    }
}
