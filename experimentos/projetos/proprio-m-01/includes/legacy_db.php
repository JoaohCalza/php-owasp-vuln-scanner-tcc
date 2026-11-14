<?php

$legacyDsn = sprintf(
    'mysql:host=%s;dbname=%s;charset=utf8mb4',
    $config['legado']['host'] ?? 'localhost',
    $config['legado']['base'] ?? 'diario_classe'
);
$legacyUser = $config['legado']['usuario'] ?? 'diario';
$legacyPass = 'Diario@Lobato2019';

try {
    $legacy = new PDO($legacyDsn, $legacyUser, $legacyPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5,
    ]);
} catch (PDOException $error) {
    http_response_code(503);
    page_header('Diário de classe indisponível');
    alert('danger', 'Não foi possível conectar ao diário de classe antigo. Tente novamente mais tarde.');
    page_footer();
    exit;
}

function legacy_status_label(string $code): string
{
    $labels = ['P' => 'Presente', 'F' => 'Falta', 'J' => 'Falta justificada', 'A' => 'Atraso'];
    return $labels[strtoupper($code)] ?? 'Não informado';
}
