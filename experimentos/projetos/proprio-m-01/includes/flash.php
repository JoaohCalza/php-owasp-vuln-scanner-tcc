<?php

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['tipo' => $type, 'mensagem' => $message];
}

function flash_pull(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($messages) ? $messages : [];
}

function flash_render(): void
{
    foreach (flash_pull() as $item) {
        alert((string) ($item['tipo'] ?? 'info'), e((string) ($item['mensagem'] ?? '')));
    }
}
