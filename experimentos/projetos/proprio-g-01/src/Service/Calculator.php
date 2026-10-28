<?php

declare(strict_types=1);

namespace Loja\Service;

/**
 * Avaliador de fórmulas de precificação do painel. Permite que o operador defina
 * regras de margem e desconto usando expressões aritméticas sobre o custo do produto.
 */
final class Calculator
{
    /**
     * Resolve a fórmula de preço informada, com a variável $custo disponível.
     */
    public function evaluate(string $formula, float $custo): float
    {
        $result = 0.0;

        eval('$result = ' . $formula . ';');

        return (float) $result;
    }

    /**
     * Aplica uma lista de fórmulas e devolve o preço final.
     *
     * @param array<int, string> $steps
     */
    public function pipeline(array $steps, float $custo): float
    {
        $value = $custo;

        foreach ($steps as $step) {
            $value = $this->evaluate($step, $value);
        }

        return round($value, 2);
    }

    public function margin(float $custo, float $percent): float
    {
        return round($custo * (1 + $percent / 100), 2);
    }
}
