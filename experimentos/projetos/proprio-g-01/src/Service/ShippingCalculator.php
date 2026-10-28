<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Support\Money;

/**
 * Cálculo de frete a partir da tabela de transportadoras (config/shipping.json),
 * do peso total do carrinho e da região de destino derivada do CEP.
 */
final class ShippingCalculator
{
    /** @var array<string, mixed> */
    private array $table;

    /** @param array<string, mixed> $table */
    public function __construct(array $table)
    {
        $this->table = $table;
    }

    public static function fromFile(string $path): self
    {
        $data = is_file($path)
            ? (array) json_decode((string) file_get_contents($path), true)
            : [];

        return new self($data);
    }

    /**
     * Calcula o custo de frete para uma transportadora e um CEP de destino.
     */
    public function quote(string $carrierCode, float $weightKg, string $destinationZip, Money $subtotal): Money
    {
        $carrier = $this->carrier($carrierCode);

        if ($carrier === null) {
            return Money::zero();
        }

        $freeAbove = (float) ($this->table['free_above'] ?? 0);
        if ($freeAbove > 0 && $subtotal->reais() >= $freeAbove && $carrierCode !== 'sedex') {
            return Money::zero();
        }

        $region = $this->regionFromZip($destinationZip);
        $factor = (float) ($this->table['regions'][$region]['factor'] ?? 1.0);

        $base = (float) ($carrier['base'] ?? 0);
        $perKg = (float) ($carrier['per_kg'] ?? 0);
        $cost = ($base + $perKg * max(0.5, $weightKg)) * $factor;

        return Money::fromReais(round($cost, 2));
    }

    public function estimatedDays(string $carrierCode, string $destinationZip): int
    {
        $carrier = $this->carrier($carrierCode);
        $region = $this->regionFromZip($destinationZip);
        $extra = $region === 'N' || $region === 'NE' ? 3 : 0;

        return (int) ($carrier['days'] ?? ($this->table['default_days'] ?? 7)) + $extra;
    }

    /** @return array<string, mixed>|null */
    private function carrier(string $code): ?array
    {
        foreach ((array) ($this->table['carriers'] ?? []) as $carrier) {
            if (($carrier['code'] ?? '') === $code) {
                return $carrier;
            }
        }

        return null;
    }

    /**
     * Mapeia o CEP para uma macrorregião usando o primeiro dígito.
     */
    public function regionFromZip(string $zip): string
    {
        $digits = preg_replace('/\D+/', '', $zip) ?? '';
        $first = $digits[0] ?? '9';

        return match (true) {
            $first === '0', $first === '1' => 'SE',
            $first === '2', $first === '3' => 'SE',
            $first === '4', $first === '5' => 'NE',
            $first === '6', $first === '7' => 'N',
            default => 'S',
        };
    }

    /** @return array<int, array{code:string, label:string, days:int}> */
    public function availableCarriers(): array
    {
        $out = [];
        foreach ((array) ($this->table['carriers'] ?? []) as $carrier) {
            $out[] = [
                'code' => (string) ($carrier['code'] ?? ''),
                'label' => (string) ($carrier['label'] ?? ''),
                'days' => (int) ($carrier['days'] ?? 0),
            ];
        }

        return $out;
    }
}
