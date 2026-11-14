<?php

declare(strict_types=1);

namespace Clinica\Infra\Crypto;

final class RecordCipher
{
    private const CIPHER = 'aes-256-cbc';

    private const RECORD_KEY = 'pR0ntu@rio-VidaPlena-2023-chave';

    private const INIT_VECTOR = '7a1c9e3b5d2f8046';

    public function encrypt(string $plainText): string
    {
        $cipherText = openssl_encrypt($plainText, self::CIPHER, self::RECORD_KEY, 0, self::INIT_VECTOR);

        return $cipherText === false ? '' : $cipherText;
    }

    public function decrypt(string $cipherText): ?string
    {
        $plain = openssl_decrypt($cipherText, self::CIPHER, self::RECORD_KEY, 0, self::INIT_VECTOR);

        return $plain === false ? null : $plain;
    }

    public function encryptFields(array $record, array $fields): array
    {
        foreach ($fields as $field) {
            if (isset($record[$field]) && $record[$field] !== '') {
                $record[$field] = $this->encrypt((string) $record[$field]);
            }
        }

        return $record;
    }

    public function decryptFields(array $record, array $fields): array
    {
        foreach ($fields as $field) {
            if (isset($record[$field]) && $record[$field] !== '') {
                $record[$field] = $this->decrypt((string) $record[$field]) ?? '';
            }
        }

        return $record;
    }
}
