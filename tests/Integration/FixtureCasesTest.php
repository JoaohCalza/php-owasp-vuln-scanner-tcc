<?php

declare(strict_types=1);

namespace Tcc\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tcc\Analyzer;

/**
 * Pipeline completo (Analyzer::create(): Psalm com os stubs e o plugin próprios + PHPStan com as regras das categorias
 * 7 e 8) + mapeadores sobre cada projeto de tests/Fixtures/<caso> que tem expected.json. A comparação é exata: um
 * achado a mais (falso positivo) ou a menos (falso negativo) falha. Os casos das categorias 7 e 8 ficam em
 * tests/Fixtures/structural (StructuralCasesTest), onde não há origem do dado.
 *
 * Casos: sources (cada source do escopo e os negativos getenv/$argv/$_SERVER não controlável), sinks (cada sink e
 * os sanitizers completos), extra-sinks (sinks nativos do Psalm incorporados ao escopo e callbacks similares),
 * filter-input (filter_input como source e a regra de cada filtro), partial-protection (severidade -1), whitelist,
 * realpath-guard, out-of-scope (nada é reportado), extensions (.php/.phtml/.inc e pastas ignoradas) e cross-file
 * (fluxo entre arquivos).
 */
#[Group('psalm')]
#[Group('phpstan')]
final class FixtureCasesTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../Fixtures';

    /** @return iterable<string, array{string}> */
    public static function cases(): iterable
    {
        foreach (glob(self::FIXTURES . '/*/expected.json') ?: [] as $expected) {
            $case = basename(dirname($expected));

            yield $case => [$case];
        }
    }

    #[DataProvider('cases')]
    public function testFindingsMatchTheExpectedResult(string $case): void
    {
        $expected = json_decode((string) file_get_contents(self::FIXTURES . "/$case/expected.json"), true, 512, JSON_THROW_ON_ERROR);
        $result = Analyzer::create()->analyze(self::FIXTURES . "/$case", $case);

        $actual = array_map(fn (array $a) => [
            'categoria' => $a['categoria'],
            'cwe' => $a['cwe'],
            'arquivo' => $a['arquivo'],
            'linha' => $a['linha'],
            'severidade' => $a['severidade'],
            'confianca' => $a['confianca'],
            'origem' => $a['origem'],
        ], $result->toArray()['achados']);

        self::assertSame($expected, $actual, implode("\n", $result->debugLog->messages()));
    }

    /** Os casos das categorias 1 a 6 continuam todos na lista (outras tarefas podem acrescentar os delas). */
    public function testAllTaintCasesAreCovered(): void
    {
        $cases = array_keys(iterator_to_array(self::cases()));

        foreach (['cross-file', 'extensions', 'extra-sinks', 'filter-input', 'out-of-scope', 'partial-protection',
            'realpath-guard', 'sinks', 'sources', 'whitelist'] as $case) {
            self::assertContains($case, $cases);
        }
    }
}
