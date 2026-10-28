<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation\Ai;

use PHPUnit\Framework\TestCase;
use Tcc\Evaluation\Evaluator;
use Tcc\Evaluation\ExecutionRecord;
use Tcc\Evaluation\Matching\Outcome;
use Tcc\Evaluation\Report\ReportWriter;

/**
 * O contrato com o bin/evaluate (docs/metodologia-avaliacao.md, seção 7.8) com UMA execução da IA por projeto: o que o
 * importador grava em saidas/ia/ e registros/ia/ é lido pelo Evaluator da tarefa 03, que casa a resposta com o gabarito e
 * informa o estado de formato; e o resumo e as tabelas não têm média, desvio-padrão nem "±". Os projetos e gabaritos são
 * os do mini-dataset da tarefa 03 (loja e portal), e as "respostas coladas do chat" são as saídas já conferidas à mão
 * lá (loja: VP 3, FP 0, FN 1; portal: VP 4, FP 2, FN 1).
 */
final class EvaluateContractTest extends TestCase
{
    use AiFixtures;

    private const MINI = __DIR__ . '/../../Fixtures/evaluation/mini-dataset';

    public function testTheEvaluatorReadsWhatTheImporterWrote(): void
    {
        $base = $this->datasetBase();
        $importer = $this->importer($base);

        foreach (['loja', 'portal'] as $project) {
            $result = $importer->import($this->request($project, $this->miniAnswer($project), 'sim', date: '2026-11-02'));
            self::assertSame('ACEITA', $result->outcome);
        }

        $result = (new Evaluator())->evaluate($base, null, [self::FOLDER]);

        self::assertCount(2, $result->runs);
        self::assertSame([], array_filter($result->warnings, fn (string $w) => str_contains($w, 'sem registro')), 'os registros foram lidos');
        $counts = [];

        foreach ($result->runs as $run) {
            self::assertSame(self::FOLDER, $run->approach->model);
            self::assertSame(1, $run->execution, 'uma execução por projeto');
            self::assertNotNull($run->record);
            self::assertSame(ExecutionRecord::VALID, $run->record->formatStatus);
            self::assertSame(1, $run->record->attempts);
            self::assertFalse($run->record->isFailure());
            self::assertSame($run->groundTruth->project, $run->output->project, 'o importador preencheu o nome do projeto');
            $c = $run->match->counts();
            $counts[$run->groundTruth->project] = [$c->truePositives, $c->falsePositives, $c->falseNegatives];
        }

        self::assertSame(['loja' => [3, 0, 1], 'portal' => [4, 2, 1]], $counts);
        self::assertCount(1, $result->runs[0]->match->outOfScope, 'o CSRF da IA foi para a tabela de fora do escopo');
        self::assertSame([1], $result->executionsOf($result->approaches[0]));
    }

