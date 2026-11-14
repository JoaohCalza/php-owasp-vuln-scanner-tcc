<?php

namespace Escola\Service;

use Escola\Repository\ClassroomRepository;
use Escola\Repository\GuardianRepository;
use Escola\Repository\StudentRepository;

class StudentService
{
    public const SITUATIONS = ['ativo', 'transferido', 'evadido', 'concluinte'];

    public function __construct(
        private StudentRepository $students,
        private ClassroomRepository $classrooms,
        private GuardianRepository $guardians
    ) {
    }

    public function search(string $term, int $classId, string $situation): array
    {
        $criteria = ['nome' => trim($term)];
        if ($classId > 0) {
            $criteria['turma_id'] = $classId;
        }
        if (in_array($situation, self::SITUATIONS, true)) {
            $criteria['situacao'] = $situation;
        }
        return $this->students->search($criteria);
    }

    public function profile(int $id): ?array
    {
        $student = $this->students->find($id);
        if ($student === null) {
            return null;
        }
        $student['responsaveis'] = $this->guardians->byStudent($id);
        $student['idade'] = $this->age($student['data_nascimento']);
        return $student;
    }

    public function age(?string $birthDate): ?int
    {
        if ($birthDate === null || $birthDate === '') {
            return null;
        }
        try {
            return (new \DateTimeImmutable($birthDate))->diff(new \DateTimeImmutable('today'))->y;
        } catch (\Exception $error) {
            return null;
        }
    }

    public function paginate(array $rows, int $page, int $perPage): array
    {
        $total = count($rows);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        return [
            'itens' => array_slice($rows, ($page - 1) * $perPage, $perPage),
            'pagina' => $page,
            'paginas' => $pages,
            'total' => $total,
        ];
    }
}
