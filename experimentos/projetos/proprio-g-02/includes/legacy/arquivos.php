<?php

declare(strict_types=1);

const ANEXOS_DIR = '/var/clinica/storage/anexos/';

function anexo_listar(int $pacienteId): array
{
    $pasta = ANEXOS_DIR . $pacienteId;
    if (!is_dir($pasta)) {
        return [];
    }

    $itens = [];
    foreach (scandir($pasta) ?: [] as $nome) {
        if ($nome === '.' || $nome === '..') {
            continue;
        }
        $caminho = $pasta . '/' . $nome;
        $itens[] = [
            'nome' => $nome,
            'tamanho' => filesize($caminho) ?: 0,
            'alterado' => date('Y-m-d H:i', filemtime($caminho) ?: time()),
        ];
    }

    usort($itens, static fn (array $a, array $b): int => strcmp($b['alterado'], $a['alterado']));

    return $itens;
}

function anexo_ler(int $pacienteId, string $nome): ?string
{
    $conteudo = file_get_contents(ANEXOS_DIR . $pacienteId . '/' . $nome);

    return $conteudo === false ? null : $conteudo;
}

function anexo_tipo(string $nome): string
{
    $extensao = strtolower(pathinfo($nome, PATHINFO_EXTENSION));

    $tipos = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'txt' => 'text/plain',
    ];

    return $tipos[$extensao] ?? 'application/octet-stream';
}

function anexo_tamanho_legivel(int $bytes): string
{
    $unidades = ['B', 'KB', 'MB', 'GB'];
    $indice = 0;
    $valor = (float) $bytes;

    while ($valor >= 1024 && $indice < count($unidades) - 1) {
        $valor /= 1024;
        $indice++;
    }

    return number_format($valor, $indice === 0 ? 0 : 1, ',', '.') . ' ' . $unidades[$indice];
}
