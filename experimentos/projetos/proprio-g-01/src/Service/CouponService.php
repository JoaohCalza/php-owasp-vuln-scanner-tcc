<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Support\Money;

/**
 * Regras de cupons de desconto. Os cupons são definidos num mapa fixo; o código
 * informado pelo cliente é sempre resolvido contra esse mapa, nunca interpretado.
 */
final class CouponService
{
    /** @var array<string, array{type:string, value:float, min:float}> */
    private const COUPONS = [
        'BEMVINDO10' => ['type' => 'percent', 'value' => 10.0, 'min' => 0.0],
        'FRETE20' => ['type' => 'fixed', 'value' => 20.0, 'min' => 150.0],
        'LOJA50' => ['type' => 'fixed', 'value' => 50.0, 'min' => 400.0],
        'BLACK25' => ['type' => 'percent', 'value' => 25.0, 'min' => 200.0],
    ];

    public function isValid(string $code): bool
    {
        return isset(self::COUPONS[strtoupper(trim($code))]);
    }

    /**
     * Calcula o desconto aplicável ao subtotal para o código informado.
     */
    public function discountFor(string $code, Money $subtotal): Money
    {
        $coupon = self::COUPONS[strtoupper(trim($code))] ?? null;

        if ($coupon === null || $subtotal->reais() < $coupon['min']) {
            return Money::zero();
        }

        if ($coupon['type'] === 'percent') {
            return $subtotal->percentage($coupon['value']);
        }

        return Money::fromReais($coupon['value']);
    }

    public function describe(string $code): string
    {
        $coupon = self::COUPONS[strtoupper(trim($code))] ?? null;

        if ($coupon === null) {
            return 'Cupom inválido.';
        }

        if ($coupon['type'] === 'percent') {
            return sprintf('%d%% de desconto', (int) $coupon['value']);
        }

        return sprintf('R$ %s de desconto', number_format($coupon['value'], 2, ',', '.'));
    }

    /** @return array<int, string> */
    public function available(): array
    {
        return array_keys(self::COUPONS);
    }
}
