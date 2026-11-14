<?php

declare(strict_types=1);

namespace Clinica\Entity;

final class User
{
    public const PROFILES = ['admin', 'medico', 'recepcao', 'faturamento'];

    public int $id;

    public string $name;

    public string $login;

    public string $profile;

    public bool $active;

    public ?string $lastLogin;

    public static function fromRow(array $row): self
    {
        $user = new self();
        $user->id = (int) $row['id'];
        $user->name = (string) $row['nome'];
        $user->login = (string) $row['login'];
        $user->profile = (string) $row['perfil'];
        $user->active = (bool) $row['ativo'];
        $user->lastLogin = $row['ultimo_acesso'] ?? null;

        return $user;
    }

    public function toSession(): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->name,
            'login' => $this->login,
            'perfil' => $this->profile,
        ];
    }
}
