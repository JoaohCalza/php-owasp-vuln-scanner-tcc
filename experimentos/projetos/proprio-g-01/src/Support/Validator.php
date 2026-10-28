<?php

declare(strict_types=1);

namespace Loja\Support;

/**
 * Validação de dados de formulário (cadastro, checkout). Acumula mensagens de erro
 * por campo. Não escapa saída: isso é responsabilidade da camada de template.
 */
final class Validator
{
    /** @var array<string, string[]> */
    private array $errors = [];

    /** @var array<string, mixed> */
    private array $data;

    /** @param array<string, mixed> $data */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function required(string $field, string $label): self
    {
        $value = $this->data[$field] ?? '';

        if (!is_scalar($value) || trim((string) $value) === '') {
            $this->addError($field, "O campo {$label} é obrigatório.");
        }

        return $this;
    }

    public function email(string $field, string $label): self
    {
        $value = (string) ($this->data[$field] ?? '');

        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, "Informe um {$label} válido.");
        }

        return $this;
    }

    public function minLength(string $field, int $min, string $label): self
    {
        $value = (string) ($this->data[$field] ?? '');

        if ($value !== '' && mb_strlen($value) < $min) {
            $this->addError($field, "O campo {$label} deve ter ao menos {$min} caracteres.");
        }

        return $this;
    }

    public function numeric(string $field, string $label): self
    {
        $value = $this->data[$field] ?? '';

        if ($value !== '' && !is_numeric($value)) {
            $this->addError($field, "O campo {$label} deve ser numérico.");
        }

        return $this;
    }

    public function cpf(string $field, string $label): self
    {
        $digits = Str::onlyDigits((string) ($this->data[$field] ?? ''));

        if ($digits !== '' && !self::isValidCpf($digits)) {
            $this->addError($field, "O {$label} informado é inválido.");
        }

        return $this;
    }

    public static function isValidCpf(string $digits): bool
    {
        if (strlen($digits) !== 11 || preg_match('/^(\d)\1{10}$/', $digits)) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $digits[$i] * (($t + 1) - $i);
            }
            $digit = ((10 * $sum) % 11) % 10;
            if ((int) $digits[$t] !== $digit) {
                return false;
            }
        }

        return true;
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    public function fails(): bool
    {
        return !$this->passes();
    }

    /** @return array<string, string[]> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }
}
