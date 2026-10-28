<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tcc\Evaluation\CommandLine;
use Tcc\Evaluation\Metrics\Counts;
use Tcc\Evaluation\Metrics\Statistics;
use Tcc\Evaluation\PathNormalizer;
use Tcc\Evaluation\SizeBand;

/** Peças básicas da avaliação: normalização de caminho, métricas, divisão por zero, estatística, faixas e argumentos. */
final class BasicsTest extends TestCase
{
    #[DataProvider('paths')]
    public function testPathNormalization(string $raw, string $expected): void
    {
        self::assertSame($expected, PathNormalizer::normalize($raw));
    }

    /** @return array<string, array{string, string}> */
    public static function paths(): array
    {
        return [
            'já canônico' => ['src/a.php', 'src/a.php'],
            './ inicial' => ['./src/a.php', 'src/a.php'],
            '/ inicial' => ['/src/a.php', 'src/a.php'],
            'contrabarra' => ['src\\Repo\\User.php', 'src/Repo/User.php'],
            'barras repetidas' => ['src//lib///a.php', 'src/lib/a.php'],
            'tudo junto' => ['.\\.//src\\a.php', 'src/a.php'],
            './ no meio não é resolvido' => ['src/./a.php', 'src/./a.php'],
            '.. não é resolvido' => ['src/../a.php', 'src/../a.php'],
            'maiúsculas mantidas' => ['Src/A.php', 'Src/A.php'],
        ];
    }

    public function testMetricsFromCounts(): void
    {
        $counts = new Counts(7, 3, 2);

        self::assertEqualsWithDelta(7 / 10, $counts->precision(), 1e-12);
        self::assertEqualsWithDelta(7 / 9, $counts->recall(), 1e-12);
        self::assertEqualsWithDelta(14 / 19, $counts->f1(), 1e-12);

        $p = $counts->precision();
        $r = $counts->recall();
        self::assertEqualsWithDelta(2 * $p * $r / ($p + $r), $counts->f1(), 1e-12, 'mesma fórmula 2PR/(P+R)');
        self::assertEquals(new Counts(8, 3, 4), $counts->plus(new Counts(1, 0, 2)));
    }

    public function testDivisionByZeroIsNull(): void
    {
        $nothing = new Counts(0, 0, 0);
        self::assertNull($nothing->precision());
        self::assertNull($nothing->recall());
        self::assertNull($nothing->f1());

        // A abordagem não reportou nada num projeto com 3 itens: precision indefinida, recall e F1 zero
        $silent = new Counts(0, 0, 3);
        self::assertNull($silent->precision());
        self::assertSame(0.0, $silent->recall());
        self::assertSame(0.0, $silent->f1());

        // Projeto seguro (sem itens) com 2 FPs: recall indefinido, precision e F1 zero
        $safeProject = new Counts(0, 2, 0);
        self::assertSame(0.0, $safeProject->precision());
        self::assertNull($safeProject->recall());
        self::assertSame(0.0, $safeProject->f1());

        // Só erros: P = R = 0 e F1 = 0 (não fica indefinido)
        $wrong = new Counts(0, 4, 5);
        self::assertSame(0.0, $wrong->precision());
        self::assertSame(0.0, $wrong->recall());
        self::assertSame(0.0, $wrong->f1());
    }

    public function testMeanAndSampleStandardDeviation(): void
    {
        // [7, 6, 3]: média 16/3; desvios 5/3, 2/3, −7/3; soma dos quadrados 78/9; ÷ (n − 1) = 13/3
        self::assertEqualsWithDelta(16 / 3, Statistics::mean([7, 6, 3]), 1e-12);
        self::assertEqualsWithDelta(sqrt(13 / 3), Statistics::sampleStandardDeviation([7, 6, 3]), 1e-12);
        self::assertSame(0.0, Statistics::sampleStandardDeviation([0.5, 0.5, 0.5]));
    }

    public function testStatisticsAreNullWhenAnExecutionIsNullOrThereAreTooFewValues(): void
    {
        self::assertNull(Statistics::mean([1.0, null, 0.5]));
        self::assertNull(Statistics::sampleStandardDeviation([1.0, null, 0.5]));
        self::assertNull(Statistics::mean([]));
        self::assertSame(5.0, Statistics::mean([5]));
        self::assertNull(Statistics::sampleStandardDeviation([5]));
    }

    public function testSizeBandLimits(): void
    {
        self::assertSame(SizeBand::SMALL, SizeBand::fromLines(0));
        self::assertSame(SizeBand::SMALL, SizeBand::fromLines(499));
        self::assertSame(SizeBand::MEDIUM, SizeBand::fromLines(500));
        self::assertSame(SizeBand::MEDIUM, SizeBand::fromLines(5000));
        self::assertSame(SizeBand::LARGE, SizeBand::fromLines(5001));
    }

    public function testCommandLineArguments(): void
    {
        [$options, $positional] = CommandLine::parse(
            ['--base', 'x', '--rotulo=y', 'pasta', '--force', '--projetos', 'a, b,,c'],
            ['base', 'rotulo', 'projetos'],
            ['force'],
        );

        self::assertSame(['base' => 'x', 'rotulo' => 'y', 'force' => true, 'projetos' => 'a, b,,c'], $options);
        self::assertSame(['pasta'], $positional);
        self::assertSame(['a', 'b', 'c'], CommandLine::list($options, 'projetos'));
        self::assertNull(CommandLine::list($options, 'modelos'));
    }

    /** @param list<string> $arguments */
    #[DataProvider('invalidArguments')]
    public function testInvalidCommandLineArguments(array $arguments): void
    {
        $this->expectException(InvalidArgumentException::class);
        CommandLine::parse($arguments, ['base'], ['force']);
    }

    /** @return array<string, array{list<string>}> */
    public static function invalidArguments(): array
    {
        return [
            'opção desconhecida' => [['--outra']],
            'sem valor' => [['--base']],
            'repetida' => [['--base', 'a', '--base', 'b']],
            'flag com valor' => [['--force=1']],
        ];
    }
}
