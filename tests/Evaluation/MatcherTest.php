<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation;

use PHPUnit\Framework\TestCase;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\Severity;
use Tcc\Evaluation\GroundTruth\GroundTruthItem;
use Tcc\Evaluation\GroundTruth\SafeCase;
use Tcc\Evaluation\Matching\MatchResult;
use Tcc\Evaluation\Matching\Matcher;
use Tcc\Evaluation\Matching\Outcome;
use Tcc\Evaluation\Metrics\Counts;
use Tcc\Evaluation\Output\OutOfScopeFinding;
use Tcc\Evaluation\Output\ReportedFinding;
use Tcc\Location;

/** Cada regra de contagem das seções 2 e 3 da metodologia, com casos pequenos e explícitos. */
final class MatcherTest extends TestCase
{
    public function testLineExactlyThreeAwayMatchesAndFourAwayDoesNot(): void
    {
        $items = [self::item('V1', Category::SQL_INJECTION, 'a.php', 10)];

        foreach ([13, 7] as $line) {
            $result = self::match($items, [self::finding(1, Category::SQL_INJECTION, 'a.php', $line)]);
            self::assertEquals(new Counts(1, 0, 0), $result->counts(), "linha $line (±3) casa");
        }

        foreach ([14, 6] as $line) {
            $result = self::match($items, [self::finding(1, Category::SQL_INJECTION, 'a.php', $line)]);
            self::assertEquals(new Counts(0, 1, 1), $result->counts(), "linha $line (±4) não casa");
            self::assertFalse($result->decisions[1]->misclassification);
        }
    }

    public function testTwoFindingsForOneItem(): void
    {
        $farther = self::finding(1, Category::XSS, 'a.php', 12);
        $closer = self::finding(2, Category::XSS, 'a.php', 11);
        $result = self::match([self::item('V1', Category::XSS, 'a.php', 10)], [$farther, $closer]);

        self::assertEquals(new Counts(1, 0, 0), $result->counts(), 'duplicata não é FP');
        self::assertSame($closer, $result->decisions[0]->finding, 'o mais próximo vira VP');
        self::assertSame(Outcome::DUPLICATE, $result->decisions[1]->outcome);
        self::assertSame($farther, $result->decisions[1]->finding);
        self::assertSame($closer, $result->decisions[1]->countedFinding);
        self::assertSame('V1', $result->decisions[1]->item->id);
    }

    public function testTwoCloseItemsAndOneFinding(): void
    {
        $items = [
            self::item('V1', Category::INSECURE_CRYPTO, 'c.php', 4),
            self::item('V2', Category::INSECURE_CRYPTO, 'c.php', 6, position: 1),
        ];
        $result = self::match($items, [self::finding(1, Category::INSECURE_CRYPTO, 'c.php', 5)]);

        self::assertEquals(new Counts(1, 0, 1), $result->counts(), 'casa só um');
        self::assertSame(Outcome::TRUE_POSITIVE, $result->decisions[0]->outcome, 'empate: o primeiro do gabarito');
        self::assertSame(Outcome::FALSE_NEGATIVE, $result->decisions[1]->outcome);
    }

    public function testWrongCategoryAtTheSamePlace(): void
    {
        $result = self::match(
            [self::item('V1', Category::COMMAND_INJECTION, 'b.php', 6)],
            [self::finding(1, Category::CODE_INJECTION, 'b.php', 6)],
        );

        self::assertEquals(new Counts(0, 1, 1), $result->counts(), '1 FP + 1 FN');
        self::assertSame(1, $result->misclassifications());
        $falsePositive = $result->decisions[1];
        self::assertSame(Outcome::FALSE_POSITIVE, $falsePositive->outcome);
        self::assertTrue($falsePositive->misclassification);
        self::assertFalse($falsePositive->itemMatchedElsewhere);
        self::assertSame('V1', $falsePositive->item->id);

        $byCategory = $result->countsByCategory();
        self::assertEquals(new Counts(0, 0, 1), $byCategory['COMMAND_INJECTION'], 'FN pela categoria do gabarito');
        self::assertEquals(new Counts(0, 1, 0), $byCategory['CODE_INJECTION'], 'FP pela categoria do achado');
    }

