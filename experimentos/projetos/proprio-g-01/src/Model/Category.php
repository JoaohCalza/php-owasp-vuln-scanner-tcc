<?php

declare(strict_types=1);

namespace Loja\Model;

/**
 * Categoria do catálogo. Suporta hierarquia simples (categoria pai) para o menu.
 */
final class Category
{
    public int $id;
    public string $name;
    public string $slug;
    public ?int $parentId;
    public int $position;
    public bool $active;

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id = (int) ($row['id'] ?? 0);
        $c->name = (string) ($row['name'] ?? '');
        $c->slug = (string) ($row['slug'] ?? '');
        $c->parentId = isset($row['parent_id']) ? (int) $row['parent_id'] : null;
        $c->position = (int) ($row['position'] ?? 0);
        $c->active = (bool) ($row['active'] ?? true);

        return $c;
    }

    public function isRoot(): bool
    {
        return $this->parentId === null;
    }

    /**
     * Monta a árvore de categorias a partir de uma lista plana.
     *
     * @param array<int, self> $categories
     * @return array<int, array{category: self, children: array<int, self>}>
     */
    public static function tree(array $categories): array
    {
        $tree = [];
        $children = [];

        foreach ($categories as $category) {
            if ($category->isRoot()) {
                $tree[$category->id] = ['category' => $category, 'children' => []];
            } else {
                $children[$category->parentId][] = $category;
            }
        }

        foreach ($tree as $id => $node) {
            $tree[$id]['children'] = $children[$id] ?? [];
        }

        return array_values($tree);
    }
}
