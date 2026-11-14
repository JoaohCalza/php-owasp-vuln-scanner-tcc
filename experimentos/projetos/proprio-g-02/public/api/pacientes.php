<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Response;
use Clinica\Repository\PatientRepository;
use Clinica\Support\ListParams;

require_login();

$coluna = ListParams::sortColumn((string) ($_GET['ordenar'] ?? ''), 'nome');
$direcao = ListParams::direction((string) ($_GET['direcao'] ?? 'asc'));
$limite = ListParams::limit((int) ($_GET['limite'] ?? 0));
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));

$repositorio = new PatientRepository(app_db());
$linhas = $repositorio->listPage($coluna, $direcao, $limite, ListParams::offset($pagina, $limite));

$itens = array_map(static fn (array $linha): array => [
    'id' => (int) $linha['id'],
    'nome' => $linha['nome'],
    'nascimento' => $linha['data_nascimento'],
    'telefone' => $linha['telefone'],
], $linhas);

(new Response())->json([
    'dados' => $itens,
    'meta' => ListParams::meta($repositorio->countActive(), $pagina, $limite),
]);
