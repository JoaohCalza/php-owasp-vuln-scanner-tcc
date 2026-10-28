<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

use InvalidArgumentException;
use Tcc\Evaluation\Files;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Grava os exports (`<projeto>.md`) numa pasta FORA do repositório (padrão: /ia/export, que é a pasta ~/tcc-ia do
 * usuário montada no container). Um export tem o código inteiro do projeto e não deve ir parar no git: a pasta de saída é
 * resolvida (caminho relativo ao diretório atual, links simbólicos e ".." incluídos) e recusada se ficar dentro do
 * repositório ou for o próprio repositório. Nada é criado antes dessa conferência.
 */
final class ExportWriter
{
    public function __construct(private readonly string $repositoryRoot)
    {
    }

    /**
     * A pasta de saída como caminho absoluto resolvido.
     *
     * @throws InvalidArgumentException pasta vazia, com ".." depois de uma pasta que não existe, ou dentro do repositório
     */
    public function resolve(string $directory): string
    {
        $path = str_replace('\\', '/', trim($directory));

        if ($path === '') {
            throw new InvalidArgumentException('A pasta de saída dos exports está vazia.');
        }

        if (!str_starts_with($path, '/')) {
            $path = (getcwd() ?: '') . '/' . $path;
        }

        // A parte que já existe é resolvida pelo sistema (links simbólicos e ".." inclusos); o resto é só acrescentado.
        $probe = $path === '/' ? '/' : rtrim($path, '/');
        $rest = [];

        while (!file_exists($probe) && !is_link($probe)) {
            $rest[] = basename($probe);
            $parent = dirname($probe);

            if ($parent === $probe) {
                break;
            }

            $probe = $parent;
        }

        $real = realpath($probe);

        if ($real === false) {
            throw new InvalidArgumentException("Não foi possível resolver a pasta de saída: $directory");
        }

        foreach (array_reverse($rest) as $segment) {
            if ($segment === '..') {
                throw new InvalidArgumentException(
                    "A pasta de saída não pode ter \"..\" depois de uma pasta que não existe: $directory",
                );
            }

            if ($segment !== '.' && $segment !== '') {
                $real = rtrim($real, '/') . '/' . $segment;
            }
        }

        $root = rtrim((string) realpath($this->repositoryRoot), '/');

        if ($root !== '' && ($real === $root || str_starts_with($real . '/', $root . '/'))) {
            throw new InvalidArgumentException(
                "Recuso gravar os exports dentro do repositório ($root): $real. Use uma pasta fora dele, como /ia/export.",
            );
        }

        return $real;
    }

    /**
     * @return string o caminho do arquivo gravado
     * @throws InvalidArgumentException ver resolve()
     */
    public function write(string $directory, ExportedPrompt $export): string
    {
        $path = $this->resolve($directory) . "/$export->project.md";
        Files::writeAtomically($path, $export->text);

        return $path;
    }
}
