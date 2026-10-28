<?php

declare(strict_types=1);

namespace Loja\Service;

/**
 * Pequeno auxiliar de apresentação para as páginas do catálogo. Concentra a montagem
 * de títulos, trilhas de navegação e etiquetas de estoque.
 */
final class Renderer
{
    public function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Imprime o título principal da página de resultados.
     */
    public function heading(string $title): void
    {
        echo '<h1 class="page-title">' . $title . '</h1>';
    }

    /**
     * Imprime a trilha de navegação já escapada.
     *
     * @param array<int, string> $crumbs
     */
    public function breadcrumb(array $crumbs): void
    {
        $parts = array_map(fn (string $c) => $this->escape($c), $crumbs);

        echo '<nav class="breadcrumb">' . implode(' / ', $parts) . '</nav>';
    }

    public function stockBadge(int $stock): string
    {
        if ($stock <= 0) {
            return '<span class="badge badge-out">Indisponível</span>';
        }

        if ($stock < 5) {
            return '<span class="badge badge-low">Últimas unidades</span>';
        }

        return '<span class="badge badge-ok">Em estoque</span>';
    }

    public function money(int $cents): string
    {
        return 'R$ ' . number_format($cents / 100, 2, ',', '.');
    }
}
