<?php
// Sources do escopo (positivos: XSS na linha) e entradas que NÃO são source (negativos). Ver expected.json.
echo $_GET['g'];
echo $_POST['p'];
echo $_REQUEST['r'];
echo $_COOKIE['c'];
echo $_FILES['arquivo']['name'];
echo $_FILES['arquivo']['type'];
echo $_FILES['arquivo']['full_path'];
echo $_SERVER['HTTP_USER_AGENT'];
echo $_SERVER['REQUEST_URI'];
echo $_SERVER['QUERY_STRING'];
echo $_SERVER['PHP_SELF'];
echo $_SERVER['PATH_INFO'];
echo file_get_contents('php://input');
echo getallheaders()['X-Token'];
$cabecalhos = apache_request_headers();
echo $cabecalhos['Referer'];
$agente = $_SERVER['HTTP_USER_AGENT'];
echo "<p>$agente</p>";

// Negativos: fora das sources do escopo
echo $_FILES['arquivo']['tmp_name'];
echo $_SERVER['DOCUMENT_ROOT'];
echo $_SERVER['REMOTE_ADDR'];
echo getenv('APP_ENV');
echo $argv[1];
echo $_ENV['APP_ENV'];
echo file_get_contents('dados.txt');
