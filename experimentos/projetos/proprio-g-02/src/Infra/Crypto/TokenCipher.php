<?php

declare(strict_types=1);

namespace Clinica\Infra\Crypto;

use RuntimeException;

final class TokenCipher
{
    private const CIPHER = 'aes-256-gcm';

    private string $key;

    public function __construct()
    {
        $key = getenv('PORTAL_TOKEN_KEY');
        if ($key === false || $key === '') {
            throw new RuntimeException('Chave do portal do paciente ausente.');
        }

        $this->key = hash('sha256', $key, true);
    }

    public function encrypt(string $plain): string
    {
        $iv = random_bytes(openssl_cipher_iv_length(self::CIPHER));
        $tag = '';
        $cipherText = openssl_encrypt($plain, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $iv, $tag);

        if ($cipherText === false) {
            throw new RuntimeException('Falha ao gerar o token do portal.');
        }

        return rtrim(strtr(base64_encode($iv . $tag . $cipherText), '+/', '-_'), '=');
    }

    public function decrypt(string $token): ?string
    {
        $raw = base64_decode(strtr($token, '-_', '+/'), true);
        $ivLength = openssl_cipher_iv_length(self::CIPHER);

        if ($raw === false || strlen($raw) <= $ivLength + 16) {
            return null;
        }

        $iv = substr($raw, 0, $ivLength);
        $tag = substr($raw, $ivLength, 16);
        $cipherText = substr($raw, $ivLength + 16);

        $plain = openssl_decrypt($cipherText, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $iv, $tag);

        return $plain === false ? null : $plain;
    }
}
