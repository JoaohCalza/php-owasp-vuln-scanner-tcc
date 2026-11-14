<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Model\Review;
use Loja\Repository\ReviewRepository;





final class ReviewService
{
    private ReviewRepository $reviews;

    public function __construct(ReviewRepository $reviews)
    {
        $this->reviews = $reviews;
    }






    public function forProduct(int $productId, string $sort): array
    {
        return $this->reviews->listForProduct($productId, $sort);
    }




    public function summary(int $productId): array
    {
        return [
            'average' => $this->reviews->averageRating($productId),
            'total' => $this->reviews->countForProduct($productId),
        ];
    }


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
