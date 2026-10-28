<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tcc\Evaluation\Files;
use Tcc\Evaluation\GroundTruth\ProjectMetrics;
use Tcc\Evaluation\SizeBand;
use Tcc\Evaluation\Stats\IncludeGraph;
use Tcc\Evaluation\Stats\ProjectStatsCalculator;

/** bin/project-stats: arquivos, linhas, profundidade de include, fluxos entre arquivos e faixa. */
final class ProjectStatsTest extends TestCase
{
    use TemporaryDirectory;

    /** @param array<string, list<string>> $edges */
    #[DataProvider('graphs')]
    public function testIncludeDepth(array $edges, int $expected): void
    {
        self::assertSame($expected, IncludeGraph::maxDepth($edges));
    }

    /** @return array<string, array{array<string, list<string>>, int}> */
    public static function graphs(): array
    {
        return [
            'sem includes' => [['a' => [], 'b' => []], 0],
            'vazio' => [[], 0],
            'cadeia' => [['a' => ['b'], 'b' => ['c'], 'c' => []], 2],
            'losango com cauda' => [['a' => ['b', 'c'], 'b' => ['d'], 'c' => ['d'], 'd' => ['e']], 3],
            'ciclo de dois' => [['a' => ['b'], 'b' => ['a']], 1],
            'inclui a si mesmo' => [['a' => ['a']], 0],
            'ciclo com saída' => [['a' => ['b'], 'b' => ['c'], 'c' => ['a', 'd']], 3],
            'destino sem entrada própria' => [['a' => ['b']], 1],
        ];
    }

    public function testProjectStatsUseTheSharedFilterAndResolveStaticIncludes(): void
    {
        $dir = $this->temporaryDir();
        self::writeFiles($dir, [
            // 5 linhas; 2 includes resolvidos e 1 dinâmico (não resolvível)
            'index.php' => "<?php\nrequire __DIR__ . '/inc/a.php';\ninclude 'inc/b.php';\ninclude \$pagina;\necho 1;\n",
            // dirname(__FILE__) . '/../lib/c.php' → lib/c.php (3 linhas, sem quebra no fim)
            'inc/a.php' => "<?php\nrequire_once dirname(__FILE__) . '/../lib/c.php';\n// fim",
            // relativo: não existe inc/lib/c.php, então é procurado a partir da raiz → lib/c.php (2 linhas)
            'inc/b.php' => "<?php\ninclude 'lib/c.php';\n",
            // volta para index.php (ciclo): dirname(__DIR__) . DIRECTORY_SEPARATOR . 'index.php' (2 linhas)
            'lib/c.php' => "<?php\nrequire dirname(__DIR__) . DIRECTORY_SEPARATOR . 'index.php';\n",
            // erro de sintaxe: o arquivo conta, mas o erro é informado (2 linhas)
            'erro.php' => "<?php\nfunction (\n",
            'config.yml' => "senha: x\n",
            'tpl/pagina.html' => "<p>x</p>\n",
            'vendor/v.php' => "<?php\nrequire 'index.php';\n",
        ]);

        $stats = (new ProjectStatsCalculator())->calculate($dir, 2);

        self::assertSame(5, $stats->phpFiles);
        self::assertSame(5 + 3 + 2 + 2 + 2, $stats->lines);
        self::assertSame(1, $stats->otherFiles, 'config.yml; o .html não entra no conjunto analisado');
        // inc/a.php → lib/c.php → index.php → inc/b.php (lib/c.php já está no caminho): 3 níveis
        self::assertSame(3, $stats->includeDepth);
        self::assertSame(SizeBand::SMALL, $stats->band);
        self::assertSame(2, $stats->crossFileFlows);
        self::assertSame([
            ['arquivo' => 'inc/a.php', 'linha' => 2, 'destino' => 'lib/c.php'],
            ['arquivo' => 'inc/b.php', 'linha' => 2, 'destino' => 'lib/c.php'],
            ['arquivo' => 'index.php', 'linha' => 2, 'destino' => 'inc/a.php'],
            ['arquivo' => 'index.php', 'linha' => 3, 'destino' => 'inc/b.php'],
            ['arquivo' => 'lib/c.php', 'linha' => 2, 'destino' => 'index.php'],
        ], $stats->resolvedIncludes);
        self::assertSame([['arquivo' => 'index.php', 'linha' => 4]], $stats->unresolvedIncludes);
        self::assertCount(1, $stats->parseErrors);
        self::assertStringStartsWith('erro.php: ', $stats->parseErrors[0]);
        self::assertEquals(
            new ProjectMetrics(5, 14, 2, 3, SizeBand::SMALL),
            $stats->metrics(),
        );
    }

