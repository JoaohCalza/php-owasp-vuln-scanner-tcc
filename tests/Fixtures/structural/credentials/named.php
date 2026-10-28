<?php
/*
 * Categoria 7: literal atribuído a algo cujo NOME indica segredo. Linhas marcadas com "+" devem gerar um achado
 * (na linha do literal); as marcadas com "-" não podem gerar. Valores fictícios, só para os testes do analisador.
 */

$dbPassword = 'S3nh@Forte2026';              // +259 variável (palavra "password" do nome)
$api_key = 'sk-test-0123456789';             // +798 variável
$clientSecret = 'abc-secret';                // +798 camelCase: client + secret
$SENHA_ADMIN = 'admin123';                   // +259 português, maiúsculas
$chave_secreta = 'segredo-do-sistema';       // +798 sequência chave_secreta
$apiKey2 = 'k2';                             // +798 api + key + 2
const DB_PASS = 'rootpass';                  // +259 const
define('API_TOKEN', 'tok123');               // +798 define
define('\App\Cfg\SMTP_PWD', 'smtp-secret');  // +259 define com namespace

class Cfg
{
    const SECRET = 'cs';                     // +798 constante de classe
    private $password = 'pp';                // +259 propriedade com valor padrão
    public static $apiKey = 'ak';            // +798 propriedade estática

    public function run($senha = 'padrao123') // +259 valor padrão de parâmetro
    {
        $this->token = 'tt';                 // +798 atribuição a propriedade
        $config['password'] = 'cfgpass';     // +259 chave de array
        $x = ['pwd' => 'arraypwd'];          // +259 item de array literal
        static $pass = 'staticpass';         // +259 variável estática
    }
}

function lista(): array
{
    return [
        'usuario' => 'maria',                // -
        'auth' => 'authvalue',               // +798 palavra "auth"
    ];
}

// Heredoc sem variáveis é literal: o achado fica na linha de abertura (<<<), que não aceita comentário
$senhaLonga = <<<EOT
heredoc-sem-variaveis
EOT;

// ---- negativos: nada abaixo pode gerar achado
$password = '';                              // -
$password = '   ';                           // -
$password = 'changeme';                      // -
$password = 'your_password_here';            // -
$password = 'xxxxxxxx';                      // -
$password = '${DB_PASSWORD}';                // -
$token = getenv('API_TOKEN');                // -
$secret = $_ENV['APP_SECRET'];               // -
$passo = 'abc';                              // - "pass" só casa com a palavra inteira
$bypass = 'abc';                             // -
$author = 'Maria';                           // - "auth" não é palavra de "author"
$chave = 'id';                               // - "chave" sozinha não vale
$key = 'abc';                                // - "key" sozinha não vale
$tokens = 'a,b';                             // - plural não casa
if ($x === 'password') {                     // - comparação
}
switch ($campo) {
    case 'senha':                            // -
        break;
}
$password = $_POST['password'];              // -
$password = 'abc' . $sufixo;                 // - não é literal puro
$password = "prefixo-$sufixo";               // - interpolação
$password = 123456;                          // - só literais de string
$senhaHash = password_hash('x', PASSWORD_DEFAULT); // -
$nome = 'senha';                             // - o VALOR não importa, só o nome de quem recebe

// ---- valor com espaço no meio (decidido em 27/10/2026): frase ou mensagem não é segredo pela heurística de nome
$password = 'duas palavras';                 // -
$erros['senha'] = 'Informe a senha';         // -
$rotulos = ['password' => 'Senha do usuário']; // -
define('API_TOKEN_AJUDA', 'Cole aqui o token'); // -
$senhaPad = '  segredo  ';                   // +259 espaços só nas pontas não fazem uma frase
$aviso = 'A chave AKIAIOSFODNN7EXAMPLE foi revogada'; // +798 formato conhecido vale com espaço, com qualquer nome
$password = 'minha senha AKIAIOSFODNN7EXAMPLE'; // +798 idem: o formato vence a frase
