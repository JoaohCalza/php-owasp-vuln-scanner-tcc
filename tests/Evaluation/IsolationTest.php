<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Isolamento do experimento: o código de avaliação (Tcc\Evaluation) lê as saídas das duas abordagens para compará-las,
 * mas não importa nada do algoritmo de detecção (Tcc\Analyzer, Tcc\Tool, Tcc\Rule). Só o bin/run-algorithm liga as duas
 * pontas, executando o bin/analyze como processo.
 */
final class IsolationTest extends TestCase
{
    public function testEvaluationCodeDoesNotDependOnTheDetectionAlgorithm(): void
    {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/src/Evaluation'));
        $checked = 0;

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $checked++;

            foreach (token_get_all((string) file_get_contents($file->getPathname())) as $token) {
                if (!is_array($token) || !in_array($token[0], [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
                    continue;
                }

                $name = ltrim($token[1], '\\');
                self::assertDoesNotMatchRegularExpression(
                    '/^Tcc\\\\(Analyzer|Tool|Rule)(\\\\|$)/',
                    $name,
                    "{$file->getPathname()} usa $name",
                );
            }
        }

        self::assertGreaterThan(20, $checked);
    }
}
