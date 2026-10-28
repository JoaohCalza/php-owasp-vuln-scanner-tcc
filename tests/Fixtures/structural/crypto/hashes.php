<?php
/*
 * Categoria 8, hash fraco de senha: md5, sha1, hash() e crypt() aplicados a uma SENHA (nome de senha no argumento, no
 * alvo da atribuição, na chave do array, no lado da comparação ou no nome da função chamada). O achado fica na linha da
 * chamada. "+" gera achado, "-" não. md5/sha1 de checksum, ETag ou chave de cache não contam.
 */

$senhaHash = md5($_POST['senha']);                  // +916 argumento: chave 'senha'
$hash = md5($password);                             // +916 argumento: variável
$stored = sha1($user->getPassword());               // +916 argumento: método getPassword
$h = hash('sha256', $senha . $salt);                // +916 hash() com salt concatenado continua sendo hash rápido
$algo = 'md5';
$x = hash($algo, $pwd);                             // +916 o algoritmo vem de variável (tipo constante)
$password = md5($input);                            // +916 resultado gravado em variável de senha
$row = ['password' => md5($input)];                 // +916 resultado gravado em chave de senha
if (md5($input) === $stored['senha']) {             // +916 resultado comparado com campo de senha
}
$user->setPassword(sha1($input));                   // +916 passado a método de nome de senha
$c = crypt($password);                              // +759 crypt sem salt
$c2 = crypt($password, 'ab');                       // +916 salt de 2 letras (DES)
$req = md5($request->get('password'));              // +916 chave literal passada a uma chamada

// ---- negativos
$etag = md5($content);                              // - checksum
$key = md5($url);                                   // - chave de cache
$file = sha1_file($path);                           // -
$checksum = hash('sha256', $data);                  // -
$h = password_hash($password, PASSWORD_DEFAULT);    // - nunca reportado
password_verify($input, $stored);                   // - nunca reportado
$c3 = crypt($password, '$2y$10$abcdefghijklmnopqrstuu'); // - salt de bcrypt
$t = md5($token);                                   // - token não é senha para este subgrupo
$m = hash_hmac('sha256', $password, $key);          // - HMAC com chave não está na lista
$passo = md5($passo);                               // - "passo" não é palavra de senha
$id = md5(uniqid());                                // - aleatoriedade fraca está fora do escopo
