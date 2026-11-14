<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Repository\InsuranceRepository;
use Clinica\Support\FormulaEvaluator;
use DomainException;

final class BillingRuleService
{
    private const VARIABLES = ['valor_base', 'porte', 'filme', 'coparticipacao', 'urgencia'];

    private InsuranceRepository $insurances;

    private FormulaEvaluator $evaluator;

    public function __construct(InsuranceRepository $insurances, ?FormulaEvaluator $evaluator = null)
    {
        $this->insurances = $insurances;
        $this->evaluator = $evaluator ?? new FormulaEvaluator();
    }

    public function simulate(string $formula, array $values): array
    {
        $variables = [];
        foreach (self::VARIABLES as $name) {
            $variables[$name] = (float) str_replace(',', '.', (string) ($values[$name] ?? '0'));
        }

        $result = $this->evaluator->with($variables)->evaluate($formula);

        return [
            'formula' => $formula,
            'variaveis' => $variables,
            'resultado' => $result,
            'diferenca' => round($result - $variables['valor_base'], 2),
        ];
    }

    public function rulesOf(int $insuranceId): array
    {
        return $this->insurances->billingRules($insuranceId);
    }

    public function save(int $insuranceId, string $description, string $formula): int
    {
        if (trim($description) === '') {
            throw new DomainException('Descreva a regra.');
        }

        $unknown = array_diff($this->evaluator->variablesIn($formula), self::VARIABLES);
        if ($unknown !== []) {
            throw new DomainException('Variáveis desconhecidas: ' . implode(', ', $unknown));
        }

        return $this->insurances->saveRule($insuranceId, $description, $formula);
    }

    public function variables(): array
    {
        return self::VARIABLES;
    }
}
