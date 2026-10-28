<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Stats;

use RuntimeException;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Profundidade máxima de include/require: o maior número de níveis de inclusão aninhados a partir de qualquer arquivo,
 * sem repetir arquivo no caminho (a.php inclui b.php, que inclui c.php → 2). Ciclos são cortados (um arquivo que já
 * está no caminho não conta de novo) e a inclusão de si mesmo é ignorada.
 *
 * Cálculo exato do caminho simples mais longo. Os nós fora de ciclos são memorizados (para eles o resultado não depende
 * do caminho até ali); só os nós dentro de ciclos são explorados caminho a caminho, com um limite de passos de segurança.
 */
final class IncludeGraph
{
    public const MAX_STEPS = 2_000_000;

    /**
     * @param array<string, list<string>> $edges arquivo => arquivos que ele inclui
     */
    public static function maxDepth(array $edges): int
    {
        $graph = [];

        foreach ($edges as $from => $targets) {
            $from = (string) $from;
            $graph[$from] = array_values(array_unique(array_filter($targets, fn (string $to) => $to !== $from)));

            foreach ($graph[$from] as $to) {
                $graph[$to] ??= [];
            }
        }

        $nodes = array_map('strval', array_keys($graph));
        usort($nodes, strcmp(...));
        $inCycle = self::nodesInCycles($graph, $nodes);
        $memo = [];
        $steps = 0;

        $longest = function (string $node, array $onPath) use (&$longest, &$memo, &$steps, $graph, $inCycle): int {
            if (isset($memo[$node])) {
                return $memo[$node];
            }

            if (++$steps > self::MAX_STEPS) {
                throw new RuntimeException('Grafo de includes com ciclos complexos demais para calcular a profundidade.');
            }

            $onPath[$node] = true;
            $best = 0;

            foreach ($graph[$node] as $next) {
                if (!isset($onPath[$next])) {
                    $best = max($best, 1 + $longest($next, $onPath));
                }
            }

            if (!isset($inCycle[$node])) {
                $memo[$node] = $best;
            }

            return $best;
        };

        $max = 0;

        foreach ($nodes as $node) {
            $max = max($max, $longest($node, []));
        }

        return $max;
    }

    /**
     * Nós que pertencem a um ciclo: componentes fortemente conexos (Tarjan) com 2 ou mais nós.
     *
     * @param array<string, list<string>> $graph
     * @param list<string> $nodes
     * @return array<string, true>
     */
    private static function nodesInCycles(array $graph, array $nodes): array
    {
        $counter = 0;
        $index = [];
        $lowLink = [];
        $stack = [];
        $onStack = [];
        $inCycle = [];

        $connect = function (string $node) use (
            &$connect,
            &$counter,
            &$index,
            &$lowLink,
            &$stack,
            &$onStack,
            &$inCycle,
            $graph,
        ): void {
            $index[$node] = $lowLink[$node] = $counter++;
            $stack[] = $node;
            $onStack[$node] = true;

            foreach ($graph[$node] as $next) {
                if (!isset($index[$next])) {
                    $connect($next);
                    $lowLink[$node] = min($lowLink[$node], $lowLink[$next]);
                } elseif (isset($onStack[$next])) {
                    $lowLink[$node] = min($lowLink[$node], $index[$next]);
                }
            }

            if ($lowLink[$node] !== $index[$node]) {
                return;
            }

            $component = [];

            do {
                $member = array_pop($stack);
                unset($onStack[$member]);
                $component[] = $member;
            } while ($member !== $node);

            if (count($component) > 1) {
                foreach ($component as $member) {
                    $inCycle[$member] = true;
                }
            }
        };

        foreach ($nodes as $node) {
            if (!isset($index[$node])) {
                $connect($node);
            }
        }

        return $inCycle;
    }
}
