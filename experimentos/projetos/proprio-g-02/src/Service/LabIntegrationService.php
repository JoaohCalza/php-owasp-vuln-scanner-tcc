<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Infra\Lab\LabClient;
use Clinica\Infra\Lab\ResultInbox;
use Clinica\Infra\Logger;
use Clinica\Repository\ExamRepository;
use DomainException;
use RuntimeException;

final class LabIntegrationService
{
    private const STATUS_MAP = [
        'RECEBIDO' => 'coletado',
        'EM_PROCESSAMENTO' => 'em_analise',
        'CONCLUIDO' => 'liberado',
        'CANCELADO' => 'cancelado',
    ];

    private LabClient $client;

    private ResultInbox $inbox;

    private ExamRepository $exams;

    private Logger $logger;

    public function __construct(LabClient $client, ResultInbox $inbox, ExamRepository $exams, Logger $logger)
    {
        $this->client = $client;
        $this->inbox = $inbox;
        $this->exams = $exams;
        $this->logger = $logger;
    }

    public function statusMessage(string $protocol): string
    {
        $exam = $this->exams->findByProtocol($protocol);

        if ($exam === null) {
            return 'O protocolo <strong>' . $protocol . '</strong> não pertence a nenhum exame desta clínica.';
        }

        try {
            $response = $this->client->orderStatus($protocol);
        } catch (RuntimeException $error) {
            $this->logger->warning('Consulta ao laboratório falhou', ['protocolo' => $exam->labProtocol]);

            return 'Laboratório indisponível. Situação local: ' . e($exam->status) . '.';
        }

        $remote = (string) ($response['dados']['situacao'] ?? '');
        $local = self::STATUS_MAP[$remote] ?? $exam->status;

        if ($local !== $exam->status) {
            $this->exams->updateStatusByProtocol((string) $exam->labProtocol, $local);
        }

        return 'Exame ' . e($exam->description) . ': ' . e($local) . '.';
    }

    public function receive(array $payload): array
    {
        $protocol = (string) ($payload['protocolo'] ?? '');
        $fileName = (string) ($payload['arquivo'] ?? '');
        $content = base64_decode((string) ($payload['conteudo'] ?? ''), true);

        if ($protocol === '' || $fileName === '' || $content === false) {
            throw new DomainException('Payload incompleto.');
        }

        $exam = $this->exams->findByProtocol($protocol);
        if ($exam === null) {
            $this->logger->warning('Resultado recebido para protocolo desconhecido', ['tamanho' => strlen($content)]);
        }

        $stored = $this->inbox->save($fileName, $content);

        if ($exam !== null) {
            $this->exams->updateStatusByProtocol($protocol, 'liberado');
        }

        return ['armazenado' => basename($stored), 'exame' => $exam === null ? null : $exam->id];
    }

    public function syncPending(): array
    {
        $updated = 0;
        $failures = 0;

        foreach ($this->exams->pendingWithLab() as $row) {
            try {
                $response = $this->client->orderStatus((string) $row['protocolo_lab']);
                $local = self::STATUS_MAP[(string) ($response['dados']['situacao'] ?? '')] ?? null;
                if ($local !== null) {
                    $updated += $this->exams->updateStatusByProtocol((string) $row['protocolo_lab'], $local);
                }
            } catch (RuntimeException $error) {
                $failures++;
            }
        }

        return ['atualizados' => $updated, 'falhas' => $failures];
    }

    public function pendingFiles(): array
    {
        return $this->inbox->pending();
    }
}
