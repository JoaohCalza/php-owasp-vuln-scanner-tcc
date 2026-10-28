<?php

declare(strict_types=1);

namespace Loja\Model;

use Loja\Support\Money;

/**
 * Produto do catálogo. É um objeto de valor hidratado a partir de uma linha do banco.
 */
final class Product
{
    public int $id;
    public string $sku;
    public string $name;
    public string $slug;
    public string $description;
    public int $priceCents;
    public int $categoryId;
    public int $stock;
    public float $weightKg;
    public bool $active;
    public ?string $image;

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        $p = new self();
        $p->id = (int) ($row['id'] ?? 0);
        $p->sku = (string) ($row['sku'] ?? '');
        $p->name = (string) ($row['name'] ?? '');
        $p->slug = (string) ($row['slug'] ?? '');
        $p->description = (string) ($row['description'] ?? '');
        $p->priceCents = (int) ($row['price_cents'] ?? 0);
        $p->categoryId = (int) ($row['category_id'] ?? 0);
        $p->stock = (int) ($row['stock'] ?? 0);
        $p->weightKg = (float) ($row['weight_kg'] ?? 0);
        $p->active = (bool) ($row['active'] ?? true);
        $p->image = isset($row['image']) ? (string) $row['image'] : null;

        return $p;
    }

    public function price(): Money
    {
        return Money::fromCents($this->priceCents);
    }

    public function inStock(): bool
    {
        return $this->stock > 0;
    }

    public function available(): bool
    {
        return $this->active && $this->inStock();
    }

    public function discountedPrice(float $percent): Money
    {
        $discount = $this->price()->percentage($percent);

        return $this->price()->subtract($discount);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'slug' => $this->slug,
            'price' => $this->price()->format(),
            'in_stock' => $this->inStock(),
        ];
    }
}
