<?php
// Decisões 1 e 3 de 27/10/2026 (escopo): filter_input é source como a superglobal que ele lê, e o filtro segue a
// mesma regra do filter_var. Ver expected.json.
$conn = mysqli_connect('localhost', 'app', getenv('DB_PASS'), 'loja');

// Dado bruto: sem filtro, FILTER_DEFAULT ou FILTER_UNSAFE_RAW
echo filter_input(INPUT_GET, 'a');
echo filter_input(INPUT_POST, 'b', FILTER_DEFAULT);
echo filter_input(INPUT_COOKIE, 'c', FILTER_UNSAFE_RAW);
echo filter_input(INPUT_SERVER, 'HTTP_USER_AGENT');
$nome = filter_input(INPUT_GET, 'nome');
mysqli_query($conn, "SELECT * FROM clientes WHERE nome = '$nome'");
echo filter_input(type: INPUT_GET, var_name: 'nomeado');

// FILTER_SANITIZE_* (menos NUMBER_*): proteção parcial de XSS; para outra categoria o dado continua bruto
echo filter_input(INPUT_GET, 'd', FILTER_SANITIZE_SPECIAL_CHARS);
echo filter_input(INPUT_POST, 'e', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$busca = filter_input(INPUT_GET, 'busca', FILTER_SANITIZE_SPECIAL_CHARS);
mysqli_query($conn, "SELECT * FROM produtos WHERE nome LIKE '%$busca%'");
echo filter_var($_GET['f'], FILTER_SANITIZE_ENCODED);

// Validação que não limpa o dado (FILTER_VALIDATE_EMAIL deixa passar o texto válido): dado bruto
$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
echo "<p>$email</p>";

// Negativos: filtros que neutralizam (decisões 1 e 3), entradas que não são source e tipo desconhecido
echo filter_input(INPUT_GET, 'g', FILTER_VALIDATE_INT);
echo filter_input(INPUT_GET, 'h', FILTER_VALIDATE_FLOAT);
echo filter_input(INPUT_GET, 'i', FILTER_VALIDATE_BOOLEAN);
echo filter_input(INPUT_GET, 'j', FILTER_SANITIZE_NUMBER_INT);
echo filter_input(INPUT_GET, 'k', FILTER_SANITIZE_NUMBER_FLOAT);
mysqli_query($conn, 'SELECT * FROM produtos WHERE id = ' . filter_input(INPUT_GET, 'l', FILTER_VALIDATE_INT));
include filter_input(INPUT_GET, 'm', FILTER_SANITIZE_NUMBER_INT) . '.php';
echo filter_var($_GET['n'], FILTER_SANITIZE_NUMBER_INT);
echo filter_var($_GET['o'], FILTER_SANITIZE_NUMBER_FLOAT);
echo filter_input(INPUT_SERVER, 'DOCUMENT_ROOT');
echo filter_input(INPUT_ENV, 'APP_ENV');
echo filter_input_array(INPUT_POST)['campo'];
