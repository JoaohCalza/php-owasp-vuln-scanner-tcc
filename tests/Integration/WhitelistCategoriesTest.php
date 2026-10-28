<?php

declare(strict_types=1);

namespace Tcc\Tests\Integration;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tcc\Analyzer;
use Tcc\Enum\Category;
use Tcc\Tool\PsalmIssueMapper;
use Tcc\Tool\PsalmRunner;
use Tcc\Tool\ToolStep;

/**
 * A whitelist protege do mesmo jeito em TODAS as categorias de fluxo, de 1 a 6 (docs/escopo-vulnerabilidades.md,
 * "Whitelist"): in_array estrito com array literal, switch e match com literais e mapa fixo não são reportados;
 * in_array sem true e regex são reportados (limitação conhecida, possível falso positivo).
 *
 * Lê os comentários de tests/Fixtures/whitelist/todas-categorias.php: "// protegido: <padrão>" não pode ter achado e
 * "// reportado: <padrão>" tem de ter um, da categoria da seção ("// ---- N. Nome"). Assim a fixture e o resultado do
 * Psalm com os stubs próprios nunca se afastam do que o escopo afirma. O expected.json do mesmo fixture
 * (FixtureCasesTest) confere os detalhes de cada achado.
 */
#[Group('psalm')]
final class WhitelistCategoriesTest extends TestCase
{
    private const FIXTURE = __DIR__ . '/../Fixtures/whitelist';
    private const FILE = 'todas-categorias.php';

    private const CATEGORY_BY_SECTION = [
        1 => Category::SQL_INJECTION,
        2 => Category::XSS,
        3 => Category::COMMAND_INJECTION,
        4 => Category::CODE_INJECTION,
        5 => Category::FILE_INCLUSION,
        6 => Category::PATH_TRAVERSAL,
    ];

    /** @var array<int, Category> linha => categoria dos achados do arquivo */
    private static array $found = [];

    public static function setUpBeforeClass(): void
    {
        $analyzer = new Analyzer([new ToolStep(new PsalmRunner(), new PsalmIssueMapper())]);

        foreach ($analyzer->analyze(self::FIXTURE, 'whitelist')->findings() as $finding) {
            if ($finding->sink->file === self::FILE) {
                self::$found[$finding->sink->line] = $finding->category;
            }
        }
    }

    /**
     * @return array<int, array{protected: list<string>, reported: list<string>, lines: array{protected: list<int>, reported: list<int>}}>
     *     por seção (1 a 6): os padrões e as linhas anotadas
     */
    private static function annotations(): array
    {
        $sections = [];
        $section = null;

        foreach (file(self::FIXTURE . '/' . self::FILE) ?: [] as $index => $text) {
            if (preg_match('~^// ---- (\d)\. ~', $text, $match) === 1) {
                $section = (int) $match[1];
                $sections[$section] = ['protected' => [], 'reported' => [], 'lines' => ['protected' => [], 'reported' => []]];
            }

            if ($section !== null && preg_match('~// (protegido|reportado): (.+?)\s*$~', $text, $match) === 1) {
                $kind = $match[1] === 'protegido' ? 'protected' : 'reported';
                $sections[$section][$kind][] = $match[2];
                $sections[$section]['lines'][$kind][] = $index + 1;
            }
        }

        return $sections;
    }

    public function testEveryCategoryHasTheSameFourProtectionsAndTheTwoKnownLimits(): void
    {
        $sections = self::annotations();

        self::assertSame([1, 2, 3, 4, 5, 6], array_keys($sections));

        foreach ($sections as $number => $section) {
            $protections = array_map(static fn (string $pattern) => preg_replace('~ \(.*\)$~', '', $pattern), $section['protected']);
            $label = self::CATEGORY_BY_SECTION[$number]->value;

            foreach (['in_array estrito', 'switch com literais', 'match com literais', 'mapa fixo'] as $pattern) {
                self::assertContains($pattern, $protections, "$label: falta a whitelist \"$pattern\"");
            }

            self::assertSame(['in_array sem true', 'regex'], $section['reported'], $label);
        }
    }

    public function testProtectedLinesAreNeverReportedAndLimitsAlwaysAre(): void
    {
        foreach (self::annotations() as $number => $section) {
            $category = self::CATEGORY_BY_SECTION[$number];

            foreach ($section['lines']['protected'] as $line) {
                self::assertArrayNotHasKey($line, self::$found, "linha $line ({$category->value}): a whitelist deveria proteger");
            }

            foreach ($section['lines']['reported'] as $line) {
                self::assertArrayHasKey($line, self::$found, "linha $line ({$category->value}): in_array sem true e regex são reportados");
                self::assertSame($category, self::$found[$line], "linha $line");
            }
        }
    }

    public function testNothingElseIsReportedInTheFile(): void
    {
        $annotated = [];

        foreach (self::annotations() as $section) {
            array_push($annotated, ...$section['lines']['reported']);
        }

        sort($annotated);
        $found = array_keys(self::$found);
        sort($found);

        self::assertSame($annotated, $found);
        self::assertCount(12, $found, 'duas linhas reportadas em cada uma das 6 categorias');
    }
}
