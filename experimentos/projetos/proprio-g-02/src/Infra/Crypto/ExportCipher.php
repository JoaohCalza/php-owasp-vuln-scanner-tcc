<?php

declare(strict_types=1);

namespace Clinica\Infra\Crypto;

use RuntimeException;

final class ExportCipher
{
    private string $key;

    public function __construct()
    {
        $key = getenv('EXPORT_CIPHER_KEY');
        if ($key === false || strlen($key) < 16) {
            throw new RuntimeException('Chave de exportação não configurada.');
        }

        $this->key = $key;
    }

    public function seal(string $csv): string
    {
        $encrypted = openssl_encrypt($csv, 'aes-128-ecb', $this->key, OPENSSL_RAW_DATA);

        if ($encrypted === false) {
            throw new RuntimeException('Falha ao cifrar a exportação.');
        }

        return base64_encode($encrypted);
    }

    public function fingerprint(string $csv): string
    {
        return hash('sha256', $csv);
    }
}
