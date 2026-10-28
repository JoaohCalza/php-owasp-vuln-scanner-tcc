<?php

declare(strict_types=1);

namespace Tcc\PhpStan\Check;

/**
 * REGRA PRÓPRIA: quais cifras do openssl_encrypt/openssl_decrypt o escopo considera fracas
 * (docs/escopo-vulnerabilidades.md, seção 8, "Algoritmo/modo fraco"): des-*, des-ede3*, rc2-*, rc4*, bf-* e qualquer
 * cifra em modo ECB (*-ecb), sem diferenciar maiúsculas de minúsculas. AES com CBC, CTR ou GCM não entra.
 *
 * Os motivos são códigos estáveis (des, 3des, rc2, rc4, blowfish, ecb) que o PhpStanIssueMapper traduz na descrição.
 */
final class CipherStrength
{
    /** @return list<string> códigos dos motivos pelos quais a cifra é fraca; vazio se ela não é */
    public static function weaknesses(string $cipher): array
    {
        $name = strtolower(trim($cipher));
        $reasons = [];

        if (preg_match('/^(?:des-ede3|des3|3des)/', $name) === 1) {
            $reasons[] = '3des';
        } elseif (preg_match('/^desx?(?:-|$)/', $name) === 1) {
            $reasons[] = 'des';
        }

        if (preg_match('/^rc2(?:-|$)/', $name) === 1) {
            $reasons[] = 'rc2';
        }

        if (preg_match('/^rc4(?:-|$)/', $name) === 1) {
            $reasons[] = 'rc4';
        }

        if (preg_match('/^(?:bf|blowfish)(?:-|$)/', $name) === 1) {
            $reasons[] = 'blowfish';
        }

        if (self::isEcb($name)) {
            $reasons[] = 'ecb';
        }

        return $reasons;
    }

    /** O modo é ECB (não usa IV)? */
    public static function isEcb(string $cipher): bool
    {
        return str_ends_with(strtolower(trim($cipher)), '-ecb');
    }
}
