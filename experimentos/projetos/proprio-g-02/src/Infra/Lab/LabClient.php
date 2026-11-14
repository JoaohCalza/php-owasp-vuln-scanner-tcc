<?php

declare(strict_types=1);

namespace Clinica\Infra\Lab;

use RuntimeException;

final class LabClient
{
    private string $baseUrl;

    private string $clientId;

    private string $clientToken;

    private int $timeout;

    public function __construct(array $config)
    {
        $this->baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $this->clientId = (string) ($config['client_id'] ?? '');
        $this->clientToken = (string) ($config['client_token'] ?? '');
        $this->timeout = (int) ($config['timeout'] ?? 15);
    }

    public function orderStatus(string $protocol): array
    {
        return $this->request('GET', '/pedidos/' . rawurlencode($protocol));
    }

    public function verifySignature(string $payload, string $signature): bool
    {
        $expected = hash_hmac('sha256', $payload, $this->clientToken);

        return hash_equals($expected, $signature);
    }

    private function request(string $method, string $path, ?array $body = null): array
    {
        $handle = curl_init($this->baseUrl . $path);
        $headers = [
            'Accept: application/json',
            'X-Client-Id: ' . $this->clientId,
            'Authorization: Bearer ' . $this->clientToken,
        ];

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CUSTOMREQUEST => $method,
        ];

        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
        }

        $options[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($handle, $options);

        $raw = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        curl_close($handle);

        if ($raw === false) {
            throw new RuntimeException('Laboratório indisponível: ' . $error);
        }

        $decoded = json_decode((string) $raw, true);

        return [
            'status' => $status,
            'dados' => is_array($decoded) ? $decoded : [],
        ];
    }
}