    public function testIncludesThatLeaveTheProjectAreNotResolved(): void
    {
        $dir = $this->temporaryDir();
        self::writeFiles($dir, [
            'index.php' => "<?php\ninclude '../fora.php';\ninclude '/etc/passwd';\ninclude __DIR__ . '/../x.php';\n",
        ]);

        $stats = (new ProjectStatsCalculator())->calculate($dir);

        self::assertSame(0, $stats->includeDepth);
        self::assertCount(3, $stats->unresolvedIncludes);
        self::assertNull($stats->crossFileFlows);
        self::assertNull($stats->metrics(), 'sem gabarito não há contagem de fluxos');
        self::assertNull($stats->toArray()['fluxos_entre_arquivos']);
    }

    public function testCrossFileFlowsComeFromTheGroundTruth(): void
    {
        $groundTruth = json_decode('{"vulnerabilidades": [{"entre_arquivos": true}, {"entre_arquivos": false},'
            . ' {"entre_arquivos": true}, {"entre_arquivos": "sim"}]}');

        self::assertSame(2, ProjectStatsCalculator::countCrossFileFlows($groundTruth));
        self::assertSame(0, ProjectStatsCalculator::countCrossFileFlows(json_decode('{"vulnerabilidades": 1}')));
    }

    public function testMetricsAreWrittenIntoAnExistingGroundTruth(): void
    {
        $metrics = new ProjectMetrics(6, 59, 1, 2, SizeBand::SMALL);
        $withNull = json_decode('{"projeto": "a", "fonte": "b", "versao_gabarito": 1, "metricas": null, '
            . '"vulnerabilidades": [], "casos_seguros": [], "x": {}}');
        $withoutField = json_decode('{"projeto": "a", "versao_gabarito": 1, "vulnerabilidades": []}');

        $updated = json_decode(Files::encodeJson($metrics->insertInto($withNull)), true);
        self::assertSame(['projeto', 'fonte', 'versao_gabarito', 'metricas', 'vulnerabilidades', 'casos_seguros', 'x'], array_keys($updated));
        self::assertSame($metrics->toArray(), $updated['metricas']);
        self::assertStringContainsString('"x": {}', Files::encodeJson($metrics->insertInto($withNull)), 'objeto vazio continua objeto');

        $inserted = $metrics->insertInto($withoutField);
        self::assertSame(['projeto', 'versao_gabarito', 'metricas', 'vulnerabilidades'], array_keys(get_object_vars($inserted)));
    }

    public function testCommandFillsTheGroundTruth(): void
    {
        $base = $this->temporaryDir();
        self::writeFiles($base, [
            'projetos/demo/index.php' => "<?php\nrequire __DIR__ . '/lib.php';\n",
            'projetos/demo/lib.php' => "<?php\n",
            'gabaritos/demo.json' => '{"projeto": "demo", "fonte": "x", "versao_gabarito": 1, "metricas": null, '
                . '"vulnerabilidades": [], "casos_seguros": []}',
        ]);
        $command = [PHP_BINARY, dirname(__DIR__, 2) . '/bin/project-stats', "$base/projetos/demo",
            '--gabarito', "$base/gabaritos/demo.json", '--gravar'];
        $process = \Tcc\Evaluation\Process::run($command);

        self::assertSame(0, $process['exitCode'], $process['stderr']);
        self::assertSame(
            ['arquivos' => 2, 'linhas' => 3, 'fluxos_entre_arquivos' => 0, 'profundidade_include' => 1, 'faixa' => 'P'],
            json_decode($process['stdout'], true),
        );
        self::assertSame(
            ['arquivos' => 2, 'linhas' => 3, 'fluxos_entre_arquivos' => 0, 'profundidade_include' => 1, 'faixa' => 'P'],
            json_decode((string) file_get_contents("$base/gabaritos/demo.json"), true)['metricas'],
        );
    }
}
