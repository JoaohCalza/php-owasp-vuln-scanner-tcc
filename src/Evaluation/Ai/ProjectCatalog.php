<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

use InvalidArgumentException;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Os projetos de experimentos/projetos/: uma pasta por projeto (arquivos soltos, como o FONTES.md, e pastas ocultas
 * são ignorados), em ordem determinística de nome (comparação de bytes), a mesma do bin/run-algorithm. É a única
 * pasta de dados que o executor da IA lê além do prompt; o gabarito e as saídas do algoritmo nunca são abertos.
 */
final class ProjectCatalog
{
    /**
     * @param list<string>|null $only restringe a estes projetos (nome inexistente é erro)
     * @return list<string>
     */
    public static function names(string $projectsDir, ?array $only = null): array
    {
        $projects = [];

        if (is_dir($projectsDir)) {
            foreach (scandir($projectsDir) ?: [] as $entry) {
                if (!str_starts_with($entry, '.') && is_dir("$projectsDir/$entry")) {
                    $projects[] = $entry;
                }
            }
        }

        usort($projects, strcmp(...));

        if ($only === null) {
            return $projects;
        }

        $missing = array_diff($only, $projects);

        if ($missing !== []) {
            throw new InvalidArgumentException('Projeto(s) não encontrado(s) em projetos/: ' . implode(', ', $missing));
        }

        return array_values(array_intersect($projects, $only));
    }
}
