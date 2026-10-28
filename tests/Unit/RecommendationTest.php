<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tcc\Enum\Category;
use Tcc\Enum\CryptoSubgroup;
use Tcc\Recommendation;

/** Recomendações pré-definidas: um texto por categoria e um por subgrupo da criptografia insegura. */
final class RecommendationTest extends TestCase
{
    public function testEveryCategoryAndCryptoSubgroupHasItsOwnText(): void
    {
        $texts = [];

        foreach (Category::cases() as $category) {
            $texts[$category->value] = Recommendation::forCategory($category);
        }

        foreach (CryptoSubgroup::cases() as $subgroup) {
            $texts[$subgroup->name] = Recommendation::forCryptoSubgroup($subgroup);
        }

        self::assertCount(11, $texts);
        self::assertCount(11, array_unique($texts), 'cada categoria/subgrupo tem um texto diferente');

        foreach ($texts as $key => $text) {
            self::assertNotSame('', trim($text), $key);
            self::assertStringEndsWith('.', $text, $key);
            self::assertLessThanOrEqual(2, preg_match_all('/[.;](\s|$)/u', $text), "$key: no máximo 2 frases");
        }
    }

    public function testTextsAreTheOnesListedInTheScopeDocument(): void
    {
        $doc = (string) file_get_contents(__DIR__ . '/../../docs/escopo-vulnerabilidades.md');
        preg_match('/## Recomendações pré-definidas\n(.*?)\n## /s', $doc, $section);
        preg_match_all('/^\| `[^|]*\| (.+) \|$/m', $section[1] ?? '', $rows);

        $expected = array_merge(
            array_map(fn (Category $c) => Recommendation::forCategory($c), Category::cases()),
            array_map(fn (CryptoSubgroup $s) => Recommendation::forCryptoSubgroup($s), CryptoSubgroup::cases()),
        );

        self::assertSame($expected, $rows[1]);
    }

    public function testSqlRecommendationPointsToPreparedStatements(): void
    {
        self::assertStringContainsString('prepared statements', Recommendation::forCategory(Category::SQL_INJECTION));
        self::assertStringContainsString('password_hash', Recommendation::forCryptoSubgroup(CryptoSubgroup::WEAK_PASSWORD_HASH));
    }
}
