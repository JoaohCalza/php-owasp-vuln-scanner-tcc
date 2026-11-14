<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Model\Product;
use Loja\Repository\ProductRepository;





final class WishlistService
{
    private ProductRepository $products;

    public function __construct(ProductRepository $products)
    {
        $this->products = $products;
    }





    public function toggle(array $current, int $productId): array
    {
        $index = array_search($productId, $current, true);

        if ($index === false) {
            $current[] = $productId;
        } else {
            unset($current[$index]);
        }

        return array_values($current);
    }





    public function hydrate(array $ids): array
    {
        $products = [];

        foreach ($ids as $id) {
            $product = $this->products->findBySku((string) $id);
            if ($product !== null) {
                $products[] = $product;
            }
        }

        return $products;
    }


    public function count(array $ids): int
    {
        return count(array_unique($ids));
    }
}
