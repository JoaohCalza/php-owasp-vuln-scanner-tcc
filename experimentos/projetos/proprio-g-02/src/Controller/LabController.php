<?php

declare(strict_types=1);

namespace Clinica\Controller;

use Clinica\Infra\Http\Request;
use Clinica\Infra\Http\Response;
use Clinica\Service\LabIntegrationService;
use DomainException;

final class LabController
{
    private LabIntegrationService $lab;

    private Response $response;

    public function __construct(LabIntegrationService $lab, Response $response)
    {
        $this->lab = $lab;
        $this->response = $response;
    }

    public function status(Request $request): void
    {
        $protocol = $request->get('protocolo');

        if ($protocol === '') {
            $this->response->html('<div class="alert alert-info">Informe o protocolo do pedido.</div>', 400);

            return;
        }

        $message = $this->lab->statusMessage($protocol);

        $this->response->html(
            '<div class="card"><div class="card-body"><h2 class="h5">Situação do pedido</h2><p>'
            . $message
            . '</p><a href="/exames/index.php">Voltar aos exames</a></div></div>'
        );
    }

    public function receive(array $payload, string $clientId): void
    {
        if ($clientId !== (string) config('lab.client_id')) {
            $this->response->json(['ok' => false, 'erro' => 'Cliente não reconhecido'], 401);

            return;
        }

        try {
            $result = $this->lab->receive($payload);
        } catch (DomainException $error) {
            $this->response->json(['ok' => false, 'erro' => $error->getMessage()], 422);

            return;
        }

        $this->response->json(['ok' => true] + $result, 201);
    }

    public function inbox(): array
    {
        return $this->lab->pendingFiles();
    }
}
