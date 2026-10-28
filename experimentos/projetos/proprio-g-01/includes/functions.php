<?php

declare(strict_types=1);

/**
 * Funções utilitárias de apresentação compartilhadas pelas páginas públicas.
 * Nenhuma delas acessa o banco; são auxiliares de layout e de formatação.
 */

/**
 * Monta os links de paginação para uma listagem.
 *
 * @return array<int, array{page:int, label:string, current:bool}>
 */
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

/**
 * Devolve a URL de um asset público com cache-busting por data de modificação.
 */
function asset(string $path): string
{
    $clean = ltrim($path, '/');
    $full = BASE_PATH . '/public/' . $clean;
    $version = is_file($full) ? (string) filemtime($full) : '1';

    return '/' . $clean . '?v=' . $version;
}

/**
 * Lê o número da página atual a partir da query string, sempre como inteiro positivo.
 */
function current_page(): int
{
    $page = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;

    return max(1, $page);
}

/**
 * Formata uma data vinda do banco (Y-m-d H:i:s) para o padrão brasileiro.
 */
function format_date(string $value): string
{
    $timestamp = strtotime($value);

    return $timestamp ? date('d/m/Y H:i', $timestamp) : $value;
}

/**
 * Registra uma mensagem de alerta para exibição na próxima página.
 */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Consome e devolve as mensagens de alerta acumuladas.
 *
 * @return array<int, array{type:string, message:string}>
 */
function take_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}
