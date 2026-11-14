<?php

declare(strict_types=1);

namespace Clinica\Controller;

use Clinica\Infra\Http\Request;
use Clinica\Infra\View;
use Clinica\Service\ReportService;
use Clinica\Service\ReportTemplateService;
use DomainException;

final class ReportController
{
    private ReportService $reports;

    private ReportTemplateService $templates;

    private View $view;

    public function __construct(ReportService $reports, ReportTemplateService $templates, View $view)
    {
        $this->reports = $reports;
        $this->templates = $templates;
        $this->view = $view;
    }

    public function catalog(): array
    {
        $catalog = $this->reports->catalog();

        if (!user_can('relatorios.ver')) {
            unset($catalog['convenios']);
        }

        return $catalog;
    }

    public function show(Request $request): array
    {
        $doctor = $request->int('medico');
        $insurance = $request->int('convenio');

        try {
            $criteria = $this->reports->criteria(
                $request->get('tipo', 'producao'),
                $request->date('inicio'),
                $request->date('fim'),
                $request->get('agrupar', 'medico'),
                $doctor > 0 ? $doctor : null,
                $insurance > 0 ? $insurance : null
            );
        } catch (DomainException $error) {
            return ['erro' => $error->getMessage()];
        }

        return $this->reports->run($criteria) + [
            'tipo' => $criteria->type(),
            'agrupamentos' => $this->reports->groupings(),
        ];
    }

    public function document(Request $request, array $patient, array $doctor): void
    {
        $this->templates->render($request->get('modelo', 'declaracao'), [
            'paciente' => $patient,
            'medico' => $doctor,
            'dias' => max(1, min(30, $request->int('dias', 1))),
            'cid' => preg_replace('/[^A-Z0-9.]/', '', strtoupper($request->get('cid'))),
        ]);
    }

    public function documentModels(): array
    {
        return $this->templates->available();
    }
}
