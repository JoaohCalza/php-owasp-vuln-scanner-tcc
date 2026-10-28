<?php

declare(strict_types=1);

namespace Loja\Model;

/**
 * Assinante da newsletter.
 */
final class Subscriber
{
    public int $id;
    public string $email;
    public bool $confirmed;
    public string $createdAt;

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        $s = new self();
        $s->id = (int) ($row['id'] ?? 0);
        $s->email = (string) ($row['email'] ?? '');
        $s->confirmed = (bool) ($row['confirmed'] ?? false);
        $s->createdAt = (string) ($row['created_at'] ?? '');

        return $s;
    }

    public function maskedEmail(): string
    {
        [$user, $domain] = array_pad(explode('@', $this->email, 2), 2, '');
        $visible = mb_substr($user, 0, 2);

        return $visible . str_repeat('*', max(1, mb_strlen($user) - 2)) . '@' . $domain;
    }
}
