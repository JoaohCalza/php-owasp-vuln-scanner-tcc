<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Repository\AuditRepository;

final class AuditService
{
    private AuditRepository $repository;

    public function __construct(AuditRepository $repository)
    {
        $this->repository = $repository;
    }

    public function log(?int $userId, string $action, string $entity, ?int $entityId, array $details): void
    {
        $this->repository->record($userId, $action, $entity, $entityId, $details);
    }

    public function latest(int $limit = 100): array
    {
        return $this->repository->latest($limit);
    }
}
