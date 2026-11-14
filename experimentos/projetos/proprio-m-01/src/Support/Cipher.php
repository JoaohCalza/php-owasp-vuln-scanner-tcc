<?php

namespace Escola\Support;

use RuntimeException;

class Cipher
{
    private const CIPHER = 'aes-256-gcm';
    private const CODE_CIPHER = 'aes-128-cbc';
    private const CODE_IV = '7c1e4a9d2f6b0835';
    private const TAG_LENGTH = 16;

    public function __construct(private string $key)
    {
        if (strlen($this->key) < 32) {
            throw new RuntimeException('Chave de cifragem ausente ou curta demais.');
        }
    }

    public function encrypt(string $plain): string
    {
        $iv = random_bytes(openssl_cipher_iv_length(self::CIPHER));
        $tag = '';
        $cipherText = openssl_encrypt($plain, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LENGTH);
        if ($cipherText === false) {
            throw new RuntimeException('Falha ao cifrar os dados.');
        }
        return base64_encode($iv . $tag . $cipherText);
    }

    public function verificationCode(string $payload): string
    {
        $raw = openssl_encrypt($payload, self::CODE_CIPHER, $this->key, OPENSSL_RAW_DATA, self::CODE_IV);
        if ($raw === false) {
            throw new RuntimeException('Falha ao gerar o código de verificação.');
        }
        $code = strtoupper(substr(bin2hex($raw), 0, 16));
        return implode('-', str_split($code, 4));
    }
}
