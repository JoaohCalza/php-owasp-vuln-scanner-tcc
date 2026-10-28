<?php
// Fluxo entre arquivos: as origens ficam aqui e os sinks nos arquivos incluídos. Ver expected.json.
require_once 'config.php';
require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/lib/Shell.php';
require_once __DIR__ . '/lib/ProductRepository.php';
require_once __DIR__ . '/lib/UntypedRepository.php';

buscarProduto($conn, $_GET['id']);
Shell::executar($_POST['comando']);
$repositorio = new ProductRepository($conn);
$repositorio->buscarPorNome($_GET['nome']);
(new UntypedRepository($conn))->buscar($_GET['outro']);

$titulo = $_GET['titulo'];
include __DIR__ . '/views/header.php';
$secao = $_GET['secao'];
include __DIR__ . '/views/layout.php';

$conn->query('SELECT * FROM categorias WHERE id = ' . $_GET['categoria']);
$pdo->query("SELECT * FROM pedidos WHERE cliente = '" . $_GET['cliente'] . "'");
consultar($pdo, $_GET['filtro']);

// Limitação documentada: sem tipo no parâmetro nem na variável, o Psalm não sabe que $db é PDO e não vê o sink
function consultar($db, $filtro)
{
    return $db->query("SELECT * FROM pedidos WHERE status = '$filtro'");
}
