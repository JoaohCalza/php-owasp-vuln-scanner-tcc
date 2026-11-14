<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Entity\Exam;
use Clinica\Infra\Filesystem;
use Clinica\Infra\Storage\DocumentStorage;
use Clinica\Repository\ExamRepository;
use DomainException;

final class ExamService
{
    private const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'dcm'];

    private ExamRepository $exams;

    private DocumentStorage $storage;

    private Filesystem $files;

    public function __construct(ExamRepository $exams, DocumentStorage $storage, Filesystem $files)
    {
        $this->exams = $exams;
        $this->storage = $storage;
        $this->files = $files;
    }

    public function get(int $id): Exam
    {
        $exam = $this->exams->find($id);
        if ($exam === null) {
            throw new DomainException('Exame não encontrado.');
        }

        return $exam;
    }

    public function byStatus(string $status, int $limit = 50): array
    {
        if (!in_array($status, Exam::STATUSES, true)) {
            $status = 'solicitado';
        }

        return $this->exams->listByStatus($status, max(1, min($limit, 200)));
    }

    public function search(string $term): array
    {
        return mb_strlen($term) < 3 ? [] : $this->exams->search($term, 50);
    }

    public function sendReport(int $examId, string $fileName): void
    {
        $exam = $this->get($examId);

        $path = $this->storage->locate($exam->folder(), $fileName);

        $this->files->stream($path, $this->files->mimeOf($fileName), $fileName);
    }

    public function image(int $examId, string $fileName): ?array
    {
        $exam = $this->get($examId);
        $content = $this->storage->readInside($exam->folder() . '/imagens', $fileName);

        if ($content === null) {
            return null;
        }

        return ['conteudo' => $content, 'mime' => $this->files->mimeOf($fileName)];
    }

    public function attachReport(int $examId, array $upload): string
    {
        $exam = $this->get($examId);
        $extension = strtolower(pathinfo((string) $upload['name'], PATHINFO_EXTENSION));

        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new DomainException('Formato de laudo não aceito.');
        }

        if ((int) $upload['size'] > 25 * 1024 * 1024) {
            throw new DomainException('O arquivo excede o limite de 25 MB.');
        }

        $stored = $this->storage->storeUploaded($exam->folder(), (string) $upload['tmp_name'], $extension);
        $this->exams->attachReport($examId, $stored);

        return $stored;
    }

    public function filesOf(int $examId): array
    {
        $exam = $this->get($examId);

        return $this->storage->listFolder($exam->folder());
    }

    public function averageTurnaround(): float
    {
        return $this->exams->averageTurnaround();
    }
}
