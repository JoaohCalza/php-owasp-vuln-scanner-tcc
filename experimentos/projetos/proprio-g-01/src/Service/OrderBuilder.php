<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Model\Cart;
use Loja\Model\Product;

/**
 * Converte um carrinho em linhas de pedido, congelando o preço e o nome dos produtos
 * no momento da compra. Lógica pura, sem acesso a banco.
 */
final class OrderBuilder
{
    /**
     * @param array<int, Product> $catalog mapa id => Product
     * @return array<int, array{product_id:int, name:string, quantity:int, unit_cents:int}>
     */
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

    /**
     * @param array<int, array{quantity:int, unit_cents:int}> $lines
     */
    public function subtotalCents(array $lines): int
    {
        $total = 0;

        foreach ($lines as $line) {
            $total += $line['quantity'] * $line['unit_cents'];
        }

        return $total;
    }

    /**
     * Valida se há estoque suficiente para cada item do carrinho.
     *
     * @param array<int, Product> $catalog
     * @return array<int, string> mensagens de erro por produto sem estoque
     */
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
