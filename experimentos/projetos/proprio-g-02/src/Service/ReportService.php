<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Infra\Cache;
use Clinica\Repository\ReportRepository;
use Clinica\Support\DateRange;
use Clinica\Support\ReportCriteria;
use DomainException;

final class ReportService
{
    private const GROUPINGS = [
        'medico' => 'm.nome',
        'especialidade' => 'm.especialidade',
        'dia' => 'DATE(a.inicio)',
        'mes' => 'DATE_FORMAT(a.inicio, \'%Y-%m\')',
        'tipo' => 'a.tipo',
    ];

    private const TYPES = [
        'producao' => ['titulo' => 'Produção por profissional', 'descricao' => 'Atendimentos realizados e valores faturados.'],
        'faltas' => ['titulo' => 'Pacientes faltosos', 'descricao' => 'Pacientes com duas ou mais faltas no período.'],
        'convenios' => ['titulo' => 'Faturamento por convênio', 'descricao' => 'Guias emitidas, glosas e valores líquidos.'],
        'ocupacao' => ['titulo' => 'Ocupação da agenda', 'descricao' => 'Consultas e minutos ocupados por dia.'],
    ];

    private ReportRepository $reports;

    private Cache $cache;

    public function __construct(ReportRepository $reports, Cache $cache)
    {
        $this->reports = $reports;
        $this->cache = $cache;
    }

    public function catalog(): array
    {
        return self::TYPES;
    }

    public function groupings(): array
    {
        return array_keys(self::GROUPINGS);
    }

    public function criteria(string $type, ?string $start, ?string $end, string $grouping, ?int $doctorId, ?int $insuranceId): ReportCriteria
    {
        if (!array_key_exists($type, self::TYPES)) {
            throw new DomainException('Relatório desconhecido.');
        }

        $column = self::GROUPINGS[$grouping] ?? $grouping;
        if ($column === '') {
            $column = self::GROUPINGS['medico'];
        }

        return new ReportCriteria($type, DateRange::fromStrings($start, $end), $column, $doctorId, $insuranceId);
    }

    public function run(ReportCriteria $criteria): array
    {
        switch ($criteria->type()) {
            case 'producao':
                $rows = $this->reports->production($criteria);
                break;
            case 'faltas':
                $rows = $this->cache->remember('rel.' . $criteria->cacheKey(), 600, fn (): array => $this->reports->noShows($criteria));
                break;
            case 'convenios':
                $rows = $this->reports->insuranceSummary($criteria);
                break;
            case 'ocupacao':
                $rows = $this->reports->occupancy($criteria);
                break;
            default:
                $rows = [];
        }

        return [
            'titulo' => self::TYPES[$criteria->type()]['titulo'],
            'descricao' => $criteria->describe(),
            'linhas' => $rows,
            'totais' => $this->totals($rows),
        ];
    }

    private function totals(array $rows): array
    {
        $totals = [];
        foreach ($rows as $row) {
            foreach ($row as $key => $value) {
                if (is_numeric($value) && !in_array($key, ['grupo', 'dia'], true)) {
                    $totals[$key] = ($totals[$key] ?? 0) + (float) $value;
                }
            }
        }

        return $totals;
    }
}
