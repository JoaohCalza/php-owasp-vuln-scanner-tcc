<?php

declare(strict_types=1);

namespace Clinica\Controller;

use Clinica\Infra\View;
use Clinica\Service\BillingRuleService;
use Clinica\Service\BillingService;
use DomainException;
use RuntimeException;

final class BillingController
{
    private BillingService $billing;

    private BillingRuleService $rules;

    private View $view;

    public function __construct(BillingService $billing, BillingRuleService $rules, View $view)
    {
        $this->billing = $billing;
        $this->rules = $rules;
        $this->view = $view;
    }

    public function simulate(array $input): array
    {
        $formula = trim((string) ($input['formula'] ?? ''));
        if ($formula === '') {
            return ['ok' => false, 'erro' => 'Informe a fórmula da regra.'];
        }

        try {
            $result = $this->rules->simulate($formula, $input);
        } catch (RuntimeException $error) {
            return ['ok' => false, 'erro' => $error->getMessage()];
        }

        return ['ok' => true] + $result;
    }

    public function saveRule(array $input): array
    {
        try {
            $id = $this->rules->save(
                (int) ($input['convenio_id'] ?? 0),
                (string) ($input['descricao'] ?? ''),
                (string) ($input['formula'] ?? '')
            );
        } catch (DomainException $error) {
            return ['ok' => false, 'erro' => $error->getMessage()];
        }

        return ['ok' => true, 'id' => $id];
    }

    public function rulesOf(int $insuranceId): array
    {
        return $insuranceId > 0 ? $this->rules->rulesOf($insuranceId) : [];
    }

    public function variables(): array
    {
        return $this->rules->variables();
    }

    public function insuranceOptions(): array
    {
        return $this->billing->insuranceOptions();
    }

    public function registerGloss(int $invoiceId, string $amount, string $reason): array
    {
        $cents = (int) round((float) str_replace(',', '.', $amount) * 100);

        try {
            $this->billing->registerGloss($invoiceId, $cents, $reason);
        } catch (DomainException $error) {
            return ['ok' => false, 'erro' => $error->getMessage()];
        }

        return ['ok' => true];
    }
}
