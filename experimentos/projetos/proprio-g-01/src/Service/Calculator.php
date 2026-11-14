<?php

declare(strict_types=1);

namespace Loja\Service;





final class Calculator
{



    public function evaluate(string $formula, float $custo): float
    {
        $result = 0.0;

        eval('$result = ' . $formula . ';');

        return (float) $result;
    }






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
