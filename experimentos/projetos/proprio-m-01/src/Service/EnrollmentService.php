<?php

namespace Escola\Service;

use Escola\Repository\ClassroomRepository;
use Escola\Repository\EnrollmentRepository;
use Escola\Repository\StudentRepository;
use RuntimeException;

class EnrollmentService
{
    private const MAX_UPLOAD = 5242880;

    public function __construct(
        private EnrollmentRepository $enrollments,
        private ClassroomRepository $classrooms,
        private StudentRepository $students,
        private string $uploadDir
    ) {
    }

    public function enroll(int $studentId, int $classId, int $year): int
    {
        if ($this->students->find($studentId) === null) {
            throw new RuntimeException('Aluno não encontrado.');
        }
        if ($this->enrollments->activeFor($studentId, $year) !== null) {
            throw new RuntimeException('O aluno já possui matrícula ativa neste ano letivo.');
        }
        if (!$this->classrooms->hasVacancy($classId)) {
            throw new RuntimeException('A turma escolhida não tem vagas disponíveis.');
        }
        $id = $this->enrollments->create($studentId, $classId, $year);
        $this->students->changeStatus($studentId, 'ativo');
        return $id;
    }

    public function yearSummary(string $year): array
    {
        $byStatus = [];
        foreach (EnrollmentRepository::STATUSES as $status) {
            $byStatus[$status] = $this->enrollments->countByStatus($year, $status);
        }
        $total = array_sum($byStatus);
        $dropouts = $byStatus['cancelada'] + $byStatus['trancada'];
        return [
            'por_status' => $byStatus,
            'total' => $total,
            'evasao' => $total > 0 ? round(100 * $dropouts / $total, 1) : 0.0,
        ];
    }

    public function attachDocument(int $enrollmentId, string $category, array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Falha no envio do arquivo.');
        }
        if (($file['size'] ?? 0) > self::MAX_UPLOAD) {
            throw new RuntimeException('O arquivo excede o limite de 5 MB.');
        }
        if ($this->enrollments->find($enrollmentId) === null) {
            throw new RuntimeException('Matrícula não encontrada.');
        }

        $target = $this->uploadDir . '/' . $category . '-' . $enrollmentId . '.pdf';
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new RuntimeException('Não foi possível salvar o documento.');
        }

        $this->enrollments->addDocument($enrollmentId, $category, $target, (string) ($file['name'] ?? ''));
        return $target;
    }

    public function page(int $year, int $page, int $perPage): array
    {
        $total = $this->enrollments->countByYear($year);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        return [
            'itens' => $this->enrollments->listByYear($year, $perPage, ($page - 1) * $perPage),
            'pagina' => $page,
            'paginas' => $pages,
            'total' => $total,
        ];
    }
}
