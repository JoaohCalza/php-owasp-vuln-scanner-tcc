<?php

namespace Escola\Service;

use Escola\Repository\GradeRepository;
use Escola\Repository\SubjectRepository;

class GradeService
{
    public function __construct(
        private GradeRepository $grades,
        private SubjectRepository $subjects,
        private float $passing = 6.0,
        private float $recoveryFloor = 4.0
    ) {
    }

    public function classSheet(int $classId, int $subjectId, int $term, string $order): array
    {
        $orderBy = 'a.nome';
        if ($order !== '') {
            $orderBy = $order;
        }
        $rows = $this->grades->sheet($classId, $subjectId, $term, $orderBy);

        foreach ($rows as &$row) {
            $row['nota'] = $row['nota'] === null ? null : (float) $row['nota'];
            $row['recuperacao'] = $row['recuperacao'] === null ? null : (float) $row['recuperacao'];
            $row['final'] = $this->finalGrade($row['nota'], $row['recuperacao']);
            $row['situacao'] = $this->situation($row['final']);
        }
        unset($row);

        return $rows;
    }

    public function record(int $subjectId, int $term, array $grades, array $recoveries): array
    {
        $saved = 0;
        $errors = [];
        foreach ($grades as $studentId => $raw) {
            $grade = parse_grade((string) $raw);
            $recovery = parse_grade((string) ($recoveries[$studentId] ?? ''));
            if ($grade === null && trim((string) $raw) !== '') {
                $errors[] = (int) $studentId;
                continue;
            }
            $this->grades->save((int) $studentId, $subjectId, $term, $grade, $recovery);
            $saved++;
        }
        return ['salvas' => $saved, 'erros' => $errors];
    }

    public function finalGrade(?float $grade, ?float $recovery): ?float
    {
        if ($grade === null) {
            return $recovery;
        }
        if ($recovery === null) {
            return $grade;
        }
        return max($grade, $recovery);
    }

    public function situation(?float $grade): string
    {
        if ($grade === null) {
            return 'pendente';
        }
        if ($grade >= $this->passing) {
            return 'aprovado';
        }
        return $grade >= $this->recoveryFloor ? 'recuperacao' : 'reprovado';
    }

    public function yearAverage(array $termGrades): ?float
    {
        $values = array_filter($termGrades, fn ($value) => $value !== null);
        if ($values === []) {
            return null;
        }
        return round(array_sum($values) / count($values), 1);
    }

    public function subjectsFor(?array $user): array
    {
        if ($user !== null && $user['perfil'] === 'professor') {
            return $this->subjects->forTeacher((int) $user['id']);
        }
        return $this->subjects->all();
    }
}
