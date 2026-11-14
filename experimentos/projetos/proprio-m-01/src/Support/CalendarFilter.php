<?php

namespace Escola\Support;

class CalendarFilter
{
    private int $month;
    private int $year;
    private string $term;
    private string $type;

    private const TYPES = ['aula', 'feriado', 'avaliacao', 'reuniao', 'evento'];

    public function __construct(string $month, string $year, string $term, string $type = '')
    {
        $this->month = max(1, min(12, (int) $month));
        $this->year = (int) $year > 2000 ? (int) $year : (int) date('Y');
        $this->term = trim($term);
        $this->type = in_array($type, self::TYPES, true) ? $type : '';
    }

    public function month(): int
    {
        return $this->month;
    }

    public function year(): int
    {
        return $this->year;
    }

    public function term(): string
    {
        return $this->term;
    }

    public function type(): string
    {
        return $this->type;
    }

    public function hasTerm(): bool
    {
        return $this->term !== '';
    }

    public function firstDay(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(sprintf('%04d-%02d-01', $this->year, $this->month));
    }

    public function lastDay(): \DateTimeImmutable
    {
        return $this->firstDay()->modify('last day of this month');
    }

    public function previous(): array
    {
        $date = $this->firstDay()->modify('-1 month');
        return ['mes' => (int) $date->format('n'), 'ano' => (int) $date->format('Y')];
    }

    public function next(): array
    {
        $date = $this->firstDay()->modify('+1 month');
        return ['mes' => (int) $date->format('n'), 'ano' => (int) $date->format('Y')];
    }

    public function matches(array $event): bool
    {
        if ($this->type !== '' && $event['tipo'] !== $this->type) {
            return false;
        }
        if ($this->term === '') {
            return true;
        }
        return mb_stripos($event['titulo'] . ' ' . ($event['descricao'] ?? ''), $this->term) !== false;
    }
}
