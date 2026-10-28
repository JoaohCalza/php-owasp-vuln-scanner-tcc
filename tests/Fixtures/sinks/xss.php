<?php
// 2. XSS refletido: cada sink do escopo (positivo) e os sanitizers completos (negativos). Ver expected.json.
$nome = $_GET['nome'];
echo $nome;
print $nome;
?><p><?= $nome ?></p><?php
printf('Olá %s', $nome);
vprintf('Olá %s', [$nome]);
print_r($nome);
var_dump($nome);
var_export($nome);
if (isset($_GET['fim'])) {
    exit($nome);
}
if (isset($_GET['erro'])) {
    die($nome);
}

// Negativos: htmlspecialchars/htmlentities (com quaisquer flags), cast numérico e saída devolvida (não impressa)
echo htmlspecialchars($nome, ENT_QUOTES, 'UTF-8');
echo htmlspecialchars($nome);
echo htmlspecialchars($nome, ENT_COMPAT);
echo htmlentities($nome);
echo (int) $nome;
echo intval($nome);
$texto = print_r($nome, true);
error_log(var_export($nome, true));
