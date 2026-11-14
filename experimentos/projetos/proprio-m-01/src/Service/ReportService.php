<?php

namespace Escola\Service;

use Escola\Repository\AttendanceRepository;
use Escola\Repository\ClassroomRepository;
use Escola\Repository\GradeRepository;

class ReportService
{
    public function __construct(
        private EnrollmentService $enrollments,
        private ClassroomRepository $classrooms,
        private GradeRepository $grades,
        private AttendanceRepository $attendance,
        private GradeService $gradeService
    ) {
    }

    public function enrollmentOverview(string $year): array
    {
        $summary = $this->enrollments->yearSummary($year);
        $summary['ano'] = $year;
        return $summary;
    }

    public function classOccupancy(int $year): array
    {
        return $this->classrooms->occupancy($year);
    }

    public function lowAttendance(int $year, float $minimum): array
    {
        return $this->attendance->belowMinimum($year, $minimum);
    }

    public function build(string $type, string $year, array $config): array
    {
        $numericYear = (int) $year;
        switch ($type) {
            case 'turmas':
                return ['turmas' => $this->classOccupancy($numericYear)];
            case 'frequencia':
                return ['frequencia' => $this->lowAttendance($numericYear, (float) ($config['frequencia_minima'] ?? 75))];
            default:
                return ['matriculas' => $this->enrollmentOverview($year)];
        }
    }
}
