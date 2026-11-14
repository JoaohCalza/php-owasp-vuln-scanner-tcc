<?php

declare(strict_types=1);

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function config(string $key, $default = null)
{
    static $config = null;

    if ($config === null) {
        $config = require dirname(__DIR__) . '/config/app.php';
    }

    $node = $config;
    foreach (explode('.', $key) as $segment) {
        if (!is_array($node) || !array_key_exists($segment, $node)) {
            return $default;
        }
        $node = $node[$segment];
    }

    return $node;
}

function url(string $path, array $query = []): string
{
    $path = '/' . ltrim($path, '/');

    if ($query === []) {
        return $path;
    }

    return $path . '?' . http_build_query($query);
}

function redirect(string $path, array $query = []): void
{
    header('Location: ' . url($path, $query));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

function money(int $cents): string
{
    return 'R$ ' . number_format($cents / 100, 2, ',', '.');
}

function date_br(?string $isoDate, bool $withTime = false): string
{
    if ($isoDate === null || $isoDate === '') {
        return '-';
    }

    $timestamp = strtotime($isoDate);
    if ($timestamp === false) {
        return '-';
    }

    return date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $timestamp);
}

function mask_cpf(string $cpf): string
{
    $digits = preg_replace('/\D/', '', $cpf) ?? '';

    if (strlen($digits) !== 11) {
        return $cpf;
    }

    return '***.' . substr($digits, 3, 3) . '.' . substr($digits, 6, 3) . '-**';
}

function age_from(string $birthDate): int
{
    $birth = new DateTimeImmutable($birthDate);

    return (int) $birth->diff(new DateTimeImmutable('today'))->y;
}

function campo_texto(string $name, string $value, string $label, string $placeholder = ''): void
{
    echo '<label class="form-label" for="' . e($name) . '">' . e($label) . '</label>';
    echo '<input class="form-control" type="text" id="' . e($name) . '" name="' . e($name) . '"'
        . ' placeholder="' . e($placeholder) . '"'
        . ' value="' . $value . '">';
}

function campo_select(string $name, array $options, $selected, string $label): void
{
    echo '<label class="form-label" for="' . e($name) . '">' . e($label) . '</label>';
    echo '<select class="form-select" id="' . e($name) . '" name="' . e($name) . '">';
    foreach ($options as $value => $text) {
        $isSelected = (string) $value === (string) $selected ? ' selected' : '';
        echo '<option value="' . e($value) . '"' . $isSelected . '>' . e($text) . '</option>';
    }
    echo '</select>';
}

function status_badge(string $status): string
{
    $classes = [
        'agendada' => 'bg-primary',
        'confirmada' => 'bg-info',
        'realizada' => 'bg-success',
        'cancelada' => 'bg-secondary',
        'falta' => 'bg-danger',
        'pendente' => 'bg-warning',
        'liberado' => 'bg-success',
        'paga' => 'bg-success',
        'glosada' => 'bg-danger',
    ];

    $class = $classes[$status] ?? 'bg-light text-dark';

    return '<span class="badge ' . $class . '">' . e(ucfirst($status)) . '</span>';
}

function current_user(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function csrf_field(): string
{
    if (empty($_SESSION['form_token'])) {
        $_SESSION['form_token'] = bin2hex(random_bytes(16));
    }

    return '<input type="hidden" name="_token" value="' . e($_SESSION['form_token']) . '">';
}
