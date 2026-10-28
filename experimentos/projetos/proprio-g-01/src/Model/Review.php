<?php

declare(strict_types=1);

namespace Loja\Model;

/**
 * Avaliação de um produto feita por um cliente.
 */
final class Review
{
    public int $id;
    public int $productId;
    public int $customerId;
    public string $author;
    public int $rating;
    public string $comment;
    public bool $approved;
    public string $createdAt;

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        $r = new self();
        $r->id = (int) ($row['id'] ?? 0);
        $r->productId = (int) ($row['product_id'] ?? 0);
        $r->customerId = (int) ($row['customer_id'] ?? 0);
        $r->author = (string) ($row['author'] ?? 'Anônimo');
        $r->rating = max(1, min(5, (int) ($row['rating'] ?? 5)));
        $r->comment = (string) ($row['comment'] ?? '');
        $r->approved = (bool) ($row['approved'] ?? false);
        $r->createdAt = (string) ($row['created_at'] ?? '');

        return $r;
    }

    public function stars(): string
    {
        return str_repeat('★', $this->rating) . str_repeat('☆', 5 - $this->rating);
    }
}
