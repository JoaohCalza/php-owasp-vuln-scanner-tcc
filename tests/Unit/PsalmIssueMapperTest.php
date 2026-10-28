<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tcc\AnalysisResult;
use Tcc\DebugLog;
use Tcc\Enum\Category;
use Tcc\Recommendation;
use Tcc\Tool\PsalmIssueMapper;

/**
 * Mapeador (algoritmo próprio) alimentado com a saída do Psalm gravada em tests/Fixtures/psalm-output: rápido e sem
 * rodar o Psalm. Cada arquivo gravado é a saída do PsalmRunner sobre tests/Fixtures/<caso>, com a raiz do projeto
 * trocada por {{RAIZ}}. Se os stubs ou o plugin mudarem, regrave-os (os testes de integração cobrem o mesmo caso).
 */
final class PsalmIssueMapperTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../Fixtures';

    public function testSmokeHasOneFindingPerTaintSink(): void
    {
        [$achados] = $this->mapRecorded('smoke');

        self::assertSame([
            ['SQL_INJECTION', 89, 'A05', 'index.php', 14, 'CRITICA', 'ALTA', 13],
            ['XSS', 79, 'A05', 'index.php', 17, 'ALTA', 'ALTA', 17],
            ['COMMAND_INJECTION', 78, 'A05', 'index.php', 20, 'CRITICA', 'ALTA', 20],
            ['CODE_INJECTION', 95, 'A05', 'index.php', 23, 'CRITICA', 'ALTA', 23],
            ['FILE_INCLUSION', 98, 'A05', 'index.php', 26, 'CRITICA', 'ALTA', 26],
            ['PATH_TRAVERSAL', 22, 'A01', 'index.php', 29, 'ALTA', 'ALTA', 29],
        ], array_map(fn (array $a) => [
            $a['categoria'], $a['cwe'], $a['owasp'], $a['arquivo'], $a['linha'], $a['severidade'], $a['confianca'],
            $a['origem']['linha'],
        ], $achados));

        self::assertSame("\$_GET['id'] (index.php:13) chega a mysqli_query sem sanitização adequada.", $achados[0]['descricao']);
        self::assertSame(Recommendation::forCategory(Category::SQL_INJECTION), $achados[0]['recomendacao']);
        self::assertSame("\$_GET['page'] (index.php:26) chega a include sem sanitização adequada.", $achados[4]['descricao']);
    }

    public function testXssWithHtmlAndQuotesIssuesBecomesOneFinding(): void
    {
        $issues = $this->recorded('smoke');
        $xss = array_values(array_filter($issues, fn (array $i) => $i['line_from'] === 17));

        self::assertSame(['TaintedHtml', 'TaintedTextWithQuotes'], array_column($xss, 'type'));
        self::assertCount(1, array_filter($this->mapRecorded('smoke')[0], fn (array $a) => $a['linha'] === 17));
    }

    public function testPartialProtectionLowersSeverityByOneLevel(): void
    {
        [$achados] = $this->mapRecorded('partial-protection');
        $byLine = [];

        foreach ($achados as $a) {
            $byLine[$a['linha']] = [$a['categoria'], $a['severidade']];
        }

        self::assertSame([
            6 => ['SQL_INJECTION', 'ALTA'],      // mysqli_real_escape_string
            7 => ['SQL_INJECTION', 'ALTA'],      // $mysqli->real_escape_string (plugin)
            8 => ['SQL_INJECTION', 'ALTA'],      // addslashes
            9 => ['SQL_INJECTION', 'ALTA'],      // PDO::quote
            10 => ['XSS', 'MEDIA'],              // strip_tags
            11 => ['XSS', 'MEDIA'],              // filter_var FILTER_SANITIZE_*
            12 => ['COMMAND_INJECTION', 'ALTA'], // escapeshellcmd
            13 => ['FILE_INCLUSION', 'ALTA'],    // basename em include
            14 => ['SQL_INJECTION', 'ALTA'],     // mysqli_escape_string (apelido)
            19 => ['SQL_INJECTION', 'CRITICA'],  // um caminho protegido e outro sem proteção
            20 => ['XSS', 'ALTA'],               // idem, no XSS
            23 => ['XSS', 'ALTA'],               // proteção de SQL não vale para XSS
            24 => ['SQL_INJECTION', 'CRITICA'],  // proteção de XSS não vale para SQL
            25 => ['COMMAND_INJECTION', 'CRITICA'], // basename não protege comando
        ], $byLine);

        self::assertStringContainsString('só com proteção parcial (mysqli_real_escape_string)', $achados[0]['descricao']);
    }

    public function testMixedPathsReportTheUnprotectedOrigin(): void
    {
        [$achados] = $this->mapRecorded('partial-protection');
        $line19 = array_values(array_filter($achados, fn (array $a) => $a['linha'] === 19))[0];

        self::assertSame(['arquivo' => 'index.php', 'linha' => 18], $line19['origem']);
        self::assertStringContainsString("\$_POST['senha']", $line19['descricao']);
        self::assertStringContainsString('sem sanitização adequada', $line19['descricao']);
    }

    public function testOutOfScopeFlowsAreDiscardedAndLogged(): void
    {
        [$achados, $log] = $this->mapRecorded('out-of-scope');

        self::assertSame([], $achados);
        $messages = implode("\n", $log->messages());

        foreach ([
            'symlink é link simbólico',
            'new com nome de classe dinâmico',
            'ReflectionClass::__construct é reflexão insegura',
            'PDOStatement::fetchObject é instanciação de classe pelo nome',
            'print_r/var_export com $return = true',
            'TaintedHeader descartado(s): tipo fora do escopo',
            'TaintedCookie descartado(s)',
            'TaintedUnserialize descartado(s)',
            'TaintedSSRF descartado(s)',
            'TaintedSleep descartado(s)',
            'TaintedExtract descartado(s)',
        ] as $expected) {
            self::assertStringContainsString($expected, $messages);
        }
    }

    public function testUnknownTypeAndSinkOutsideProjectAreDiscarded(): void
    {
        $root = self::root();
        $log = new DebugLog();
        $findings = (new PsalmIssueMapper())->map([
            ['type' => 'TaintedLdap', 'file_path' => "$root/index.php", 'line_from' => 3, 'taint_trace' => []],
            ['type' => 'TaintedSql', 'file_path' => '/outro/projeto/a.php', 'line_from' => 3, 'taint_trace' => []],
        ], $root, $log);

        self::assertSame([], $findings);
        self::assertSame([
            'Psalm: TaintedSql em /outro/projeto/a.php:3 descartado: sink fora da pasta do projeto.',
            'Psalm: 1 issue(s) TaintedLdap descartado(s): tipo fora do escopo.',
        ], $log->messages());
    }

    public function testIssueWithoutTraceUsesTheSinkAsOrigin(): void
    {
        $root = self::root();
        $findings = (new PsalmIssueMapper())->map(
            [['type' => 'TaintedShell', 'file_path' => "$root/lib/x.php", 'line_from' => 7]],
            $root,
            new DebugLog(),
        );

        self::assertCount(1, $findings);
        self::assertSame(['arquivo' => 'lib/x.php', 'linha' => 7], $findings[0]->source?->toArray());
        self::assertSame('dado da requisição (lib/x.php:7) chega a um comando do sistema sem sanitização adequada.', $findings[0]->description);
    }

    public function testPathTraversalOnTheSameLineAsAnIncludeIsDropped(): void
    {
        $root = self::root();
        $issue = fn (string $type) => [
            'type' => $type,
            'file_path' => "$root/a.php",
            'line_from' => 5,
            'taint_trace' => [['label' => '$_GET'], ['label' => "\$_GET['p']", 'file_path' => "$root/a.php", 'line_from' => 5]],
        ];
        $log = new DebugLog();
        $findings = (new PsalmIssueMapper())->map([$issue('TaintedFile'), $issue('TaintedInclude')], $root, $log);

        self::assertSame([Category::FILE_INCLUSION], array_map(fn ($f) => $f->category, $findings));
        self::assertSame(['Psalm: PATH_TRAVERSAL em a.php:5 descartado: a mesma linha já é FILE_INCLUSION.'], $log->messages());
    }

    public function testSeverityIsOnlyLoweredWhenEveryPathIsPartiallyProtected(): void
    {
        $root = self::root();
        $issue = fn (array $labels) => [
            'type' => 'TaintedSql',
            'file_path' => "$root/a.php",
            'line_from' => 9,
            'taint_trace' => [
                ['label' => '$_GET'],
                ['label' => "\$_GET['id']", 'file_path' => "$root/a.php", 'line_from' => 8],
                ...array_map(fn (string $l) => ['label' => $l, 'file_path' => "$root/a.php", 'line_from' => 8], $labels),
                ['label' => 'call to mysqli_query', 'file_path' => "$root/a.php", 'line_from' => 9],
            ],
        ];
        $mapper = new PsalmIssueMapper();

        $onlyPartial = $mapper->map([$issue(['call to addslashes', 'addslashes#1', 'addslashes'])], $root, new DebugLog());
        $mixed = $mapper->map([$issue(['call to addslashes']), $issue(['concat'])], $root, new DebugLog());

        self::assertSame('ALTA', $onlyPartial[0]->severity->value);
        self::assertStringContainsString('só com proteção parcial (addslashes)', $onlyPartial[0]->description);
        self::assertSame('CRITICA', $mixed[0]->severity->value);
    }

    public function testFilterInputWithSanitizeFilterIsAPartialXssProtection(): void
    {
        $root = self::root();
        $label = "filter_input(INPUT_GET, 'q', FILTER_SANITIZE_SPECIAL_CHARS)";
        $findings = (new PsalmIssueMapper())->map([[
            'type' => 'TaintedTextWithQuotes',
            'file_path' => "$root/a.php",
            'line_from' => 4,
            'taint_trace' => [
                ['label' => $label, 'file_path' => "$root/a.php", 'line_from' => 4],
                ['label' => 'call to echo', 'file_path' => "$root/a.php", 'line_from' => 4],
            ],
        ]], $root, new DebugLog());

        self::assertSame('MEDIA', $findings[0]->severity->value);
        self::assertSame(
            "$label (a.php:4) chega a echo só com proteção parcial (filtro FILTER_SANITIZE_* do filter_input).",
            $findings[0]->description,
        );
    }

    /**
     * @return array{list<array<string, mixed>>, DebugLog} achados no formato de saída (ordenados) e o log
     */
    private function mapRecorded(string $case): array
    {
        $log = new DebugLog();
        $result = new AnalysisResult($case);

        foreach ((new PsalmIssueMapper())->map($this->recorded($case), self::root($case), $log) as $finding) {
            $result->add($finding);
        }

        return [$result->toArray()['achados'], $log];
    }

    /** Raiz absoluta (sem "..") de um fixture, como o Analyzer entrega ao mapeador. */
    private static function root(string $case = 'smoke'): string
    {
        return (string) realpath(self::FIXTURES . "/$case");
    }

    /** @return list<array<string, mixed>> */
    private function recorded(string $case): array
    {
        $root = self::root($case);
        $json = (string) file_get_contents(self::FIXTURES . "/psalm-output/$case.json");
        $escapedRoot = substr(json_encode($root, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), 1, -1);

        return json_decode(str_replace('{{RAIZ}}', $escapedRoot, $json), true, 512, JSON_THROW_ON_ERROR);
    }
}
