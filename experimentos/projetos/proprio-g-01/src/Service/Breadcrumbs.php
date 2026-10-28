<?php

declare(strict_types=1);

namespace Loja\Service;

/**
 * Monta a trilha de navegação (breadcrumb) a partir de segmentos nomeados.
 */
final class Breadcrumbs
{
    /** @var array<int, array{label:string, url:?string}> */
    private array $items = [];

    public function __construct()
    {
        $this->items[] = ['label' => 'Início', 'url' => '/public/index.php'];
    }

    public function push(string $label, ?string $url = null): self
    {
        $this->items[] = ['label' => $label, 'url' => $url];

        return $this;
    }

    /** @return array<int, array{label:string, url:?string}> */
    public function items(): array
    {
        return $this->items;
    }

    public function last(): string
    {
        $item = end($this->items);

        return $item === false ? '' : $item['label'];
    }

    public function toHtml(callable $escape): string
    {
        $parts = [];

        foreach ($this->items as $item) {
            $label = $escape($item['label']);
            $parts[] = $item['url'] !== null
                ? '<a href="' . $escape($item['url']) . '">' . $label . '</a>'
                : '<span>' . $label . '</span>';
        }

        return implode(' / ', $parts);
    }
}
