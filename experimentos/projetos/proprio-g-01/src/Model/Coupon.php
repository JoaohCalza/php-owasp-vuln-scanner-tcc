<?php

declare(strict_types=1);

namespace Loja\Model;

/**
 * Representa um cupom de desconto aplicável ao carrinho.
 */
final class Coupon
{
    public const TYPE_PERCENT = 'percent';
    public const TYPE_FIXED = 'fixed';

    public string $code;
    public string $type;
    public float $value;
    public float $minimum;

    public function __construct(string $code, string $type, float $value, float $minimum = 0.0)
    {
        $this->code = strtoupper($code);
        $this->type = $type;
        $this->value = $value;
        $this->minimum = $minimum;
    }

    public function appliesTo(float $subtotal): bool
    {
        return $subtotal >= $this->minimum;
    }

    public function isPercent(): bool
    {
        return $this->type === self::TYPE_PERCENT;
    }

    public function label(): string
    {
        return $this->isPercent()
            ? sprintf('%s: %d%% de desconto', $this->code, (int) $this->value)
            : sprintf('%s: R$ %s de desconto', $this->code, number_format($this->value, 2, ',', '.'));
    }
}
