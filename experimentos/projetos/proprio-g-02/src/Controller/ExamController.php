<?php

declare(strict_types=1);

namespace Clinica\Controller;

use Clinica\Infra\Http\Request;
use Clinica\Infra\Http\Response;
use Clinica\Infra\View;
use Clinica\Service\ExamService;
use DomainException;

final class ExamController
{
    private ExamService $exams;

    private View $view;

    private Response $response;

    public function __construct(ExamService $exams, View $view, Response $response)
    {
        $this->exams = $exams;
        $this->view = $view;
        $this->response = $response;
    }

    public function index(Request $request): array
    {
        $status = $request->get('situacao', 'solicitado');
        $term = $request->get('termo');

        return [
            'situacao' => $status,
            'exames' => $term !== '' ? $this->exams->search($term) : $this->exams->byStatus($status),
            'prazoMedio' => $this->exams->averageTurnaround(),
        ];
    }

    public function download(Request $request): void
    {
        $examId = $request->int('exame');
        $fileName = $request->get('arquivo');

        if ($examId <= 0 || $fileName === '') {
            $this->response->notFound('Informe o exame e o arquivo do laudo.');

            return;
        }

        try {
            $this->exams->sendReport($examId, $fileName);
        } catch (DomainException $error) {
            $this->response->notFound($error->getMessage());
        }
    }

    public function image(Request $request): void
    {
        try {
            $image = $this->exams->image($request->int('exame'), $request->get('imagem'));
        } catch (DomainException $error) {
            $image = null;
        }

        if ($image === null) {
            $this->response->notFound('Imagem não encontrada.');

            return;
        }

        $this->response
            ->withHeader('Cache-Control', 'private, max-age=600')
            ->attachment($image['conteudo'], 'imagem', $image['mime']);
    }

    public function upload(Request $request): array
    {
        $file = $request->file('laudo');
        if ($file === null) {
            return ['ok' => false, 'erro' => 'Selecione o arquivo do laudo.'];
        }

        try {
            $stored = $this->exams->attachReport($request->int('exame'), $file);
        } catch (DomainException $error) {
            return ['ok' => false, 'erro' => $error->getMessage()];
        }

        return ['ok' => true, 'arquivo' => $stored];
    }

    public function files(int $examId): array
    {
        try {
            return $this->exams->filesOf($examId);
        } catch (DomainException $error) {
            return [];
        }
    }
}
