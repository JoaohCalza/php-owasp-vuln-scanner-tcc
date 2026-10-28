<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tcc\AnalysisResult;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\Detector;
use Tcc\Enum\Severity;
use Tcc\Finding;
use Tcc\Location;

final class AnalysisResultTest extends TestCase
{
    public function testFindingsAreSortedByFileLineAndCategoryRegardlessOfInsertionOrder(): void
    {
        $findings = [
            self::finding(Category::XSS, 'b.php', 2),
            self::finding(Category::PATH_TRAVERSAL, 'a.php', 10),
            self::finding(Category::SQL_INJECTION, 'a.php', 10),
            self::finding(Category::XSS, 'a.php', 9),
            self::finding(Category::FILE_INCLUSION, 'a/b.php', 1),
        ];
        $expected = [['a.php', 9, 'XSS'], ['a.php', 10, 'SQL_INJECTION'], ['a.php', 10, 'PATH_TRAVERSAL'],
            ['a/b.php', 1, 'FILE_INCLUSION'], ['b.php', 2, 'XSS']];

        foreach ([$findings, array_reverse($findings)] as $order) {
            $result = new AnalysisResult('p');

            foreach ($order as $finding) {
                $result->add($finding);
            }

            self::assertSame($expected, array_map(
                fn (array $a) => [$a['arquivo'], $a['linha'], $a['categoria']],
                $result->toArray()['achados'],
            ));
        }
    }

    public function testSameSinkAndCategoryIsCountedOnce(): void
    {
        $result = new AnalysisResult('p');
        $result->add(self::finding(Category::XSS, 'a.php', 3));
        $result->add(self::finding(Category::XSS, 'a.php', 3));
        $result->add(self::finding(Category::SQL_INJECTION, 'a.php', 3));

        self::assertCount(2, $result->findings());
    }

    public function testToolOutputIsKeptOutsideTheJson(): void
    {
        $result = new AnalysisResult('p');
        $result->setToolOutput('psalm', [['type' => 'TaintedSql']]);

        self::assertSame([['type' => 'TaintedSql']], $result->toolOutput('psalm'));
        self::assertNull($result->toolOutput('phpstan'));
        self::assertSame(['projeto', 'abordagem', 'achados'], array_keys($result->toArray()));
    }

    private static function finding(Category $category, string $file, int $line): Finding
    {
        return new Finding(
            $category,
            $category->defaultCwe(),
            new Location($file, $line),
            Severity::HIGH,
            Confidence::HIGH,
            'descrição',
            'recomendação',
            Detector::PSALM,
            new Location($file, 1),
        );
    }
}
