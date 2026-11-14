<?php

declare(strict_types=1);

namespace Clinica\Support;

final class Validator
{
    private array $data;

    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function required(string $field, string $label): self
    {
        if (trim((string) ($this->data[$field] ?? '')) === '') {
            $this->errors[$field] = $label . ' é obrigatório.';
        }

        return $this;
    }

    public function maxLength(string $field, int $max, string $label): self
    {
        if (mb_strlen((string) ($this->data[$field] ?? '')) > $max) {
            $this->errors[$field] = $label . ' deve ter no máximo ' . $max . ' caracteres.';
        }

        return $this;
    }

    public function email(string $field, string $label): self
    {
        $value = (string) ($this->data[$field] ?? '');
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$field] = $label . ' não é um e-mail válido.';
        }

        return $this;
    }

    public function date(string $field, string $label): self
    {
        $value = (string) ($this->data[$field] ?? '');
        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        if ($value !== '' && ($parsed === false || $parsed->format('Y-m-d') !== $value)) {
            $this->errors[$field] = $label . ' deve estar no formato AAAA-MM-DD.';
        }

        return $this;
    }

    public function time(string $field, string $label): self
    {
        $value = (string) ($this->data[$field] ?? '');
        if ($value !== '' && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) !== 1) {
            $this->errors[$field] = $label . ' deve estar no formato HH:MM.';
        }

        return $this;
    }

    public function cpf(string $field, string $label): self
    {
        $value = (string) ($this->data[$field] ?? '');
        if ($value !== '' && !Cpf::isValid($value)) {
            $this->errors[$field] = $label . ' inválido.';
        }

        return $this;
    }

    public function phone(string $field, string $label): self
    {
        $digits = preg_replace('/\D/', '', (string) ($this->data[$field] ?? '')) ?? '';
        if ($digits !== '' && (strlen($digits) < 10 || strlen($digits) > 11)) {
            $this->errors[$field] = $label . ' deve ter DDD e 8 ou 9 dígitos.';
        }

        return $this;
    }

    public function oneOf(string $field, array $allowed, string $label): self
    {
        $value = $this->data[$field] ?? null;
        if ($value !== null && $value !== '' && !in_array($value, $allowed, true)) {
            $this->errors[$field] = $label . ' possui um valor não permitido.';
        }

        return $this;
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        return $this->errors === [] ? null : (string) reset($this->errors);
    }
}
