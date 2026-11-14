<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Support\Money;





final class CheckoutSummary
{
    private Money $subtotal;
    private Money $discount;
    private Money $shipping;
    private Money $tax;

    public function __construct(Money $subtotal, Money $discount, Money $shipping, Money $tax)
    {
        $this->subtotal = $subtotal;
        $this->discount = $discount;
        $this->shipping = $shipping;
        $this->tax = $tax;
    }

    public function total(): Money
    {
        $afterDiscount = $this->subtotal->subtract($this->discount);

        if ($afterDiscount->isNegative()) {
            $afterDiscount = Money::zero();
        }

        return $afterDiscount->add($this->shipping);
    }


    public function toDisplay(): array
    {
        return [
            'subtotal' => $this->subtotal->format(),
            'desconto' => $this->discount->isZero() ? '—' : '- ' . $this->discount->format(),
            'frete' => $this->shipping->isZero() ? 'Grátis' : $this->shipping->format(),
            'tributos' => $this->tax->format(),
            'total' => $this->total()->format(),
        ];
    }

    public function hasDiscount(): bool
    {
        return !$this->discount->isZero();
    }
}
