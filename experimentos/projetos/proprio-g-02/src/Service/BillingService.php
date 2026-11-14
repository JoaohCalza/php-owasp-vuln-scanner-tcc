<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Entity\Invoice;
use Clinica\Repository\InsuranceRepository;
use Clinica\Repository\InvoiceRepository;
use DomainException;

final class BillingService
{
    private InvoiceRepository $invoices;

    private InsuranceRepository $insurances;

    public function __construct(InvoiceRepository $invoices, InsuranceRepository $insurances)
    {
        $this->invoices = $invoices;
        $this->insurances = $insurances;
    }

    public function invoicesFor(string $competence, ?int $insuranceId): array
    {
        $competence = trim($competence);

        return $this->invoices->byCompetence($competence, $insuranceId);
    }

    public function summarize(array $invoices): array
    {
        $summary = ['guias' => 0, 'bruto' => 0, 'glosa' => 0, 'liquido' => 0, 'por_situacao' => []];

        foreach ($invoices as $invoice) {
            if (!$invoice instanceof Invoice) {
                continue;
            }
            $summary['guias']++;
            $summary['bruto'] += $invoice->amountCents;
            $summary['glosa'] += $invoice->glossCents;
            $summary['liquido'] += $invoice->netCents();
            $summary['por_situacao'][$invoice->status] = ($summary['por_situacao'][$invoice->status] ?? 0) + 1;
        }

        $summary['taxa_glosa'] = $summary['bruto'] > 0 ? round($summary['glosa'] / $summary['bruto'] * 100, 2) : 0.0;

        return $summary;
    }

    public function issue(int $appointmentId, int $patientId, int $insuranceId, string $tussCode): int
    {
        $price = $this->insurances->priceFor($insuranceId, $tussCode);
        if ($price === null) {
            throw new DomainException('Procedimento sem preço cadastrado para este convênio.');
        }

        return $this->invoices->create([
            'numero' => $this->invoices->nextNumber(),
            'convenio_id' => $insuranceId,
            'paciente_id' => $patientId,
            'agendamento_id' => $appointmentId,
            'competencia' => date('Y-m'),
            'valor_centavos' => $price,
        ]);
    }

    public function registerGloss(int $invoiceId, int $glossCents, string $reason): void
    {
        $invoice = $this->invoices->find($invoiceId);
        if ($invoice === null) {
            throw new DomainException('Guia não encontrada.');
        }

        if ($glossCents < 0 || $glossCents > $invoice->amountCents) {
            throw new DomainException('Valor de glosa fora do intervalo da guia.');
        }

        $this->invoices->registerGloss($invoiceId, $glossCents, mb_substr($reason, 0, 255));
    }

    public function insuranceOptions(): array
    {
        $options = [];
        foreach ($this->insurances->active() as $row) {
            $options[(int) $row['id']] = $row['nome'];
        }

        return $options;
    }

    public function competences(int $months = 12): array
    {
        $list = [];
        $cursor = new \DateTimeImmutable('first day of this month');
        for ($index = 0; $index < $months; $index++) {
            $list[$cursor->format('Y-m')] = $cursor->format('m/Y');
            $cursor = $cursor->modify('-1 month');
        }

        return $list;
    }
}
