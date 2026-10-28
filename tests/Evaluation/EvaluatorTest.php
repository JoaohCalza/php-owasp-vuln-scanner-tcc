<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation;

use PHPUnit\Framework\TestCase;
use Tcc\Evaluation\Approach;
use Tcc\Evaluation\EvaluationException;
use Tcc\Evaluation\Evaluator;

/** Regras de completude e de entrada do bin/evaluate: nada é corrigido em silêncio. */
final class EvaluatorTest extends TestCase
{
    use TemporaryDirectory;

    private const DATASET = __DIR__ . '/../Fixtures/evaluation/mini-dataset';

    public function testMissingAlgorithmOutputStopsTheEvaluation(): void
    {
        $base = $this->dataset();
        unlink("$base/saidas/algoritmo/portal.json");

        $this->assertProblem($base, 'falta a saída do algoritmo: saidas/algoritmo/portal.json');
    }

    public function testMissingAiExecutionStopsTheEvaluation(): void
    {
        $base = $this->dataset();
        unlink("$base/saidas/ia/modelo-teste/portal/execucao-2.json");

        $this->assertProblem($base, 'falta a execução 2 da IA (modelo-teste) no projeto portal');
    }

    public function testOutputOutOfFormatStopsTheEvaluation(): void
    {
        $base = $this->dataset();
        $path = "$base/saidas/algoritmo/loja.json";
        file_put_contents($path, str_replace('"cwe": 89,', '', (string) file_get_contents($path)));

        $this->assertProblem($base, 'saidas/algoritmo/loja.json está fora do formato');
    }

    public function testInvalidOrIncompleteGroundTruthStopsTheEvaluation(): void
    {
        $base = $this->dataset();
        $path = "$base/gabaritos/loja.json";
        $groundTruth = json_decode((string) file_get_contents($path), true);
        $groundTruth['metricas'] = null;
        file_put_contents($path, json_encode($groundTruth));

        $this->assertProblem($base, 'gabaritos/loja.json: "metricas" não calculadas');

        $groundTruth['vulnerabilidades'][0]['linha'] = 99;
        file_put_contents($path, json_encode($groundTruth));
        $this->assertProblem($base, '"linha" 99 fora do arquivo inc/db.php');
    }

    public function testChangedProjectMakesTheMetricsStale(): void
    {
        $base = $this->dataset();
        file_put_contents("$base/projetos/loja/extra.php", "<?php\n");

        $this->assertProblem($base, 'métricas desatualizadas: "metricas.arquivos" é 6, mas o projeto tem 7');
    }

    public function testProjectAndModelFilters(): void
    {
        $result = (new Evaluator())->evaluate(self::DATASET, ['portal'], ['modelo-teste']);

        self::assertSame(['portal'], array_map(fn ($g) => $g->project, $result->projects));
        self::assertSame(['ALGORITMO', 'IA:modelo-teste'], array_map(fn (Approach $a) => $a->key(), $result->approaches));
        self::assertSame([1, 2, 3], $result->executionsOf(Approach::ai('modelo-teste')));
        self::assertCount(4, $result->runs);

        $this->assertProblem(self::DATASET, 'projeto sem gabarito: nao-existe', ['nao-existe']);
        $this->assertProblem(self::DATASET, 'modelo sem saídas: saidas/ia/outro-modelo/', null, ['outro-modelo']);
    }

    public function testApproachWithoutAnyOutputIsSkippedWithAWarning(): void
    {
        $base = $this->dataset();
        self::removeTree("$base/saidas/algoritmo");

        $result = (new Evaluator())->evaluate($base);

        self::assertSame(['IA:modelo-teste'], array_map(fn (Approach $a) => $a->key(), $result->approaches));
        self::assertContains(
            'nenhuma saída do algoritmo para os projetos avaliados (saidas/algoritmo/): o algoritmo não foi avaliado',
            $result->warnings,
        );
    }

    public function testNothingToEvaluate(): void
    {
        $base = $this->dataset();
        self::removeTree("$base/saidas");

        $this->assertProblem($base, 'nenhuma saída para avaliar');
        $this->assertProblem($this->temporaryDir(), 'nenhum gabarito em');
    }

    public function testAlgorithmRecordsFromDifferentCommitsOrDirtyTreeAreFlagged(): void
    {
        $base = $this->dataset();
        $path = "$base/registros/algoritmo/portal.json";
        $record = json_decode((string) file_get_contents($path), true);
        $record['commit'] = 'ffffffffffffffffffffffffffffffffffffffff';
        $record['alteracoes_nao_commitadas'] = true;
        file_put_contents($path, json_encode($record));
        unlink("$base/registros/algoritmo/loja.json");

        $warnings = implode("\n", (new Evaluator())->evaluate($base)->warnings);

        self::assertStringContainsString('saídas do algoritmo sem registro legível em registros/algoritmo/ (versões e commit desconhecidos): loja', $warnings);
        self::assertStringContainsString('geradas com alterações não commitadas no código (não reproduzíveis pelo commit): portal', $warnings);

        $record['commit'] = null;
        file_put_contents($path, json_encode($record));
        self::assertStringContainsString(
            'saídas do algoritmo sem commit registrado (git indisponível na execução; não reproduzíveis pelo commit): portal',
            implode("\n", (new Evaluator())->evaluate($base)->warnings),
        );
    }

    public function testAlgorithmOutputsFromDifferentCommitsAreFlagged(): void
    {
        $base = $this->dataset();
        $path = "$base/registros/algoritmo/portal.json";
        $record = json_decode((string) file_get_contents($path), true);
        $record['commit'] = 'ffffffffffffffffffffffffffffffffffffffff';
        file_put_contents($path, json_encode($record));

        self::assertContains(
            'as saídas do algoritmo vieram de commits diferentes: 0123456789abcdef0123456789abcdef01234567, '
            . 'ffffffffffffffffffffffffffffffffffffffff',
            (new Evaluator())->evaluate($base)->warnings,
        );
    }

    public function testRecordSayingFailureWithFindingsIsFlagged(): void
    {
        $base = $this->dataset();
        file_put_contents(
            "$base/registros/ia/modelo-teste/portal/execucao-2.json",
            '{"status_formato": "RECUSA", "tentativas": 3}',
        );

        self::assertContains(
            'saidas/ia/modelo-teste/portal/execucao-2.json: o registro diz RECUSA, mas a saída tem achados',
            (new Evaluator())->evaluate($base)->warnings,
        );
    }

    private function dataset(): string
    {
        $base = $this->temporaryDir();
        self::copyTree(realpath(self::DATASET), $base);

        return $base;
    }

    /**
     * @param list<string>|null $projects
     * @param list<string>|null $models
     */
    private function assertProblem(string $base, string $expected, ?array $projects = null, ?array $models = null): void
    {
        try {
            (new Evaluator())->evaluate($base, $projects, $models);
            self::fail("Esperava EvaluationException com: $expected");
        } catch (EvaluationException $e) {
            self::assertStringContainsString($expected, implode("\n", $e->problems));
        }
    }
}
