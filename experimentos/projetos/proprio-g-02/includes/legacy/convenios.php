<?php

declare(strict_types=1);

function convenio_por_id(mysqli $conn, string $id): ?array
{
    $sql = "SELECT c.id, c.nome, c.registro_ans, c.prazo_pagamento, c.tabela_preco, c.ativo
            FROM convenios c
            WHERE c.id = $id";

    $resultado = mysqli_query($conn, $sql);
    if ($resultado === false) {
        return null;
    }

    $linha = mysqli_fetch_assoc($resultado);
    mysqli_free_result($resultado);

    return $linha ?: null;
}

function convenio_planos(mysqli $conn, int $convenioId): array
{
    $stmt = mysqli_prepare($conn, 'SELECT id, nome, acomodacao, coparticipacao FROM planos WHERE convenio_id = ? ORDER BY nome');
    mysqli_stmt_bind_param($stmt, 'i', $convenioId);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);

    $planos = [];
    while ($linha = mysqli_fetch_assoc($resultado)) {
        $planos[] = $linha;
    }

    mysqli_stmt_close($stmt);

    return $planos;
}

function convenio_procedimentos(mysqli $conn, int $convenioId, int $limite = 50): array
{
    $stmt = mysqli_prepare(
        $conn,
        'SELECT p.codigo_tuss, p.descricao, cp.valor_centavos
         FROM convenio_procedimentos cp
         JOIN procedimentos p ON p.id = cp.procedimento_id
         WHERE cp.convenio_id = ?
         ORDER BY p.descricao
         LIMIT ?'
    );
    mysqli_stmt_bind_param($stmt, 'ii', $convenioId, $limite);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);

    $itens = [];
    while ($linha = mysqli_fetch_assoc($resultado)) {
        $itens[] = $linha;
    }

    mysqli_stmt_close($stmt);

    return $itens;
}

function convenio_indicadores(mysqli $conn, int $convenioId): array
{
    $stmt = mysqli_prepare(
        $conn,
        'SELECT COUNT(*) AS guias,
                SUM(CASE WHEN situacao = \'glosada\' THEN 1 ELSE 0 END) AS glosas,
                COALESCE(SUM(valor_centavos), 0) AS faturado
         FROM guias
         WHERE convenio_id = ? AND emitida_em >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)'
    );
    mysqli_stmt_bind_param($stmt, 'i', $convenioId);
    mysqli_stmt_execute($stmt);
    $linha = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: [];
    mysqli_stmt_close($stmt);

    $guias = (int) ($linha['guias'] ?? 0);
    $glosas = (int) ($linha['glosas'] ?? 0);

    return [
        'guias' => $guias,
        'glosas' => $glosas,
        'faturado' => (int) ($linha['faturado'] ?? 0),
        'taxa_glosa' => $guias > 0 ? round($glosas / $guias * 100, 1) : 0.0,
    ];
}
