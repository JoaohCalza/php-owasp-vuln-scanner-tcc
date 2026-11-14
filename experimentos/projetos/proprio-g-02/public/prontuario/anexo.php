<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/legacy/arquivos.php';

require_role('admin', 'medico');

$pacienteId = (int) ($_GET['paciente'] ?? 0);
$nome = (string) ($_GET['nome'] ?? '');

if ($pacienteId <= 0) {
    http_response_code(400);
    exit('Paciente não informado.');
}

if ($nome === '') {
    $anexos = anexo_listar($pacienteId);
    $pageTitle = 'Anexos do prontuário';
    require __DIR__ . '/../../includes/layout/header.php';
    echo '<h1 class="h3 mb-3">Anexos</h1><ul class="list-group">';
    foreach ($anexos as $anexo) {
        echo '<li class="list-group-item d-flex justify-content-between">'
            . '<a href="' . e(url('/prontuario/anexo.php', ['paciente' => $pacienteId, 'nome' => $anexo['nome']])) . '">' . e($anexo['nome']) . '</a>'
            . '<span class="small text-muted">' . e(anexo_tamanho_legivel((int) $anexo['tamanho'])) . '</span></li>';
    }
    echo '</ul>';
    require __DIR__ . '/../../includes/layout/footer.php';
    exit;
}

$conteudo = anexo_ler($pacienteId, $nome);
if ($conteudo === null) {
    http_response_code(404);
    exit('Anexo não encontrado.');
}

header('Content-Type: ' . anexo_tipo($nome));
header('Content-Disposition: inline; filename="anexo"');
header('Content-Length: ' . strlen($conteudo));
print $conteudo;
