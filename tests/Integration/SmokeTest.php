<?php

declare(strict_types=1);

namespace Tcc\Tests\Integration;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tcc\Analyzer;
use Tcc\Enum\Category;
use Tcc\Tool\ProcessRunner;

/**
 * Critérios de aceite das tarefas 01 e 02, pela CLI dos experimentos (bin/analyze) sobre tests/Fixtures/smoke:
 * os 9 achados esperados (6 de fluxo, pelo Psalm; 1 credencial e 2 de criptografia, pelo PHPStan), cada um na linha
 * certa, e nenhum nos casos seguros.
 */
#[Group('psalm')]
#[Group('phpstan')]
final class SmokeTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    /** @var list<array<string, mixed>>|null achados da CLI, lidos uma vez (cada execução leva alguns segundos) */
    private static ?array $findings = null;

    /** @return list<array<string, mixed>> */
    private static function findings(): array
    {
        if (self::$findings === null) {
            $result = json_decode(self::analyze(), true, 512, JSON_THROW_ON_ERROR);

            self::assertSame('smoke', $result['projeto']);
            self::assertSame('ALGORITMO', $result['abordagem']);

            self::$findings = $result['achados'];
        }

        return self::$findings;
    }

    public function testCliReportsExactlyTheNineFindings(): void
    {
        self::assertSame([
            ['CREDENCIAL_HARDCODED', 9],
            ['SQL_INJECTION', 14],
            ['XSS', 17],
            ['COMMAND_INJECTION', 20],
            ['CODE_INJECTION', 23],
            ['FILE_INCLUSION', 26],
            ['PATH_TRAVERSAL', 29],
            ['CRIPTO_INSEGURA', 32],
            ['CRIPTO_INSEGURA', 35],
        ], array_map(fn (array $a) => [$a['categoria'], $a['linha']], self::findings()));

        foreach (self::findings() as $achado) {
            self::assertSame('index.php', $achado['arquivo']);
            self::assertNotSame('', $achado['descricao']);
            self::assertNotSame('', $achado['recomendacao']);
            self::assertNotContains($achado['linha'], range(36, 53), 'casos seguros não podem ser reportados');
        }
    }

    public function testTaintFindingsKeepTheirOriginAndBaseSeverity(): void
    {
        $taint = array_values(array_filter(self::findings(), fn (array $a) => Category::from($a['categoria'])->isTaintFlow()));

        self::assertCount(6, $taint);

        foreach ($taint as $achado) {
            $category = Category::from($achado['categoria']);

            self::assertSame($category->baseSeverity()->value, $achado['severidade']);
            self::assertSame('ALTA', $achado['confianca']);
            self::assertSame('index.php', $achado['origem']['arquivo'] ?? null);
            self::assertIsInt($achado['origem']['linha'] ?? null);
        }
    }

    public function testStructuralFindingsOfCategories7And8(): void
    {
        $byLine = [];

        foreach (self::findings() as $achado) {
            $byLine[$achado['linha']] = $achado;
        }

        // L9: o literal da senha (confiança alta, porque ele chega à conexão da L10); nenhum achado na L10
        self::assertSame(
            ['CREDENCIAL_HARDCODED', 259, 'A07', 'ALTA', 'ALTA'],
            [$byLine[9]['categoria'], $byLine[9]['cwe'], $byLine[9]['owasp'], $byLine[9]['severidade'], $byLine[9]['confianca']],
        );
        self::assertArrayNotHasKey(10, $byLine);

        // L32: md5 de senha
        self::assertSame(
            ['CRIPTO_INSEGURA', 916, 'A04', 'ALTA', 'MEDIA'],
            [$byLine[32]['categoria'], $byLine[32]['cwe'], $byLine[32]['owasp'], $byLine[32]['severidade'], $byLine[32]['confianca']],
        );

        // L35: des-ecb; a chave vem de getenv e não gera credencial; password_hash (L53) não gera nada
        self::assertSame(
            ['CRIPTO_INSEGURA', 327, 'A04', 'MEDIA', 'ALTA'],
            [$byLine[35]['categoria'], $byLine[35]['cwe'], $byLine[35]['owasp'], $byLine[35]['severidade'], $byLine[35]['confianca']],
        );
        self::assertArrayNotHasKey(53, $byLine);

        foreach ([9, 32, 35] as $line) {
            self::assertArrayNotHasKey('origem', $byLine[$line], 'as categorias 7 e 8 não têm origem');
        }
    }

    public function testScoreOfTheNineFindings(): void
    {
        $result = Analyzer::create()->analyze(self::ROOT . '/tests/Fixtures/smoke', 'smoke');

        // P = 4 Críticas (40) + 2 Altas (10) + credencial Alta/Alta (5) + hash Alta/Média (2,5) + cifra Média/Alta (2) = 59,5
        self::assertCount(9, $result->findings());
        self::assertSame(9, $result->score());
        self::assertEquals(['PSALM' => 6, 'PHPSTAN' => 3], array_count_values(array_map(fn ($f) => $f->detector->value, $result->findings())));
    }

    public function testTwoRunsProduceByteIdenticalJson(): void
    {
        self::assertSame(self::analyze(), self::analyze());
    }

    private static function analyze(): string
    {
        $run = ProcessRunner::run([PHP_BINARY, self::ROOT . '/bin/analyze', self::ROOT . '/tests/Fixtures/smoke']);

        self::assertSame(0, $run['exitCode'], $run['stderr']);

        return $run['stdout'];
    }
}
