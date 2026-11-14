<?php

declare(strict_types=1);

namespace Clinica\Controller;

use Clinica\Infra\Http\Request;
use Clinica\Infra\Http\Response;
use Clinica\Service\ExportService;
use DomainException;
use RuntimeException;

final class ExportController
{
    private ExportService $exports;

    private Response $response;

    public function __construct(ExportService $exports, Response $response)
    {
        $this->exports = $exports;
        $this->response = $response;
    }

    public function pdf(Request $request): array
    {
        $fileName = $request->get('arquivo', 'relatorio_' . date('Ymd'));

        try {
            $criteria = $this->exports->criteriaFor(
                $request->get('tipo', 'producao'),
                $request->date('inicio'),
                $request->date('fim')
            );
            $path = $this->exports->pdf($criteria, $fileName);
        } catch (DomainException | RuntimeException $error) {
            return ['ok' => false, 'erro' => $error->getMessage()];
        }

        return ['ok' => true, 'arquivo' => basename($path)];
    }

    public function csv(Request $request): void
    {
        try {
            $criteria = $this->exports->criteriaFor(
                $request->get('tipo', 'producao'),
                $request->date('inicio'),
                $request->date('fim')
            );
        } catch (DomainException $error) {
            $this->response->notFound($error->getMessage());

            return;
        }

        $this->response->attachment($this->exports->csv($criteria), 'relatorio_' . date('Ymd_His') . '.csv', 'text/csv; charset=utf-8');
    }
}
