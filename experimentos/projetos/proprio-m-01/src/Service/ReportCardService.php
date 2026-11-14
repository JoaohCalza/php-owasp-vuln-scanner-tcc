<?php

namespace Escola\Service;

use Escola\Repository\AttendanceRepository;
use Escola\Repository\ClassroomRepository;
use Escola\Repository\GradeRepository;
use Escola\Repository\StudentRepository;
use Escola\Support\Cipher;

class ReportCardService
{
    public function __construct(
        private StudentRepository $students,
        private ClassroomRepository $classrooms,
        private GradeRepository $grades,
        private AttendanceRepository $attendance,
        private GradeService $gradeService,
        private Cipher $cipher,
        private float $minimumAttendance = 75.0
    ) {
    }

    public function build(int $studentId, int $year): ?array
    {
        $student = $this->students->find($studentId);
        if ($student === null) {
            return null;
        }

        $classroom = $student['turma_id'] ? $this->classrooms->find((int) $student['turma_id']) : null;
        $absences = $this->attendance->absencesBySubject($studentId, $year);
        $subjects = [];

        foreach ($this->grades->forStudent($studentId, $year) as $row) {
            $id = (int) $row['disciplina_id'];
            $subjects[$id] ??= ['disciplina' => $row['disciplina'], 'notas' => []];
            $grade = $row['nota'] === null ? null : (float) $row['nota'];
            $recovery = $row['recuperacao'] === null ? null : (float) $row['recuperacao'];
            $subjects[$id]['notas'][(int) $row['bimestre']] = $this->gradeService->finalGrade($grade, $recovery);
        }

        $lines = [];
        foreach ($subjects as $id => $subject) {
            $average = $this->gradeService->yearAverage($subject['notas']);
            $classes = $absences[$id]['aulas'] ?? 0;
            $missed = $absences[$id]['faltas'] ?? 0;
            $frequency = $classes > 0 ? round(100 * ($classes - $missed) / $classes, 1) : 100.0;
            $situation = $this->gradeService->situation($average);
            if ($frequency < $this->minimumAttendance) {
                $situation = 'reprovado';
            }
            $lines[] = $subject + [
                'media' => $average,
                'faltas' => $missed,
                'frequencia' => $frequency,
                'situacao' => $situation,
            ];
        }

        $totals = $this->attendance->totalsForStudent($studentId, $year);
        $averages = array_filter(array_column($lines, 'media'), fn ($value) => $value !== null);

        return [
            'aluno' => $student,
            'turma' => $classroom,
            'ano' => $year,
            'disciplinas' => $lines,
            'media_geral' => $averages === [] ? null : round(array_sum($averages) / count($averages), 1),
            'frequencia_geral' => $totals['aulas'] > 0 ? round(100 * ($totals['aulas'] - $totals['faltas']) / $totals['aulas'], 1) : 100.0,
            'observacoes' => [],
            'codigo_verificacao' => $this->cipher->verificationCode($student['matricula'] . '|' . $year),
        ];
    }
}
