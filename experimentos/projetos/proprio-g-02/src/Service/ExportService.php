<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Infra\Pdf\PdfConverter;
use Clinica\Support\Csv;
use Clinica\Support\ReportCriteria;

final class ExportService
{
    private ReportService $reports;

    private PdfConverter $pdf;

    public function __construct(ReportService $reports, PdfConverter $pdf)
    {
        $this->reports = $reports;
        $this->pdf = $pdf;
    }

    public function criteriaFor(string $type, ?string $start, ?string $end): ReportCriteria
    {
        return $this->reports->criteria($type, $start, $end, 'medico', null, null);
    }

    public function pdf(ReportCriteria $criteria, string $fileName): string
    {
        $report = $this->reports->run($criteria);
        $html = $this->toHtml($report);

        $converter = count($report['linhas']) > 0 && count($report['linhas'][0]) > 4
            ? $this->pdf->landscape()
            : $this->pdf;

        return $converter->convert($html, $fileName);
    }

    public function csv(ReportCriteria $criteria): string
    {
        $report = $this->reports->run($criteria);
        $rows = $report['linhas'];

        if ($rows === []) {
            return Csv::build(['info' => 'Sem dados'], []);
        }

        $header = array_combine(array_keys($rows[0]), array_keys($rows[0]));

        return Csv::build($header, $rows);
    }

    private function toHtml(array $report): string
    {
        $html = '<html><head><meta charset="utf-8"><style>'
            . 'body{font-family:sans-serif;font-size:11px}table{border-collapse:collapse;width:100%}'
            . 'td,th{border:1px solid #999;padding:4px}</style></head><body>';
        $html .= '<h1>' . e($report['titulo']) . '</h1><p>' . e($report['descricao']) . '</p>';

        if ($report['linhas'] === []) {
            return $html . '<p>Nenhum dado no período.</p></body></html>';
        }

        $html .= '<table><thead><tr>';
        foreach (array_keys($report['linhas'][0]) as $column) {
            $html .= '<th>' . e($column) . '</th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($report['linhas'] as $row) {
            $html .= '<tr>';
            foreach ($row as $value) {
                $html .= '<td>' . e($value) . '</td>';
            }
            $html .= '</tr>';
        }

        return $html . '</tbody></table></body></html>';
    }
}
