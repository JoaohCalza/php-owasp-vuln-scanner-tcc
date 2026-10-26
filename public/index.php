<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\AnalysisRepository;
use App\Database;
use App\RarConverter;
use App\UploadAnalysis;
use App\UploadException;
use App\View;
use App\ZipExtractor;
use Tcc\Analyzer;
use Tcc\Tool\PhpStanRunner;
use Tcc\Tool\PsalmRunner;

/*
 * Ponto de entrada da interface web: recebe todas as requisições, decide qual tela mostrar
 * e chama o Analyzer quando um projeto é enviado. Telas:
 *   GET  /                   upload do .zip/.rar
 *   POST /analisar           recebe o .zip/.rar, analisa e redireciona para o relatório (Post/Redirect/Get)
 *   GET  /analises           histórico
 *   GET  /analises/{id}      relatório
 *   GET  /analises/{id}/json resultado no formato de saída (docs/formato-saida.md)
 */

// Arquivos estáticos (css, js, imagens) são servidos direto pelo servidor embutido
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

$method = $_SERVER['REQUEST_METHOD'];
$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';

function repository(): AnalysisRepository
{
    return new AnalysisRepository(Database::connect());
}

function notFound(): void
{
    View::render('error', ['title' => 'Página não encontrada', 'message' => 'Página não encontrada.'], 404);
}

function analyze(): void
{
    set_time_limit(600);
    $file = $_FILES['projeto'] ?? null;

    try {
        if ($file === null) {
            // Acontece também quando o envio passa do post_max_size: o PHP descarta o corpo inteiro
            throw new UploadException('Nenhum arquivo recebido. Verifique se o arquivo tem no máximo 100 MB.');
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new UploadException(match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'O arquivo passa do limite de 100 MB.',
                UPLOAD_ERR_NO_FILE => 'Escolha um arquivo .zip ou .rar para enviar.',
                default => 'Falha no envio do arquivo. Tente novamente.',
            });
        }

        $format = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($format, UploadAnalysis::FORMATS, true)) {
            throw new UploadException('Envie o projeto compactado em .zip ou .rar.');
        }

        $analyzer = new Analyzer(tools: [new PsalmRunner(), new PhpStanRunner()]);
        $upload = new UploadAnalysis(
            $analyzer,
            repository(),
            new ZipExtractor(),
            new RarConverter(),
            __DIR__ . '/../storage/uploads',
        );
        $id = $upload->run(
            $file['tmp_name'],
            $format,
            mb_substr(pathinfo($file['name'], PATHINFO_FILENAME), 0, 255),
        );
    } catch (UploadException $e) {
        View::render('upload', ['title' => 'Nova análise', 'error' => $e->getMessage()], 422);

        return;
    }

    header("Location: /analises/$id", true, 303);
}

function report(int $id): void
{
    $analysis = repository()->find($id);

    if ($analysis === null) {
        notFound();

        return;
    }

    View::render('report', ['title' => $analysis['nome_projeto'], 'analysis' => $analysis]);
}

function resultJson(int $id): void
{
    $json = repository()->resultJson($id);

    if ($json === null) {
        notFound();

        return;
    }

    // Reformata com indentação (o banco guarda o JSON compacto)
    header('Content-Type: application/json; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"analise-$id.json\"");
    echo json_encode(
        json_decode($json, flags: JSON_THROW_ON_ERROR),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
    ), PHP_EOL;
}

try {
    match (true) {
        $method === 'GET' && $path === '/' => View::render('upload', ['title' => 'Nova análise']),
        $method === 'POST' && $path === '/analisar' => analyze(),
        $method === 'GET' && $path === '/analises' => View::render('history', [
            'title' => 'Histórico',
            'analyses' => repository()->all(),
        ]),
        $method === 'GET' && preg_match('#^/analises/(\d+)$#', $path, $m) === 1 => report((int) $m[1]),
        $method === 'GET' && preg_match('#^/analises/(\d+)/json$#', $path, $m) === 1 => resultJson((int) $m[1]),
        default => notFound(),
    };
} catch (Throwable $e) {
    error_log((string) $e);
    View::render('error', [
        'title' => 'Erro interno',
        'message' => 'Ocorreu um erro inesperado. Verifique se o banco de dados está no ar e tente novamente.',
    ], 500);
}
