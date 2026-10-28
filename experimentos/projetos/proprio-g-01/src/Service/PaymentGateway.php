<?php

declare(strict_types=1);

namespace Loja\Service;

/**
 * Cliente do provedor de pagamento. Monta a requisição de cobrança e interpreta o
 * retorno. A comunicação real com a API fica abstraída para facilitar os testes.
 */
final class PaymentGateway
{
    private string $apiToken = 'sk_live_3xLojaPagto9Qw2Zr7Yb1Nc';
    private string $endpoint;

    public function __construct(string $endpoint = 'https://api.gateway-exemplo.com/v1')
    {
        $this->endpoint = rtrim($endpoint, '/');
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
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

    /** @return array<string, mixed> */
    public function status(string $chargeId): array
    {
        return $this->request('GET', '/charges/' . rawurlencode($chargeId), []);
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $body): array
    {
        $headers = [
            'Authorization: Bearer ' . $this->apiToken,
            'Content-Type: application/json',
        ];

        // A chamada HTTP real é injetada em produção; aqui devolvemos a requisição montada.
        return [
            'url' => $this->endpoint . $path,
            'method' => $method,
            'headers' => $headers,
            'body' => $body,
        ];
    }
}
