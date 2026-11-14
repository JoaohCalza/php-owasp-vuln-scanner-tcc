<?php

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function alert(string $type, string $message): void
{
    $types = ['success', 'info', 'warning', 'danger'];
    if (!in_array($type, $types, true)) {
        $type = 'info';
    }
    printf('<div class="alert alert-%s" role="alert">%s</div>', $type, $message);
}

function format_date(?string $date, string $format = 'd/m/Y'): string
{
    if ($date === null || $date === '') {
        return '-';
    }
    $parsed = DateTimeImmutable::createFromFormat('Y-m-d', substr($date, 0, 10));
    return $parsed === false ? '-' : $parsed->format($format);
}

function format_grade(?float $grade): string
{
    if ($grade === null) {
        return '-';
    }
    return number_format($grade, 1, ',', '.');
}

function format_percent(float $value): string
{
    return number_format($value, 1, ',', '.') . '%';
}

function parse_grade(string $raw): ?float
{
    $raw = trim(str_replace(',', '.', $raw));
    if ($raw === '' || !is_numeric($raw)) {
        return null;
    }
    $value = (float) $raw;
    if ($value < 0 || $value > 10) {
        return null;
    }
    return round($value, 1);
}

function asset(string $file): string
{
    $path = __DIR__ . '/../public/assets/' . ltrim($file, '/');
    $stamp = is_file($path) ? (string) filemtime($path) : '0';
    $version = substr(md5($file . '|' . $stamp), 0, 8);
    return 'assets/' . ltrim($file, '/') . '?v=' . $version;
}

function query_int(string $key, int $default = 0): int
{
    $value = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);
    return is_int($value) ? $value : $default;
}

function post_string(string $key, int $maxLength = 255): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    return mb_substr(trim($value), 0, $maxLength);
}

function term_label(int $term): string
{
    $labels = [1 => '1º bimestre', 2 => '2º bimestre', 3 => '3º bimestre', 4 => '4º bimestre'];
    return $labels[$term] ?? 'Anual';
}

function status_badge(string $status): string
{
    $classes = [
        'ativa' => 'bg-success',
        'trancada' => 'bg-warning text-dark',
        'cancelada' => 'bg-secondary',
        'concluida' => 'bg-primary',
        'aprovado' => 'bg-success',
        'recuperacao' => 'bg-warning text-dark',
        'reprovado' => 'bg-danger',
    ];
    $class = $classes[$status] ?? 'bg-light text-dark';
    return '<span class="badge ' . $class . '">' . e(ucfirst($status)) . '</span>';
}

function pagination_links(int $page, int $pages, array $query = []): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav><ul class="pagination pagination-sm">';
    for ($i = 1; $i <= $pages; $i++) {
        $query['pagina'] = $i;
        $active = $i === $page ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="?' . e(http_build_query($query)) . '">' . $i . '</a></li>';
    }
    return $html . '</ul></nav>';
}

function current_year(array $config): int
{
    return (int) ($config['ano_letivo'] ?? date('Y'));
}
