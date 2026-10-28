<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Database\QueryRunner;

/**
 * Sugestões de autocompletar para a caixa de busca. Consulta parametrizada e limitada,
 * devolvendo apenas nomes de produtos ativos.
 */
final class SearchSuggester
{
    private QueryRunner $runner;

    public function __construct(QueryRunner $runner)
    {
        $this->runner = $runner;
    }

    /**
     * @return array<int, string>
     */
    public function suggest(string $term, int $limit = 8): array
    {
        $term = trim($term);

        if (mb_strlen($term) < 2) {
            return [];
        }

        $rows = $this->runner->select(
            'SELECT name FROM products WHERE active = 1 AND name LIKE :term ORDER BY name ASC LIMIT :limit',
            ['term' => $term . '%', 'limit' => $limit]
        );

        return array_map(static fn (array $row) => (string) $row['name'], $rows);
    }

    /**
     * @return array<int, array{name:string, slug:string}>
     */
    public function suggestWithSlug(string $term, int $limit = 8): array
    {
        $rows = $this->runner->select(
            'SELECT name, slug FROM products WHERE active = 1 AND name LIKE :term ORDER BY name ASC LIMIT :limit',
            ['term' => trim($term) . '%', 'limit' => $limit]
        );

        return array_map(
            static fn (array $row) => ['name' => (string) $row['name'], 'slug' => (string) $row['slug']],
            $rows
        );
    }
}
