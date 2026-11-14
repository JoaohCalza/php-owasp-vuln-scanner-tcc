<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Model\Cart;
use Loja\Model\Product;





final class OrderBuilder
{




    public function lines(Cart $cart, array $catalog): array
    {
        $lines = [];

        foreach ($cart->items() as $productId => $quantity) {
            if (!isset($catalog[$productId]) || $quantity <= 0) {
                continue;
            }

            $product = $catalog[$productId];
            $lines[] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'quantity' => $quantity,
                'unit_cents' => $product->priceCents,
            ];
        }

        return $lines;
    }




    public function subtotalCents(array $lines): int
    {
        $total = 0;

        foreach ($lines as $line) {
            $total += $line['quantity'] * $line['unit_cents'];
        }

        return $total;
    }







    public function stockIssues(Cart $cart, array $catalog): array
    {
        $issues = [];

        foreach ($cart->items() as $productId => $quantity) {
            if (isset($catalog[$productId]) && $catalog[$productId]->stock < $quantity) {
                $issues[] = sprintf('%s: apenas %d em estoque.', $catalog[$productId]->name, $catalog[$productId]->stock);
            }
        }

        return $issues;
    }
}
