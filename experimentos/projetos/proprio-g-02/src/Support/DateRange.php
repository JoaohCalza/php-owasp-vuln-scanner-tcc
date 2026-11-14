<?php

declare(strict_types=1);

namespace Clinica\Support;

use DateInterval;
use DatePeriod;
use DateTimeImmutable;
use InvalidArgumentException;

final class DateRange
{
    private DateTimeImmutable $start;

    private DateTimeImmutable $end;

    public function __construct(DateTimeImmutable $start, DateTimeImmutable $end)
    {
        if ($end < $start) {
            throw new InvalidArgumentException('A data final é anterior à inicial.');
        }

        $this->start = $start->setTime(0, 0);
        $this->end = $end->setTime(23, 59, 59);
    }

    public static function fromStrings(?string $start, ?string $end, int $defaultDays = 30): self
    {
        $endDate = self::parse($end) ?? new DateTimeImmutable('today');
        $startDate = self::parse($start) ?? $endDate->sub(new DateInterval('P' . $defaultDays . 'D'));

        return new self($startDate, $endDate);
    }

    public static function week(DateTimeImmutable $reference): self
    {
        $monday = $reference->modify('monday this week');

        return new self($monday, $monday->modify('+6 days'));
    }

    public function start(): string
    {
        return $this->start->format('Y-m-d');
    }

    public function end(): string
    {
        return $this->end->format('Y-m-d');
    }

    public function startDateTime(): string
    {
        return $this->start->format('Y-m-d H:i:s');
    }

    public function endDateTime(): string
    {
        return $this->end->format('Y-m-d H:i:s');
    }

    public function days(): array
    {
        $period = new DatePeriod($this->start, new DateInterval('P1D'), $this->end->modify('+1 second'));
        $days = [];
        foreach ($period as $day) {
            $days[] = $day->format('Y-m-d');
        }

        return $days;
    }

    private static function parse(?string $value): ?DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date === false ? null : $date;
    }
}
