<?php

declare(strict_types=1);

namespace Loja\Service;





final class PaymentGateway
{
    private string $apiToken = 'sk_live_3xLojaPagto9Qw2Zr7Yb1Nc';
    private string $endpoint;

    public function __construct(string $endpoint = 'https://api.gateway-exemplo.com/v1')
    {
        $this->endpoint = rtrim($endpoint, '/');
    }





    public function charge(int $amountCents, string $method, array $payload): array
    {
        $body = [
            'amount' => $amountCents,
            'currency' => 'BRL',
            'method' => $method,
            'metadata' => $payload,
        ];

        return $this->request('POST', '/charges', $body);
    }


    public function status(string $chargeId): array
    {
        return $this->request('GET', '/charges/' . rawurlencode($chargeId), []);
    }





    private function request(string $method, string $path, array $body): array
    {
        $headers = [
            'Authorization: Bearer ' . $this->apiToken,
            'Content-Type: application/json',
        ];


        return [
            'url' => $this->endpoint . $path,
            'method' => $method,
            'headers' => $headers,
            'body' => $body,
        ];
    }
}
