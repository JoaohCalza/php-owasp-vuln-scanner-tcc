<?php

declare(strict_types=1);

namespace Loja\Support;

use DateTimeImmutable;

/**
 * Abstração de tempo, para tornar previsíveis os cálculos de prazo e os testes.
 */
final class Clock
{
    private DateTimeImmutable $now;

    public function __construct(?DateTimeImmutable $now = null)
    {
        $this->now = $now ?? new DateTimeImmutable('now');
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }

    public function today(): string
    {
        return $this->now->format('Y-m-d');
    }

    public function addBusinessDays(int $days): DateTimeImmutable
    {
        $date = $this->now;
        $added = 0;

        while ($added < $days) {
            $date = $date->modify('+1 day');
            $weekday = (int) $date->format('N');
            if ($weekday < 6) {
                $added++;
            }
        }

        return $date;
    }

    public function deliveryEstimate(int $businessDays): string
    {
        return $this->addBusinessDays($businessDays)->format('d/m/Y');
    }
}
