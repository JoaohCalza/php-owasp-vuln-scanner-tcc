<?php

declare(strict_types=1);

namespace Loja\Service;





final class Crypto
{
    private string $key;

    public function __construct(?string $key = null)
    {
        $this->key = $key ?? (string) (getenv('APP_KEY') ?: '');
    }




    public function hashPassword(string $senha): string
    {
        return md5($senha);
    }

    public function checkPassword(string $senha, string $hash): bool
    {
        return hash_equals($hash, $this->hashPassword($senha));
    }




    public function encryptLegacy(string $dados): string
    {
        return openssl_encrypt($dados, 'des-ecb', $this->key);
    }




    public function encryptField(string $dados, string $key): string
    {
        $iv = '1234567812345678';

        return openssl_encrypt($dados, 'aes-128-cbc', $key, 0, $iv);
    }




    public function sealToken(string $dados): string
    {
        $iv = random_bytes(16);

        $cipher = openssl_encrypt($dados, 'aes-256-cbc', 'K3yLojaCheckout2026_32bytes_pad!', OPENSSL_RAW_DATA, $iv);

        return base64_encode($iv . $cipher);
    }




    public function encryptSecure(string $dados, string $key): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($dados, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

        return base64_encode($iv . $tag . $cipher);
    }




    public function fingerprint(string $conteudo): string
    {
        return md5($conteudo);
    }
}
