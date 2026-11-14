<?php

declare(strict_types=1);

namespace Clinica\Repository;

use Clinica\Infra\Database\Connection;

final class InsuranceRepository
{
    private Connection $db;

    public function __construct(Connection $db)
    {
        $this->db = $db;
    }

    public function all(): array
    {
        return $this->db->rows('SELECT id, nome, registro_ans, prazo_pagamento, ativo FROM convenios ORDER BY nome');
    }

    public function active(): array
    {
        return $this->db->fetchAll('SELECT id, nome FROM convenios WHERE ativo = 1 ORDER BY nome');
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM convenios WHERE id = ?', [$id]);
    }

    public function searchByName(string $name): array
    {
        return $this->db->fetchAll(
            'SELECT id, nome, registro_ans, prazo_pagamento, ativo FROM convenios WHERE nome LIKE ? ORDER BY nome',
            ['%' . $name . '%']
        );
    }

    public function priceFor(int $insuranceId, string $tussCode): ?int
    {
        $value = $this->db->fetchValue(
            'SELECT cp.valor_centavos
               FROM convenio_procedimentos cp
               JOIN procedimentos p ON p.id = cp.procedimento_id
              WHERE cp.convenio_id = ? AND p.codigo_tuss = ?',
            [$insuranceId, $tussCode]
        );

        return $value === null ? null : (int) $value;
    }

    public function billingRules(int $insuranceId): array
    {
        return $this->db->fetchAll(
            'SELECT id, descricao, formula, prioridade FROM regras_faturamento WHERE convenio_id = ? AND ativa = 1 ORDER BY prioridade',
            [$insuranceId]
        );
    }

    public function saveRule(int $insuranceId, string $description, string $formula): int
    {
        return $this->db->insert('regras_faturamento', [
            'convenio_id' => $insuranceId,
            'descricao' => $description,
            'formula' => $formula,
            'prioridade' => 10,
            'ativa' => 1,
        ]);
    }
}
