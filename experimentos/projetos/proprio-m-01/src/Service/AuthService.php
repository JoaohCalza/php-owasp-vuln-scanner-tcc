<?php

namespace Escola\Service;

use Escola\Repository\UserRepository;

class AuthService
{
    private const MAX_ATTEMPTS = 5;
    public const PROFILES = ['secretaria', 'coordenacao', 'professor'];

    public function __construct(private UserRepository $users)
    {
    }

    public function attempt(string $login, string $senha): ?array
    {
        $user = $this->users->findByLogin(strtolower(trim($login)));
        if ($user === null || !(bool) $user['ativo']) {
            return null;
        }
        if ((int) $user['tentativas'] >= self::MAX_ATTEMPTS) {
            return null;
        }

        $expected = $this->digest($senha, (string) $user['sal']);
        if (!hash_equals((string) $user['hash_acesso'], $expected)) {
            $this->users->registerFailure((int) $user['id']);
            return null;
        }

        $this->users->registerLogin((int) $user['id']);
        return [
            'id' => (int) $user['id'],
            'nome' => $user['nome'],
            'login' => $user['login'],
            'perfil' => $user['perfil'],
        ];
    }

    public function register(string $name, string $login, string $email, string $profile, string $senha): int
    {
        if (!in_array($profile, self::PROFILES, true)) {
            throw new \InvalidArgumentException('Perfil inválido.');
        }
        if (mb_strlen($senha) < 8) {
            throw new \InvalidArgumentException('A senha deve ter pelo menos 8 caracteres.');
        }
        $salt = bin2hex(random_bytes(8));
        return $this->users->create($name, strtolower($login), $email, $profile, $this->digest($senha, $salt), $salt);
    }

    public function changeCredential(int $userId, string $senha): void
    {
        $salt = bin2hex(random_bytes(8));
        $this->users->updateDigest($userId, $this->digest($senha, $salt), $salt);
    }

    private function digest(string $senha, string $salt): string
    {
        return hash('sha256', $salt . $senha);
    }
}
