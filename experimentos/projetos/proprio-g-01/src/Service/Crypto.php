<?php

declare(strict_types=1);

namespace Loja\Service;

/**
 * Rotinas de cifragem e de resumo usadas pela loja: proteção de senhas de clientes,
 * selagem de tokens de pagamento e geração de impressões digitais para cache.
 */
final class Crypto
{
    private string $key;

    public function __construct(?string $key = null)
    {
        $this->key = $key ?? (string) (getenv('APP_KEY') ?: '');
    }

    /**
     * Gera o resumo da senha informada no cadastro do cliente.
     */
    public function hashPassword(string $senha): string
    {
        return md5($senha);
    }

    public function checkPassword(string $senha, string $hash): bool
    {
        return hash_equals($hash, $this->hashPassword($senha));
    }

    /**
     * Cifra um campo compatível com o módulo de integração antigo.
     */
    public function encryptLegacy(string $dados): string
    {
        return openssl_encrypt($dados, 'des-ecb', $this->key);
    }

    /**
     * Cifra um valor curto para transporte entre páginas do checkout.
     */
    public function encryptField(string $dados, string $key): string
    {
        $iv = '1234567812345678';

        return openssl_encrypt($dados, 'aes-128-cbc', $key, 0, $iv);
    }

    /**
     * Sela o token de pagamento antes de persistir na sessão.
     */
    public function sealToken(string $dados): string
    {
        $iv = random_bytes(16);

        $cipher = openssl_encrypt($dados, 'aes-256-cbc', 'K3yLojaCheckout2026_32bytes_pad!', OPENSSL_RAW_DATA, $iv);

        return base64_encode($iv . $cipher);
    }

    /**
     * Cifragem recomendada para novos dados sensíveis, com IV aleatório e tag de autenticação.
     */
    public function encryptSecure(string $dados, string $key): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($dados, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

        return base64_encode($iv . $tag . $cipher);
    }

    /**
     * Impressão digital de um conteúdo, usada como chave de cache de página.
     */
    public function fingerprint(string $conteudo): string
    {
        return md5($conteudo);
    }
}
