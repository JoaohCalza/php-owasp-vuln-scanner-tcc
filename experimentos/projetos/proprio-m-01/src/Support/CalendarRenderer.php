<?php

namespace Escola\Support;

class CalendarRenderer
{
    private const MONTHS = [
        1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
        7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
    ];

    private const WEEKDAYS = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

    private array $byDay = [];

    public function __construct(private CalendarFilter $filter, array $events)
    {
        foreach ($events as $event) {
            if (!$this->filter->matches($event)) {
                continue;
            }
            $day = (int) substr($event['data'], 8, 2);
            $this->byDay[$day][] = $event;
        }
    }

    public function title(): string
    {
        return self::MONTHS[$this->filter->month()] . ' de ' . $this->filter->year();
    }

    public function renderHeading(): void
    {
        echo '<h2 class="h5 mb-0">' . $this->title() . '</h2>';
        if ($this->filter->hasTerm()) {
            echo '<p class="text-muted small mb-0">Eventos contendo "' . $this->filter->term() . '"</p>';
        }
    }

    public function renderGrid(): void
    {
        $first = $this->filter->firstDay();
        $offset = (int) $first->format('w');
        $days = (int) $this->filter->lastDay()->format('j');

        echo '<table class="table table-bordered calendario"><thead><tr>';
        foreach (self::WEEKDAYS as $weekday) {
            echo '<th class="text-center small">' . $weekday . '</th>';
        }
        echo '</tr></thead><tbody><tr>';

        for ($i = 0; $i < $offset; $i++) {
            echo '<td class="bg-light"></td>';
        }

        for ($day = 1; $day <= $days; $day++) {
            if (($day + $offset - 1) % 7 === 0 && $day !== 1) {
                echo '</tr><tr>';
            }
            echo '<td class="align-top"><div class="small fw-bold">' . $day . '</div>';
            foreach ($this->byDay[$day] ?? [] as $event) {
                echo '<span class="badge evento-' . e($event['tipo']) . ' d-block text-wrap mb-1">' . e($event['titulo']) . '</span>';
            }
            echo '</td>';
        }

        $remaining = (7 - (($days + $offset) % 7)) % 7;
        for ($i = 0; $i < $remaining; $i++) {
            echo '<td class="bg-light"></td>';
        }
        echo '</tr></tbody></table>';
    }
}
