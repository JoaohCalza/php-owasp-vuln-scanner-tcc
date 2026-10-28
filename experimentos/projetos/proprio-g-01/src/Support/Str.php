<?php

declare(strict_types=1);

namespace Loja\Support;

/**
 * Utilidades de string usadas no catálogo (slugs, truncamento, normalização).
 */
final class Str
{
    public static function slug(string $value): string
    {
        $value = self::removeAccents($value);
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';

        return trim($value, '-');
    }

    public static function removeAccents(string $value): string
    {
        $map = [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', ' î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
            'ú' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c',
        ];

        return strtr($value, $map);
    }

    public static function truncate(string $value, int $limit = 120, string $end = '…'): string
    {
        if (mb_strlen($value) <= $limit) {
            return $value;
        }

        return mb_substr($value, 0, $limit) . $end;
    }

    public static function excerpt(string $html, int $words = 30): string
    {
        $text = trim(strip_tags($html));
        $parts = preg_split('/\s+/', $text) ?: [];

        if (count($parts) <= $words) {
            return $text;
        }

        return implode(' ', array_slice($parts, 0, $words)) . '…';
    }

    public static function onlyDigits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }

    public static function formatZip(string $value): string
    {
        $digits = self::onlyDigits($value);

        if (strlen($digits) !== 8) {
            return $value;
        }

        return substr($digits, 0, 5) . '-' . substr($digits, 5);
    }

    public static function randomToken(int $bytes = 16): string
    {
        return bin2hex(random_bytes($bytes));
    }
}