    public function testMisclassificationIsRecordedEvenWhenTheItemWasMatchedByAnotherFinding(): void
    {
        $result = self::match(
            [self::item('V1', Category::CODE_INJECTION, 'c.php', 4)],
            [self::finding(1, Category::CODE_INJECTION, 'c.php', 4), self::finding(2, Category::COMMAND_INJECTION, 'c.php', 5)],
        );

        self::assertEquals(new Counts(1, 1, 0), $result->counts());
        self::assertTrue($result->decisions[1]->misclassification);
        self::assertTrue($result->decisions[1]->itemMatchedElsewhere);
    }

    public function testPathsAreNormalizedAndCaseSensitive(): void
    {
        $items = [
            self::item('V1', Category::SQL_INJECTION, 'inc/db.php', 9),
            self::item('V2', Category::COMMAND_INJECTION, 'admin/backup.php', 6, position: 1),
            self::item('V3', Category::XSS, 'busca.php', 6, position: 2),
        ];
        $result = self::match($items, [
            self::finding(1, Category::SQL_INJECTION, './inc/db.php', 9),
            self::finding(2, Category::COMMAND_INJECTION, 'admin\\backup.php', 6),
            self::finding(3, Category::XSS, 'Busca.php', 6),
        ]);

        self::assertEquals(new Counts(2, 1, 1), $result->counts());
        self::assertSame(Outcome::TRUE_POSITIVE, $result->decisions[0]->outcome);
        self::assertSame(Outcome::TRUE_POSITIVE, $result->decisions[1]->outcome);
        self::assertSame(Outcome::FALSE_NEGATIVE, $result->decisions[2]->outcome, '"Busca.php" ≠ "busca.php"');
    }

    public function testUnknownCategoryStaysOutOfTheMetrics(): void
    {
        $outOfScope = [new OutOfScopeFinding(2, 'CSRF', ['categoria' => 'CSRF', 'arquivo' => 'a.php', 'linha' => 10])];
        $result = self::match(
            [self::item('V1', Category::XSS, 'a.php', 10)],
            [self::finding(1, Category::XSS, 'a.php', 10)],
            $outOfScope,
        );

        self::assertEquals(new Counts(1, 0, 0), $result->counts());
        self::assertSame($outOfScope, $result->outOfScope);
    }

    /**
     * A atribuição é a gulosa especificada: g1 (linha 10) e g2 (linha 4) estão a 3 linhas de f1 (linha 7); o par
     * (3, g1, f1) vem primeiro, então g1 fica com f1, f2 vira duplicata de g1 e g2 fica sem par. Um emparelhamento
     * máximo daria 2 VPs (g1–f2, g2–f1); a diferença é aceita e documentada.
     */
    public function testGreedyAssignmentIsTheSpecifiedOne(): void
    {
        $items = [
            self::item('G1', Category::SQL_INJECTION, 'a.php', 10),
            self::item('G2', Category::SQL_INJECTION, 'a.php', 4, position: 1),
        ];
        $f1 = self::finding(1, Category::SQL_INJECTION, 'a.php', 7);
        $f2 = self::finding(2, Category::SQL_INJECTION, 'a.php', 13);
        $result = self::match($items, [$f1, $f2]);

        self::assertEquals(new Counts(1, 0, 1), $result->counts());
        self::assertSame($f1, $result->decisions[0]->finding);
        self::assertSame(Outcome::FALSE_NEGATIVE, $result->decisions[1]->outcome);
        self::assertSame(Outcome::DUPLICATE, $result->decisions[2]->outcome);
    }

