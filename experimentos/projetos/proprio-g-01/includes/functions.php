<?php

declare(strict_types=1);











function pagination_links(int $current, int $total, int $perPage): array
{
    $pages = (int) ceil($total / max(1, $perPage));
    $links = [];

    for ($i = 1; $i <= $pages; $i++) {
        $links[] = [
            'page' => $i,
            'label' => (string) $i,
            'current' => $i === $current,
        ];
    }

    return $links;
}




function asset(string $path): string
{
    $clean = ltrim($path, '/');
    $full = BASE_PATH . '/public/' . $clean;
    $version = is_file($full) ? (string) filemtime($full) : '1';

    return '/' . $clean . '?v=' . $version;
}




function current_page(): int
{
    $page = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;

    return max(1, $page);
}




function format_date(string $value): string
{
    $timestamp = strtotime($value);

    return $timestamp ? date('d/m/Y H:i', $timestamp) : $value;
}




function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}






function take_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}
