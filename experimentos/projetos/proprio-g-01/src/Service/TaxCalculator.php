<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Support\Money;

/**
 * Cálculo simplificado de tributos por estado de destino, para exibição no resumo
 * do pedido. Os percentuais ficam num mapa fixo.
 */
final class TaxCalculator
{
    /** @var array<string, float> alíquota efetiva por UF (percentual) */
    private const RATES = [
        'AC' => 17.0, 'AL' => 18.0, 'AP' => 18.0, 'AM' => 18.0, 'BA' => 19.0,
        'CE' => 18.0, 'DF' => 18.0, 'ES' => 17.0, 'GO' => 17.0, 'MA' => 20.0,
        'MT' => 17.0, 'MS' => 17.0, 'MG' => 18.0, 'PA' => 19.0, 'PB' => 18.0,
        'PR' => 19.5, 'PE' => 18.0, 'PI' => 21.0, 'RJ' => 20.0, 'RN' => 18.0,
        'RS' => 17.0, 'RO' => 17.5, 'RR' => 17.0, 'SC' => 17.0, 'SP' => 18.0,
        'SE' => 19.0, 'TO' => 18.0,
    ];

    private const DEFAULT_RATE = 18.0;

    public function rateFor(string $state): float
    {
        return self::RATES[strtoupper($state)] ?? self::DEFAULT_RATE;
    }

    public function taxFor(Money $amount, string $state): Money
    {
        return $amount->percentage($this->rateFor($state));
    }

    /**
     * Decompõe um valor em base e tributo embutido, para fins de nota.
     *
     * @return array{base: Money, tax: Money}
     */
    public function breakdown(Money $gross, string $state): array
    {
        $rate = $this->rateFor($state);
        $taxCents = (int) round($gross->cents() * $rate / (100 + $rate));

        return [
            'base' => Money::fromCents($gross->cents() - $taxCents),
            'tax' => Money::fromCents($taxCents),
        ];
    }
}
