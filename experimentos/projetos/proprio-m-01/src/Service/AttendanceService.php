<?php

namespace Escola\Service;

use Escola\Repository\AttendanceRepository;

class AttendanceService
{
    public const CODES = ['P', 'F', 'J', 'A'];

    public function __construct(private AttendanceRepository $attendance)
    {
    }

    public function recentAbsences(string $days): array
    {
        $period = (int) $days;
        if ($period < 1 || $period > 90) {
            $period = 7;
        }
        return $this->attendance->recentAbsences($period);
    }

    public function percentage(int $classes, int $absences): float
    {
        if ($classes === 0) {
            return 100.0;
        }
        return round(100 * ($classes - $absences) / $classes, 1);
    }
}
