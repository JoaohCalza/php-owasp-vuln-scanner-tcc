<?php

declare(strict_types=1);

namespace Clinica\Repository;

use Clinica\Entity\Invoice;
use Clinica\Infra\Database\Connection;

final class InvoiceRepository
{
    private const SELECT = 'SELECT g.id, g.numero, g.convenio_id, c.nome AS convenio_nome, g.paciente_id, g.competencia,
                g.valor_centavos, g.glosa_centavos, g.situacao, g.emitida_em
            FROM guias g
            JOIN convenios c ON c.id = g.convenio_id';

    private Connection $db;

    public function __construct(Connection $db)
    {
        $this->db = $db;
    }

    public function find(int $id): ?Invoice
    {
        $row = $this->db->fetchOne(self::SELECT . ' WHERE g.id = ?', [$id]);

        return $row === null ? null : Invoice::fromRow($row);
    }

    public function byCompetence(string $competence, ?int $insuranceId): array
    {
        $sql = self::SELECT . " WHERE g.competencia = '" . $competence . "'";

        if ($insuranceId !== null) {
            $sql .= ' AND g.convenio_id = ' . $insuranceId;
        }

        $statement = $this->db->pdo()->query($sql . ' ORDER BY c.nome, g.numero');

        return array_map([Invoice::class, 'fromRow'], $statement->fetchAll());
    }

    public function totalsByInsurance(string $competence): array
    {
        return $this->db->fetchAll(
            'SELECT c.nome AS convenio, COUNT(g.id) AS guias, SUM(g.valor_centavos) AS bruto,
                    SUM(g.glosa_centavos) AS glosa
               FROM guias g JOIN convenios c ON c.id = g.convenio_id
              WHERE g.competencia = ?
              GROUP BY c.nome
              ORDER BY bruto DESC',
            [$competence]
        );
    }

    public function create(array $data): int
    {
        return $this->db->insert('guias', [
            'numero' => $data['numero'],
            'convenio_id' => $data['convenio_id'],
            'paciente_id' => $data['paciente_id'],
            'agendamento_id' => $data['agendamento_id'],
            'competencia' => $data['competencia'],
            'valor_centavos' => $data['valor_centavos'],
            'glosa_centavos' => 0,
            'situacao' => 'aberta',
            'emitida_em' => date('Y-m-d H:i:s'),
        ]);
    }

    public function registerGloss(int $id, int $glossCents, string $reason): void
    {
        $this->db->execute(
            'UPDATE guias SET glosa_centavos = ?, motivo_glosa = ?, situacao = \'glosada\' WHERE id = ?',
            [$glossCents, $reason, $id]
        );
    }

    public function markPaid(int $id): void
    {
        $this->db->execute('UPDATE guias SET situacao = \'paga\', paga_em = NOW() WHERE id = ?', [$id]);
    }

    public function nextNumber(): string
    {
        $last = (int) $this->db->fetchValue('SELECT COALESCE(MAX(id), 0) FROM guias');

        return date('Y') . str_pad((string) ($last + 1), 7, '0', STR_PAD_LEFT);
    }
}
