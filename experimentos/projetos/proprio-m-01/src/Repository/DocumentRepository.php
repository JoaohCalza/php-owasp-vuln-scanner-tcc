<?php

namespace Escola\Repository;

use Escola\Support\Database;

class DocumentRepository
{
    public function __construct(private Database $db)
    {
    }

    public function byStudent(int $studentId): array
    {
        return $this->db->fetchAll(
            'SELECT id, tipo, arquivo, nome_exibicao, tamanho, criado_em FROM documentos WHERE aluno_id = ? ORDER BY criado_em DESC',
            [$studentId]
        );
    }

    public function logDownload(int $studentId, string $file, int $userId): void
    {
        $this->db->execute(
            'INSERT INTO documentos_acessos (aluno_id, arquivo, usuario_id, acessado_em) VALUES (?, ?, ?, NOW())',
            [$studentId, $file, $userId]
        );
    }
}
