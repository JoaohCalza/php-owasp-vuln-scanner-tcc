<?php

declare(strict_types=1);

namespace Clinica\Support;

final class ReportCriteria
{
    private string $type;

    private DateRange $period;

    private string $groupBy;

    private ?int $doctorId;

    private ?int $insuranceId;

    public function __construct(string $type, DateRange $period, string $groupBy, ?int $doctorId = null, ?int $insuranceId = null)
    {
        $this->type = $type;
        $this->period = $period;
        $this->groupBy = $groupBy;
        $this->doctorId = $doctorId;
        $this->insuranceId = $insuranceId;
    }

    public function type(): string
    {
        return $this->type;
    }

    public function period(): DateRange
    {
        return $this->period;
    }

    public function groupBy(): string
    {
        return $this->groupBy;
    }

    public function doctorId(): ?int
    {
        return $this->doctorId;
    }

    public function insuranceId(): ?int
    {
        return $this->insuranceId;
    }

    public function cacheKey(): string
    {
        return implode('|', [
            $this->type,
            $this->period->start(),
            $this->period->end(),
            $this->groupBy,
            (string) $this->doctorId,
            (string) $this->insuranceId,
        ]);
    }

    public function describe(): string
    {
        $text = sprintf('%s de %s a %s', ucfirst($this->type), date_br($this->period->start()), date_br($this->period->end()));

        if ($this->doctorId !== null) {
            $text .= ' · profissional #' . $this->doctorId;
        }

        if ($this->insuranceId !== null) {
            $text .= ' · convênio #' . $this->insuranceId;
        }

        return $text;
    }
}
