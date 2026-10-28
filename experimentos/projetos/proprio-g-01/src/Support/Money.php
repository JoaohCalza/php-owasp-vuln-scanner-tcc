<?php

declare(strict_types=1);

namespace Loja\Support;

/**
 * Valores monetários em centavos para evitar erros de ponto flutuante.
 * Toda a loja trabalha com inteiros internamente e formata só na exibição.
 */
final class Money
{
    private int $cents;

    public function __construct(int $cents)
    {
        $this->cents = $cents;
    }

    public static function fromReais(float $reais): self
    {
        return new self((int) round($reais * 100));
    }

    public static function fromCents(int $cents): self
    {
        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function cents(): int
    {
        return $this->cents;
    }

    public function reais(): float
    {
        return $this->cents / 100;
    }

    public function add(Money $other): self
    {
        return new self($this->cents + $other->cents);
    }

    public function subtract(Money $other): self
    {
        return new self($this->cents - $other->cents);
    }

    public function multiply(int $factor): self
    {
        return new self($this->cents * $factor);
    }

    public function percentage(float $percent): self
    {
        return new self((int) round($this->cents * $percent / 100));
    }

    public function isNegative(): bool
    {
        return $this->cents < 0;
    }

    public function isZero(): bool
    {
        return $this->cents === 0;
    }

    public function format(): string
    {
        $value = number_format($this->reais(), 2, ',', '.');

        return 'R$ ' . $value;
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
