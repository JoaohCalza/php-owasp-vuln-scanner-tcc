<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Model\Review;
use Loja\Repository\ReviewRepository;

/**
 * Regras das avaliações de produto: listagem ordenada para a vitrine, cálculo da nota
 * média e envio de novas avaliações para a fila de moderação.
 */
final class ReviewService
{
    private ReviewRepository $reviews;

    public function __construct(ReviewRepository $reviews)
    {
        $this->reviews = $reviews;
    }

    /**
     * Devolve as avaliações de um produto na ordem escolhida na vitrine.
     *
     * @return array<int, Review>
     */
    public function forProduct(int $productId, string $sort): array
    {
        return $this->reviews->listForProduct($productId, $sort);
    }

    /**
     * @return array{average: float, total: int}
     */
    public function summary(int $productId): array
    {
        return [
            'average' => $this->reviews->averageRating($productId),
            'total' => $this->reviews->countForProduct($productId),
        ];
    }

    /** @param array<string, mixed> $data */
    public function submit(int $productId, int $customerId, array $data): int
    {
        return $this->reviews->insert([
            'product_id' => $productId,
            'customer_id' => $customerId,
            'author' => (string) ($data['author'] ?? 'Anônimo'),
            'rating' => max(1, min(5, (int) ($data['rating'] ?? 5))),
            'comment' => (string) ($data['comment'] ?? ''),
        ]);
    }
}
