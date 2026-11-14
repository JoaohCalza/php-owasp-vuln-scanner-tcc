<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Model\Category;
use Loja\Model\Product;
use Loja\Repository\CategoryRepository;
use Loja\Repository\ProductRepository;





final class CatalogService
{
    private ProductRepository $products;
    private CategoryRepository $categories;

    public function __construct(ProductRepository $products, CategoryRepository $categories)
    {
        $this->products = $products;
        $this->categories = $categories;
    }




    public function page(string $sort, int $page, int $perPage): array
    {
        $total = $this->products->countActive();
        $pages = max(1, (int) ceil($total / max(1, $perPage)));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        return [
            'items' => $this->products->listActive($sort, $perPage, $offset),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ];
    }




    public function menu(): array
    {
        return Category::tree($this->categories->listActive());
    }







    public function priceFacets(array $products): array
    {
        $facets = [
            'ate-50' => 0,
            '50-150' => 0,
            '150-300' => 0,
            'acima-300' => 0,
        ];

        foreach ($products as $product) {
            $reais = $product->price()->reais();
            $bucket = match (true) {
                $reais <= 50 => 'ate-50',
                $reais <= 150 => '50-150',
                $reais <= 300 => '150-300',
                default => 'acima-300',
            };
            $facets[$bucket]++;
        }

        return $facets;
    }





    public function onlyAvailable(array $products): array
    {
        return array_values(array_filter($products, static fn (Product $p) => $p->available()));
    }
}