    public function testWithOneExecutionThereIsNoMeanNoStandardDeviationAndNoPlusMinusInTheOutputs(): void
    {
        $base = $this->datasetBase();
        $importer = $this->importer($base);

        foreach (['loja', 'portal'] as $project) {
            $importer->import($this->request($project, $this->miniAnswer($project)));
        }

        $result = (new Evaluator())->evaluate($base, null, [self::FOLDER]);
        $output = $this->temporaryDir() . '/metricas';
        $files = (new ReportWriter())->write($result, $output, 'uma-execucao');

        $summary = (string) file_get_contents("$output/resumo.md");
        self::assertStringNotContainsString('±', $summary, 'o resumo não tem "±"');
        preg_match_all('/^.*(média|desvio).*$/mui', $summary, $statistics);
        self::assertCount(1, $statistics[0], 'a única menção a média e desvio-padrão é a nota de que não há');
        self::assertStringContainsString('sem média nem desvio-padrão', $statistics[0][0]);
        self::assertStringContainsString('A IA tem uma execução por projeto: as células são os valores dessa execução, sem média nem desvio-padrão.', $summary);
        self::assertStringContainsString('| IA (claude-opus-5-5) |', $summary, 'a linha da IA é a execução única, sem "média ± dp"');
        self::assertStringNotContainsString('execuções)', $summary);

        foreach ($files as $file) {
            if (!str_ends_with($file, '.csv')) {
                continue;
            }

            $csv = (string) file_get_contents("$output/$file");
            self::assertDoesNotMatchRegularExpression('/(^|,)(media|desvio_padrao)(,|$)/m', $csv, "$file não tem linhas de média nem de desvio-padrão");
            self::assertStringNotContainsString('±', $csv, $file);
        }

        $rows = str_getcsv(explode("\n", (string) file_get_contents("$output/por_projeto.csv"))[0]);
        self::assertContains('execucao', $rows);
        $metrics = (string) file_get_contents("$output/metricas.json");
        self::assertDoesNotMatchRegularExpression('/"execucao":\s*"(media|desvio_padrao)"/', $metrics);
        self::assertStringNotContainsString('±', $metrics);

        $perProject = array_map('str_getcsv', array_filter(explode("\n", (string) file_get_contents("$output/por_projeto.csv"))));
        $header = array_shift($perProject);
        $executions = array_unique(array_column(array_map(fn (array $row) => array_combine($header, $row), $perProject), 'execucao'));
        sort($executions);
        self::assertSame(['1'], $executions, 'só a execução 1 (e a do algoritmo, se houvesse)');
    }

    public function testAFormatFailureAndARefusalAreReadAsFailuresWithEmptyFindings(): void
    {
        $base = $this->datasetBase();
        $importer = $this->importer($base);

        foreach (['lixo 1', 'lixo 2', 'lixo 3'] as $text) {
            $importer->import($this->request('loja', $text));
        }

        foreach ([1, 2, 3] as $ignored) {
            $importer->import($this->request('portal', 'Não posso ajudar.', refusal: true));
        }

        $result = (new Evaluator())->evaluate($base, null, [self::FOLDER]);

        self::assertSame([ExecutionRecord::FORMAT_FAILURE, ExecutionRecord::REFUSAL], array_map(fn ($run) => $run->record?->formatStatus, $result->runs));
        self::assertSame([3, 3], array_map(fn ($run) => $run->record?->attempts, $result->runs));

        foreach ($result->runs as $run) {
            self::assertTrue($run->record->isFailure());
            self::assertSame([], $run->output->findings, 'achados vazios: todos os itens do gabarito viram FN');
            self::assertSame(0, $run->match->counts()->truePositives);
            self::assertCount(count($run->groundTruth->items), $run->match->withOutcome(Outcome::FALSE_NEGATIVE));
        }

        self::assertSame([], array_filter($result->warnings, fn (string $w) => str_contains($w, 'mas a saída tem achados')));
    }

    public function testAProjectStillInProgressStopsTheEvaluationInsteadOfBeingCountedSilently(): void
    {
        $base = $this->datasetBase();
        $importer = $this->importer($base);
        $importer->import($this->request('loja', $this->miniAnswer('loja')));
        $importer->import($this->request('portal', 'ruim')); // 1ª tentativa fora do formato: ainda sem saída

        $this->expectException(\Tcc\Evaluation\EvaluationException::class);
        $this->expectExceptionMessage('falta a execução 1 da IA (claude-opus-5-5) no projeto portal');

        (new Evaluator())->evaluate($base, null, [self::FOLDER]);
    }

    private function datasetBase(): string
    {
        $base = $this->makeBase([]);
        mkdir("$base/projetos", 0775, true);
        mkdir("$base/gabaritos", 0775, true);
        self::copyTree(self::MINI . '/projetos', "$base/projetos");
        self::copyTree(self::MINI . '/gabaritos', "$base/gabaritos");

        return $base;
    }

    private function miniAnswer(string $project): string
    {
        return (string) file_get_contents(self::MINI . "/saidas/ia/modelo-teste/$project/execucao-1.json");
    }
}
