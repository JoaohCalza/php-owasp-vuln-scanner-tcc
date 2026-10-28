<?php
/*
 * Categoria 7: literal usado como senha de conexão com o banco (new PDO, new mysqli, mysqli_connect, pg_connect) e como
 * chave de cifra (openssl_encrypt). O achado fica na linha do LITERAL, mesmo quando o valor chega por variável ou
 * constante; a chamada não gera um segundo achado. "+" gera achado, "-" não. Valores fictícios.
 */
namespace App;

use PDO;

$conn = mysqli_connect('localhost', 'root', 's3cr3t', 'loja');          // +259 literal na chamada
$pdo = new PDO('mysql:host=localhost;dbname=x', 'root', 'pdosecret');   // +259 new PDO
$mysqli = new \mysqli('localhost', 'root', 'mysqlisecret', 'db');       // +259 new mysqli
$pg = pg_connect("host=localhost dbname=x user=y password=pgsecret");   // +259 pg_connect
$pg2 = pg_connect("host=localhost dbname=x user=y password='com espaco'"); // +259 senha entre aspas
$pass = 'viaVar';                                                       // +259 nome de senha E chega a new PDO (confiança ALTA)
$c2 = new PDO($dsn, $u, $pass);                                         // - o achado é o do literal, na linha acima
$x = 'generic-literal';                                                 // +259 nome genérico, mas chega à conexão
$c3 = mysqli_connect('h', 'u', $x);                                     // -
const DB_SECRET = 'constSecret';                                        // +259 constante que chega à conexão
$c4 = new PDO($dsn, $u, DB_SECRET);                                     // -
$c5 = new PDO(dsn: $dsn, username: 'u', password: 'namedarg');          // +259 argumento nomeado
$c6 = new PDO($dsn, $u, 'part' . 'ial');                                // +259 concatenação de literais
$connStr = 'host=h password=viaConnStr dbname=d';                       // +259 string de conexão do PostgreSQL
$c7 = pg_connect($connStr);                                             // -

// ---- chave de cifra literal (CWE-321), na linha do literal
$e1 = openssl_encrypt($dados, 'aes-256-cbc', 'hardcoded-key-123', 0, $iv); // +321 literal na chamada
const APP_KEY = 'my-app-key-456';                                       // +321 constante usada como chave
$e2 = openssl_encrypt($dados, 'aes-256-cbc', APP_KEY, 0, $iv);          // -
$kk = 'varkey789';                                                      // +321 variável usada como chave
$e3 = openssl_encrypt($dados, 'aes-256-cbc', $kk, 0, $iv);              // -
$e4 = openssl_decrypt($dados, 'aes-256-cbc', 'chave-so-no-decrypt', 0, $iv); // - o escopo cobre a chave só em openssl_encrypt

// ---- negativos: nada abaixo pode gerar achado
$n1 = mysqli_connect('localhost', 'root', '', 'db');                    // - senha vazia
$n2 = new PDO($dsn, $u, getenv('DB_PASS'));                             // -
$n3 = new PDO($dsn, $u, 'changeme');                                    // - marcador
$n4 = new PDO($dsn, $u, $_ENV['DB_PASS']);                              // -
function conectar($senha)
{
    return new PDO($dsn, 'u', $senha);                                  // - o valor vem do chamador
}
$n5 = pg_connect('host=h dbname=d');                                    // - sem senha
$n6 = new PDO('sqlite::memory:');                                       // -
$n7 = mysqli_connect('localhost', 'root', getenv('DB_PASS') ?: 'fallback', 'db'); // - valor padrão de getenv (limite documentado)
$n8 = new PDO(...$args);                                                // - spread: posição desconhecida
$n9 = openssl_encrypt($dados, 'aes-256-cbc', getenv('APP_KEY'), 0, $iv); // -
$n10 = openssl_encrypt($dados, 'aes-256-cbc', 'changeme', 0, $iv);      // - marcador

// ---- mais conexões (decidido em 27/10/2026): mysqli_real_connect (função e método) e pg_pconnect
$real = mysqli_init();
$real->real_connect('localhost', 'root', 'realconnectsecret', 'db');            // +259 mysqli::real_connect
mysqli_real_connect($real, 'localhost', 'root', 'procrealsecret', 'db');        // +259 mysqli_real_connect (a senha é o 4º argumento)
$pgp = pg_pconnect("host=localhost dbname=x user=y password=pconnsecret");      // +259 pg_pconnect
$rc = 'rcviavar';                                                               // +259 chega a mysqli_real_connect na linha abaixo
mysqli_real_connect($real, 'h', 'u', $rc);                                      // -
$m2 = new \mysqli();
$m2->real_connect(hostname: 'h', username: 'u', password: 'namedrealconnect');  // +259 argumento nomeado
class MeuBanco extends \mysqli
{
    public function abrir(): bool
    {
        return $this->real_connect('h', 'u', 'subclasse-de-mysqli');            // +259 subclasse de mysqli
    }
}
class Banco
{
    public function real_connect(string ...$dados): bool
    {
        return true;
    }
}
$old = mysql_connect('localhost', 'root', 'oldapisecret');                      // - mysql_connect não existe no PHP 7.4+: fora do escopo
$outro->real_connect('h', 'u', 'objeto-desconhecido');                          // - o objeto não é um mysqli
(new Banco())->real_connect('h', 'u', 'outra-classe');                          // - outra classe com um método de mesmo nome
mysqli_real_connect($real, 'h', 'u', '');                                       // - senha vazia
$pgp2 = pg_pconnect('host=h dbname=d');                                         // - sem senha

// ---- valor com espaço (decidido em 27/10/2026): só a heurística por nome o descarta
$c8 = new PDO($dsn, 'u', 'senha com espaços');                                  // +259 a senha literal de uma conexão vale com espaço
$frase = 'outra senha com espaços';                                             // +259 nome genérico, mas chega à conexão
$c9 = new PDO($dsn, 'u', $frase);                                               // -
$senhaFrase = 'minha frase secreta';                                            // +259 só pela conexão (a frase não vale pelo nome)
$c10 = mysqli_connect('h', 'u', $senhaFrase);                                   // -
$e5 = openssl_encrypt($dados, 'aes-256-cbc', 'chave com espaços', 0, $iv);      // +321 a chave de cifra literal vale com espaço
$senhaSolta = 'sem uso em conexão nenhuma';                                      // - frase pela heurística de nome
