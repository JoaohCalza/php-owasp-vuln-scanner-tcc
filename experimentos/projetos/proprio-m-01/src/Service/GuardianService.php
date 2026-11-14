<?php

namespace Escola\Service;

use Escola\Repository\GuardianRepository;

class GuardianService
{
    public function __construct(private GuardianRepository $guardians)
    {
    }

    public function enablePortal(int $guardianId, string $senha): void
    {
        if (mb_strlen($senha) < 8) {
            throw new \InvalidArgumentException('A senha do portal deve ter pelo menos 8 caracteres.');
        }
        $this->guardians->storeAccessHash($guardianId, password_hash($senha, PASSWORD_DEFAULT));
    }

    public function checkPortalAccess(string $cpf, string $senha): ?array
    {
        $guardian = $this->guardians->findByCpf($cpf);
        if ($guardian === null || empty($guardian['portal_ativo'])) {
            return null;
        }
        if (!password_verify($senha, (string) $guardian['hash_portal'])) {
            return null;
        }
        if (password_needs_rehash((string) $guardian['hash_portal'], PASSWORD_DEFAULT)) {
            $this->guardians->storeAccessHash((int) $guardian['id'], password_hash($senha, PASSWORD_DEFAULT));
        }
        return $guardian;
    }
}
