<?php

declare(strict_types=1);

namespace Clinica\Support;

final class Cpf
{
    public static function digits(string $value): string
    {
        return preg_replace('/\D/', '', $value) ?? '';
    }

    public static function isValid(string $value): bool
    {
        $cpf = self::digits($value);

        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf) === 1) {
            return false;
        }

        for ($position = 9; $position < 11; $position++) {
            $sum = 0;
            for ($index = 0; $index < $position; $index++) {
                $sum += (int) $cpf[$index] * (($position + 1) - $index);
            }
            $check = ((10 * $sum) % 11) % 10;
            if ((int) $cpf[$position] !== $check) {
                return false;
            }
        }

        return true;
    }

    public static function format(string $value): string
    {
        $cpf = self::digits($value);
        if (strlen($cpf) !== 11) {
            return $value;
        }

        return sprintf('%s.%s.%s-%s', substr($cpf, 0, 3), substr($cpf, 3, 3), substr($cpf, 6, 3), substr($cpf, 9, 2));
    }
}
