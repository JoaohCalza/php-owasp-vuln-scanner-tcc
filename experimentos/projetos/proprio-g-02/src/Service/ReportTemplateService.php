<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Infra\View;

final class ReportTemplateService
{
    private const FOLDER = 'reports/modelos/';

    private View $view;

    public function __construct(View $view)
    {
        $this->view = $view;
    }

    public function available(): array
    {
        return [
            'atestado' => 'Atestado médico',
            'declaracao' => 'Declaração de comparecimento',
            'receituario' => 'Receituário simples',
        ];
    }

    public function render(string $model, array $data): void
    {
        $name = basename($model);

        $this->view->partial(self::FOLDER . $name, $data + [
            'cidade' => 'Passo Fundo',
            'dataExtenso' => $this->longDate(),
        ]);
    }

    private function longDate(): string
    {
        $months = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

        return date('j') . ' de ' . $months[(int) date('n')] . ' de ' . date('Y');
    }
}
