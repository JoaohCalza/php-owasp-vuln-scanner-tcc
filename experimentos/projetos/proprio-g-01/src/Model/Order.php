<?php

declare(strict_types=1);

namespace Loja\Model;

use Loja\Support\Money;

/**
 * Pedido fechado. Agrega itens e guarda o endereço de entrega e o status.
 */
final class Order
{
    public const STATUS_PENDING = 'pendente';
    public const STATUS_PAID = 'pago';
    public const STATUS_SHIPPED = 'enviado';
    public const STATUS_DELIVERED = 'entregue';
    public const STATUS_CANCELLED = 'cancelado';

    public int $id;
    public int $customerId;
    public string $status;
    public int $subtotalCents;
    public int $shippingCents;
    public string $createdAt;
    public string $reference;

    /** @var array<int, array{product_id:int, name:string, quantity:int, unit_cents:int}> */
    public array $lines = [];

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        $o = new self();
        $o->id = (int) ($row['id'] ?? 0);
        $o->customerId = (int) ($row['customer_id'] ?? 0);
        $o->status = (string) ($row['status'] ?? self::STATUS_PENDING);
        $o->subtotalCents = (int) ($row['subtotal_cents'] ?? 0);
        $o->shippingCents = (int) ($row['shipping_cents'] ?? 0);
        $o->createdAt = (string) ($row['created_at'] ?? '');
        $o->reference = (string) ($row['reference'] ?? '');

        return $o;
    }

    public function subtotal(): Money
    {
        return Money::fromCents($this->subtotalCents);
    }

    public function shipping(): Money
    {
        return Money::fromCents($this->shippingCents);
    }

    public function total(): Money
    {
        return $this->subtotal()->add($this->shipping());
    }

    /** @return array<int, string> */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_PAID,
            self::STATUS_SHIPPED,
            self::STATUS_DELIVERED,
            self::STATUS_CANCELLED,
        ];
    }

    public function statusLabel(): string
    {
        return ucfirst($this->status);
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [self::STATUS_DELIVERED, self::STATUS_CANCELLED], true);
    }
}
