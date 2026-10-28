<?php
/*
 * Categoria 8, algoritmo/modo fraco e IV fixo. O achado fica na linha da CHAMADA, mesmo quando a cifra ou o IV vêm de
 * variável ou constante (o PHPStan resolve o valor). Cifra fraca e IV fixo na mesma chamada viram um achado só (CWE-327).
 * "+" gera achado, "-" não.
 */

$a1 = openssl_encrypt($data, 'des-ecb', $key, 0, $iv);              // +327 DES e ECB
$m1 = 'des-ede3-cbc';
$a2 = openssl_encrypt($data, $m1, $key, 0, $iv);                    // +327 3DES, cifra vinda de variável

class Legado
{
    const CIPHER = 'RC4';

    public function cifrar($d, $k, $iv)
    {
        return openssl_encrypt($d, self::CIPHER, $k, 0, $iv);      // +327 RC4, cifra vinda de constante de classe
    }
}

$a3 = openssl_decrypt($data, 'bf-cbc', $key, 0, $iv);               // +327 Blowfish, também em openssl_decrypt
$a4 = openssl_encrypt($data, 'aes-128-ecb', $key);                  // +327 AES em modo ECB (não usa IV)
$a5 = openssl_encrypt($data, 'aes-256-cbc', $key, 0, '1234567812345678'); // +329 IV literal
$a6 = openssl_encrypt($data, 'aes-256-cbc', $key);                  // +329 IV não informado (vazio)
$a7 = openssl_encrypt($data, 'aes-256-cbc', $key, 0, '');           // +329 IV vazio
$ivConst = str_repeat("\0", 16);
$a8 = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $ivConst);     // +329 IV constante (resolvido pelo tipo)
$a9 = openssl_encrypt($data, 'des-cbc', $key, 0, '12345678');       // +327 DES + IV literal: um achado só, CWE-327
$a10 = openssl_encrypt('x', 'des-ecb', 'chave', 0, '1234567812345678'); // +327 e +321 (chave literal é outra categoria)
openssl_public_encrypt($data, $out, $pub);                          // +327 RSA com o padding padrão (PKCS#1 v1.5)
openssl_public_encrypt($data, $out, $pub, OPENSSL_PKCS1_PADDING);   // +327 RSA com PKCS#1 v1.5
$a11 = mcrypt_encrypt(MCRYPT_RIJNDAEL_128, $key, $data, MCRYPT_MODE_ECB); // +327 qualquer mcrypt_*

// ---- negativos
$n1 = openssl_encrypt($data, 'aes-256-gcm', $key, 0, $iv, $tag);   // - cifra forte; o IV vem de fora
$iv2 = random_bytes(16);
$n2 = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv2);         // - IV de random_bytes
$iv3 = openssl_random_pseudo_bytes(16);
$n3 = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv3);         // - IV de openssl_random_pseudo_bytes
$n4 = openssl_encrypt($data, 'aes-256-gcm', getenv('KEY'), 0, $iv3); // - chave do ambiente
openssl_public_encrypt($data, $out, $pub, OPENSSL_PKCS1_OAEP_PADDING); // - OAEP
$n5 = openssl_decrypt($data, 'aes-256-gcm', $key, 0, $iv, $tag);    // -
$key2 = random_bytes(32);
$n6 = openssl_encrypt($data, 'aes-256-cbc', $key2, 0, $iv2);        // - chave de random_bytes
$n7 = openssl_encrypt(...$args);                                    // - spread: argumentos desconhecidos
$n8 = openssl_encrypt($data, $cifraDaConfiguracao, $key, 0, $iv2);  // - cifra que não é constante
$n9 = openssl_encrypt($data, 'AES-256-CTR', $key, 0, $iv2);         // - CTR é aceito
