<?php
/*
 * Limites conhecidos da detecção estrutural (docs/escopo-vulnerabilidades.md, seções 7 e 8). As linhas "FP" saem como
 * achado (falso positivo esperado); as "FN" não saem (falso negativo esperado). Cada uma é descrita no artigo.
 */

$tokenName = 'csrf_token';                                  // FP +798: o nome tem a palavra "token", o valor é só um rótulo
$passwordLabel = 'Senha';                                   // FP +259: idem, rótulo de formulário
$erros['senha'] = 'senha_obrigatoria';                      // FP +259: código de erro sem espaço (com espaço, "Informe a senha" não sai mais)
$regras = ['password' => 'required|min:8'];                 // FP +259: regra de validação numa chave "password"
define('AUTH_COOKIE', 'sessao_usuario');                    // FP +798: nome de cookie, e "auth" é palavra de segredo
$senha = getenv('DB_SENHA') ?: 'padrao-do-codigo';          // FN: literal como valor padrão de getenv não é reportado
$x = 'abc123';                                              // FN: nome genérico, sem uso em conexão ou em openssl_encrypt
$secretoCodificado = base64_decode('c2VjcmV0bw==');         // FN: segredo ofuscado/codificado
$pin = 123456;                                              // FN: só literais de string
$iv = substr(md5('fixo'), 0, 16);                           // FN: IV derivado de constante não é constante para o tipo
$r = openssl_encrypt($d, 'aes-256-cbc', getenv('K'), 0, $iv); // FN (consequência da linha acima)
$m = call_user_func('md5', $senha);                         // FN: chamada indireta de md5
$cb = 'md5';
$hash = $cb($senha);                                        // FN: chamada dinâmica

function inalcancavel()
{
    return 1;
    $v = openssl_encrypt($d, 'des-ecb', getenv('K'));       // FN: o PHPStan não percorre código depois de return, throw ou exit
}
