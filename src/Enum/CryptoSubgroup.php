<?php

declare(strict_types=1);

namespace Tcc\Enum;

/**
 * Subgrupos da categoria 8 (criptografia insegura), conforme docs/escopo-vulnerabilidades.md, seção 8.
 * Cada subgrupo tem uma recomendação pré-definida própria (Recommendation::forCryptoSubgroup).
 */
enum CryptoSubgroup
{
    /** Hash fraco aplicado a senha (md5, sha1, hash('sha256'...), crypt sem salt adequado). */
    case WEAK_PASSWORD_HASH;

    /** Algoritmo ou modo de cifra fraco (DES, 3DES, RC2, RC4, Blowfish, ECB, mcrypt_*, RSA sem OAEP). */
    case WEAK_ALGORITHM;

    /** IV literal, vazio ou constante; chave literal. */
    case FIXED_IV_OR_KEY;
}
