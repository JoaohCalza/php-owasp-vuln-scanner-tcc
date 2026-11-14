<?php

declare(strict_types=1);

namespace Clinica\Repository;

use Clinica\Infra\Database\Connection;

final class AuditRepository
{
    private Connection $db;

    public function __construct(Connection $db)
    {
        $this->db = $db;
    }

    public function record(?int $userId, string $action, string $entity, ?int $entityId, array $details): void
    {
        $this->db->insert('auditoria', [
            'usuario_id' => $userId,
            'acao' => $action,
            'entidade' => $entity,
            'entidade_id' => $entityId,
            'detalhes' => json_encode($details, JSON_UNESCAPED_UNICODE),
            'registrado_em' => date('Y-m-d H:i:s'),
        ]);
    }

    public function latest(int $limit): array
    {
        return $this->db->fetchAll(
            'SELECT a.id, u.login, a.acao, a.entidade, a.entidade_id, a.registrado_em
               FROM auditoria a LEFT JOIN usuarios u ON u.id = a.usuario_id
              ORDER BY a.registrado_em DESC LIMIT ' . (int) $limit
        );
    }

    public function forEntity(string $entity, int $entityId): array
    {
        return $this->db->fetchAll(
            'SELECT a.acao, u.nome AS usuario, a.detalhes, a.registrado_em
               FROM auditoria a LEFT JOIN usuarios u ON u.id = a.usuario_id
              WHERE a.entidade = ? AND a.entidade_id = ?
              ORDER BY a.registrado_em DESC',
            [$entity, $entityId]
        );
    }
}