    public function testDecisionOrderAndCompleteness(): void
    {
        $items = [
            self::item('V1', Category::XSS, 'a.php', 10),
            self::item('V2', Category::SQL_INJECTION, 'b.php', 20, position: 1),
        ];
        $result = self::match($items, [
            self::finding(1, Category::PATH_TRAVERSAL, 'z.php', 1),
            self::finding(2, Category::XSS, 'a.php', 10),
            self::finding(3, Category::XSS, 'a.php', 11),
        ]);

        self::assertSame(
            ['VP:V1:2', 'FN:V2:', 'FP::1', 'DUPLICATA:V1:3'],
            array_map(
                fn ($d) => $d->outcome->value . ':' . ($d->item?->id ?? '') . ':' . ($d->finding?->index ?? ''),
                $result->decisions,
            ),
            'itens do gabarito na ordem do gabarito; depois os achados restantes na ordem da saída',
        );
    }

    public function testFalsePositiveOnASafeCase(): void
    {
        $safeCases = [
            new SafeCase('a.php', 14, Category::XSS, 'htmlspecialchars'),
            new SafeCase('a.php', 12, Category::SQL_INJECTION, 'prepared statement'),
        ];
        $result = (new Matcher())->match([], [self::finding(1, Category::XSS, 'a.php', 12)], [], $safeCases);

        self::assertSame('htmlspecialchars', $result->decisions[0]->safeCase->reason, 'mesma categoria, a ±3');
        self::assertSame(1, $result->falsePositivesOnSafeCases());
    }

    public function testNearMissesAreOnlyDiagnostic(): void
    {
        $result = self::match(
            [self::item('P4', Category::INSECURE_CRYPTO, 'lib/cripto.php', 4)],
            [self::finding(1, Category::INSECURE_CRYPTO, 'portal/lib/cripto.php', 5)],
        );

        self::assertEquals(new Counts(0, 1, 1), $result->counts(), 'quase acerto não muda a contagem');
        self::assertCount(1, $result->nearMisses);
        self::assertSame('P4', $result->nearMisses[0]->item->id);
        self::assertSame(Outcome::FALSE_POSITIVE, $result->nearMisses[0]->findingOutcome);
    }

    public function testSameFileNameInAnotherFolderIsNotANearMiss(): void
    {
        // Caso real do DVWA: modules/lookup/source/v2.php não é o v2.php do módulo ping.
        $result = self::match(
            [self::item('V13', Category::COMMAND_INJECTION, 'modules/ping/source/v2.php', 19)],
            [self::finding(1, Category::XSS, 'modules/lookup/source/v2.php', 21)],
        );

        self::assertSame([], $result->nearMisses);
    }

    public function testEmptyCases(): void
    {
        self::assertEquals(new Counts(0, 0, 2), self::match([
            self::item('V1', Category::XSS, 'a.php', 1),
            self::item('V2', Category::XSS, 'a.php', 9, position: 1),
        ], [])->counts());
        self::assertEquals(new Counts(0, 1, 0), self::match([], [self::finding(1, Category::XSS, 'a.php', 1)])->counts());
        self::assertEquals(new Counts(), self::match([], [])->counts());
    }

    public function testMatchForAnItem(): void
    {
        $item = self::item('V1', Category::XSS, 'a.php', 10);
        $finding = self::finding(1, Category::XSS, 'a.php', 10);

        self::assertSame($finding, self::match([$item], [$finding])->matchFor($item));
        self::assertNull(self::match([$item], [])->matchFor($item));
    }

    /**
     * @param list<GroundTruthItem> $items
     * @param list<ReportedFinding> $findings
     * @param list<OutOfScopeFinding> $outOfScope
     */
    private static function match(array $items, array $findings, array $outOfScope = []): MatchResult
    {
        return (new Matcher())->match($items, $findings, $outOfScope);
    }

    private static function item(string $id, Category $category, string $file, int $line, int $position = 0): GroundTruthItem
    {
        return new GroundTruthItem($position, $id, $category, $category->defaultCwe(), $file, $line, false, null, '');
    }

    private static function finding(int $index, Category $category, string $file, int $line, ?Location $origin = null): ReportedFinding
    {
        return new ReportedFinding(
            $index,
            $category,
            $category->defaultCwe(),
            Category::owaspForCwe($category->defaultCwe()),
            $file,
            $line,
            Severity::HIGH,
            Confidence::HIGH,
            $origin,
            '',
        );
    }
}
