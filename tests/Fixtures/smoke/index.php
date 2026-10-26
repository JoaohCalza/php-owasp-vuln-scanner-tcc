<?php
/*
 * Arquivo de TESTE do analisador (TCC). Contém de propósito uma vulnerabilidade de cada uma das
 * 8 categorias do escopo e alguns casos seguros, que NÃO devem ser reportados.
 * Não publique nem execute este código em servidor real.
 */

// 7. Credencial hardcoded (CWE-798)
$dbPassword = 'S3nh@Forte2026';
$conn = mysqli_connect('localhost', 'root', $dbPassword, 'loja');

// 1. SQL Injection (CWE-89)
$id = $_GET['id'];
$result = mysqli_query($conn, "SELECT * FROM produtos WHERE id = $id");

// 2. XSS refletido (CWE-79)
echo 'Olá, ' . $_GET['nome'];

// 3. Command Injection (CWE-78)
system('ping -c 1 ' . $_POST['ip']);

// 4. Code Injection (CWE-95)
eval('$total = ' . $_GET['expr'] . ';');

// 5. File Inclusion (CWE-98)
include $_GET['page'] . '.php';

// 6. Path Traversal (CWE-22)
readfile('uploads/' . $_GET['file']);

// 8. Criptografia insegura: hash fraco de senha (CWE-916)
$senhaHash = md5($_POST['senha']);

// 8. Criptografia insegura: algoritmo/modo fraco (CWE-327)
$cifrado = openssl_encrypt('dados', 'des-ecb', getenv('APP_KEY'));

// --- Casos SEGUROS (não devem ser reportados) ---

// Prepared statement
$stmt = mysqli_prepare($conn, 'SELECT * FROM produtos WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', $_GET['id']);

// Saída escapada
echo htmlspecialchars($_GET['nome'], ENT_QUOTES, 'UTF-8');

// Whitelist com in_array estrito
$pagina = $_GET['p'];
if (in_array($pagina, ['home', 'sobre'], true)) {
    include $pagina . '.php';
}

// Senha com password_hash
$hashSeguro = password_hash($_POST['senha'], PASSWORD_DEFAULT);
