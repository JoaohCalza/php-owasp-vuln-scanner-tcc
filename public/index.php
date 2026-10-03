<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

/*
 * Ponto de entrada da interface web: recebe todas as requisições, decide qual tela mostrar
 * e chama o Analyzer quando um projeto é enviado. Telas previstas:
 *   GET  /              upload do .zip
 *   POST /analisar      recebe o .zip, analisa e redireciona para o relatório
 *   GET  /analises      histórico
 *   GET  /analises/{id} relatório
 */

// Arquivos estáticos (css, js, imagens) são servidos direto pelo servidor embutido
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

$method = $_SERVER['REQUEST_METHOD'];
$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';

function render(string $view, array $data = []): void
{
    extract($data);
    ob_start();
    require __DIR__ . "/../views/$view.php";
    $content = ob_get_clean();
    require __DIR__ . '/../views/layout.php';
}

match (true) {
    $method === 'GET' && $path === '/' => render('upload', ['title' => 'Nova análise']),
    default => (function (): void {
        http_response_code(404);
        render('error', ['title' => 'Página não encontrada', 'message' => 'Página não encontrada.']);
    })(),
};
