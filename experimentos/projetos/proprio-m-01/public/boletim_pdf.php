<?php

use Escola\Service\PdfExporter;

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/guard.php';
require __DIR__ . '/../includes/report_card.php';

if ($boletim === null) {
    http_response_code(404);
    exit('Aluno não encontrado.');
}

$titulo = $_GET['titulo'] ?? '';
if ($titulo === '') {
    $titulo = 'Boletim-' . $boletim['aluno']['matricula'];
}

$modelo = 'padrao';
$periodo = 'Ano letivo ' . $year;

ob_start();
echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><style>';
echo 'body{font-family:sans-serif;font-size:11px} table{width:100%;border-collapse:collapse} td,th{border:1px solid #999;padding:3px}';
echo '</style></head><body>';
require __DIR__ . '/../includes/report_frame.php';
echo '</body></html>';
$html = (string) ob_get_clean();

$exporter = new PdfExporter(
    getenv('PDF_BINARY') ?: $config['pdf']['binario'],
    $config['caminhos']['temp'],
    $config['caminhos']['boletins'],
    $config['pdf']['margem']
);

try {
    $arquivo = $exporter->export($html, $titulo);
} catch (RuntimeException $error) {
    flash_set('danger', $error->getMessage());
    redirect('boletim.php?aluno=' . $alunoId . '&ano=' . $year);
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="boletim-' . $boletim['aluno']['matricula'] . '-' . $year . '.pdf"');
header('Content-Length: ' . filesize($arquivo));
readfile($arquivo);
$exporter->cleanup();
