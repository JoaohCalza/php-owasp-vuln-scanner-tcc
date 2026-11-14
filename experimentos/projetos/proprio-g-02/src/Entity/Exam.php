<?php

declare(strict_types=1);

namespace Clinica\Entity;

final class Exam
{
    public const STATUSES = ['solicitado', 'coletado', 'em_analise', 'liberado', 'cancelado'];

    public int $id;

    public int $patientId;

    public string $code;

    public string $description;

    public string $status;

    public ?string $labProtocol;

    public ?string $reportFile;

    public string $requestedAt;

    public ?string $releasedAt;

    public static function fromRow(array $row): self
    {
        $exam = new self();
        $exam->id = (int) $row['id'];
        $exam->patientId = (int) $row['paciente_id'];
        $exam->code = (string) $row['codigo_tuss'];
        $exam->description = (string) $row['descricao'];
        $exam->status = (string) $row['situacao'];
        $exam->labProtocol = $row['protocolo_lab'] ?? null;
        $exam->reportFile = $row['arquivo_laudo'] ?? null;
        $exam->requestedAt = (string) $row['solicitado_em'];
        $exam->releasedAt = $row['liberado_em'] ?? null;

        return $exam;
    }

    public function isReleased(): bool
    {
        return $this->status === 'liberado' && $this->reportFile !== null;
    }

    public function folder(): string
    {
        return 'paciente_' . $this->patientId . '/exame_' . $this->id;
    }
}
