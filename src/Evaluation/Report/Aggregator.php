<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Report;

use Tcc\Enum\Category;
use Tcc\Enum\Severity;
use Tcc\Evaluation\Approach;
use Tcc\Evaluation\EvaluationResult;
use Tcc\Evaluation\ExecutionRecord;
use Tcc\Evaluation\GroundTruth\GroundTruth;
use Tcc\Evaluation\Matching\Decision;
use Tcc\Evaluation\Matching\Matcher;
use Tcc\Evaluation\Matching\Outcome;
use Tcc\Evaluation\Metrics\Counts;
use Tcc\Evaluation\Metrics\Statistics;
use Tcc\Evaluation\PathNormalizer;
use Tcc\Evaluation\Run;
use Tcc\Evaluation\SizeBand;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Monta as tabelas de resultados a partir do matching (docs/metodologia-avaliacao.md, seção 7):
 * - métricas por projeto, categoria, faixa, tipo de fluxo e fonte, por abordagem e por execução; para abordagens com
 *   2 ou mais execuções (a IA), também as linhas "media" e "desvio_padrao" (amostral) de cada recorte;
 * - concordância entre abordagens por item do gabarito (pela maioria das execuções da IA e por execução);
 * - concordância de severidade nos itens que as duas abordagens acertaram;
 * - métricas secundárias e as tabelas de auditoria (decisões, duplicatas, erros de classificação, fora do escopo,
 *   quase acertos).
 * Os totais são sempre somas das contagens (micro), nunca médias de projetos.
 */
final class Aggregator
{
    public const TOTAL = 'TOTAL';
    public const SAME_FILE = 'mesmo_arquivo';
    public const CROSS_FILE = 'entre_arquivos';
    public const MEAN = 'media';
    public const STANDARD_DEVIATION = 'desvio_padrao';
    public const MAJORITY = 'maioria';
    public const SUM = 'total';

    public const BOTH = 'AMBOS';
    public const ONLY_ALGORITHM = 'SO_ALGORITMO';
    public const ONLY_AI = 'SO_IA';
    public const NEITHER = 'NENHUMA';
    public const CONCORDANCE_CLASSES = [self::BOTH, self::ONLY_ALGORITHM, self::ONLY_AI, self::NEITHER];

    private const APPROACH_COLUMNS = ['abordagem', 'modelo', 'execucao'];
    private const METRIC_COLUMNS = ['vp', 'fp', 'fn', 'precision', 'recall', 'f1'];

    public function __construct(
        private readonly EvaluationResult $result,
    ) {
    }

    /** @return array<string, Table> nome do arquivo (sem extensão) => tabela, na ordem de gravação */
    public function tables(): array
    {
        $tables = [
            $this->byProject(),
            $this->byCategory(),
            $this->byBand(),
            $this->byFlow(),
            $this->bySource(),
            ...$this->concordance(),
            $this->secondary(),
            $this->aiFormat(),
            $this->misclassifications(),
            $this->outOfScope(),
            $this->duplicates(),
            $this->nearMisses(),
            $this->decisions(),
        ];
        $named = [];

        foreach ($tables as $table) {
            $named[$table->name] = $table;
        }

        return $named;
    }

    private function byProject(): Table
    {
        $keys = ['projeto', 'fonte', 'faixa', 'linhas', 'arquivos', 'itens_gabarito'];
        $stats = [
            'achados_validos', ...self::METRIC_COLUMNS, 'duplicatas', 'erros_classificacao', 'fora_escopo',
            'fp_casos_seguros', 'quase_acertos', 'tentativas',
        ];
        $table = new Table('por_projeto', [...self::APPROACH_COLUMNS, ...$keys, ...array_slice($stats, 0, -1),
            'status_formato', 'tentativas']);

        foreach ($this->result->approaches as $approach) {
            $byExecution = [];

            foreach ($this->result->executionsOf($approach) as $execution) {
                $byExecution[$execution] = array_map(fn (Run $run) => [
                    'projeto' => $run->groundTruth->project,
                    'fonte' => $run->groundTruth->source,
                    'faixa' => $run->groundTruth->metrics->band->value,
                    'linhas' => $run->groundTruth->metrics->lines,
                    'arquivos' => $run->groundTruth->metrics->files,
                    'itens_gabarito' => count($run->groundTruth->items),
                    'achados_validos' => count($run->output->findings),
                    ...self::metricValues($run->match->counts()),
                    'duplicatas' => count($run->match->withOutcome(Outcome::DUPLICATE)),
                    'erros_classificacao' => $run->match->misclassifications(),
                    'fora_escopo' => count($run->match->outOfScope),
                    'fp_casos_seguros' => $run->match->falsePositivesOnSafeCases(),
                    'quase_acertos' => count($run->match->nearMisses),
                    'status_formato' => $run->record?->formatStatus,
                    'tentativas' => $run->record?->attempts,
                ], $this->result->runsOf($approach, $execution));
            }

            $table->addAll($this->withStatistics($approach, $byExecution, $keys, $stats));
        }

        return $table;
    }

    private function byCategory(): Table
    {
        $table = new Table('por_categoria', [...self::APPROACH_COLUMNS, 'categoria', 'itens_gabarito', ...self::METRIC_COLUMNS]);
        $itemsByCategory = array_fill_keys([...array_map(fn (Category $c) => $c->value, Category::cases()), self::TOTAL], 0);

        foreach ($this->result->projects as $groundTruth) {
            foreach ($groundTruth->items as $item) {
                $itemsByCategory[$item->category->value]++;
                $itemsByCategory[self::TOTAL]++;
            }
        }

        foreach ($this->result->approaches as $approach) {
            $byExecution = [];

            foreach ($this->result->executionsOf($approach) as $execution) {
                $sums = array_fill_keys(array_keys($itemsByCategory), new Counts());

                foreach ($this->result->runsOf($approach, $execution) as $run) {
                    foreach ($run->match->countsByCategory() as $category => $counts) {
                        $sums[$category] = $sums[$category]->plus($counts);
                        $sums[self::TOTAL] = $sums[self::TOTAL]->plus($counts);
                    }
                }

                $byExecution[$execution] = [];

                foreach ($sums as $category => $counts) {
                    $byExecution[$execution][] = [
                        'categoria' => $category,
                        'itens_gabarito' => $itemsByCategory[$category],
                        ...self::metricValues($counts),
                    ];
                }
            }

            $table->addAll($this->withStatistics($approach, $byExecution, ['categoria', 'itens_gabarito'], self::METRIC_COLUMNS));
        }

        return $table;
    }

    private function byBand(): Table
    {
        $keys = ['faixa', 'projetos', 'linhas', 'itens_gabarito'];

        return $this->byProjectGroup(
            'por_faixa',
            $keys,
            array_map(fn (SizeBand $band) => $band->value, SizeBand::cases()),
            fn (GroundTruth $groundTruth) => $groundTruth->metrics->band->value,
        );
    }

    private function bySource(): Table
    {
        $sources = array_values(array_unique(array_map(fn (GroundTruth $g) => $g->source, $this->result->projects)));
        usort($sources, strcmp(...));

        return $this->byProjectGroup(
            'por_fonte',
            ['fonte', 'projetos', 'linhas', 'itens_gabarito'],
            $sources,
            fn (GroundTruth $groundTruth) => $groundTruth->source,
        );
    }

    /**
     * Métricas somadas por grupo de projetos (faixa ou fonte).
     *
     * @param list<string> $keys a primeira coluna é o nome do grupo
     * @param list<string> $groups
     * @param callable(GroundTruth): string $groupOf
     */
    private function byProjectGroup(string $name, array $keys, array $groups, callable $groupOf): Table
    {
        $table = new Table($name, [...self::APPROACH_COLUMNS, ...$keys, ...self::METRIC_COLUMNS]);

        foreach ($this->result->approaches as $approach) {
            $byExecution = [];

            foreach ($this->result->executionsOf($approach) as $execution) {
                $runs = $this->result->runsOf($approach, $execution);
                $byExecution[$execution] = [];

                foreach ($groups as $group) {
                    $inGroup = array_filter($runs, fn (Run $run) => $groupOf($run->groundTruth) === $group);
                    $counts = new Counts();
                    $lines = 0;
                    $items = 0;

                    foreach ($inGroup as $run) {
                        $counts = $counts->plus($run->match->counts());
                        $lines += $run->groundTruth->metrics->lines;
                        $items += count($run->groundTruth->items);
                    }

                    $byExecution[$execution][] = [
                        $keys[0] => $group,
                        'projetos' => count($inGroup),
                        'linhas' => $lines,
                        'itens_gabarito' => $items,
                        ...self::metricValues($counts),
                    ];
                }
            }

            $table->addAll($this->withStatistics($approach, $byExecution, $keys, self::METRIC_COLUMNS));
        }

        return $table;
    }

    /**
     * Recall por tipo de fluxo (pelo "entre_arquivos" do gabarito). Os FPs não têm tipo de fluxo no gabarito: são
     * informados à parte pela origem que o próprio achado declara (em outro arquivo → linha "entre_arquivos").
     * O acerto da origem só é medido nos itens entre arquivos.
     */
    private function byFlow(): Table
    {
        $stats = ['vp', 'fn', 'recall', 'origem_correta', 'acerto_origem', 'fp_por_origem_do_achado'];
        $table = new Table('por_fluxo', [...self::APPROACH_COLUMNS, 'fluxo', 'itens_gabarito', ...$stats]);

        foreach ($this->result->approaches as $approach) {
            $byExecution = [];

            foreach ($this->result->executionsOf($approach) as $execution) {
                $flows = [
                    self::SAME_FILE => ['itens' => 0, 'vp' => 0, 'fn' => 0, 'origem' => 0, 'fp' => 0],
                    self::CROSS_FILE => ['itens' => 0, 'vp' => 0, 'fn' => 0, 'origem' => 0, 'fp' => 0],
                ];

                foreach ($this->result->runsOf($approach, $execution) as $run) {
                    foreach ($run->match->decisions as $decision) {
                        if ($decision->outcome === Outcome::FALSE_POSITIVE) {
                            $flows[$decision->finding->hasCrossFileOrigin() ? self::CROSS_FILE : self::SAME_FILE]['fp']++;

                            continue;
                        }

                        $flow = $decision->item->crossFile ? self::CROSS_FILE : self::SAME_FILE;

                        if ($decision->outcome === Outcome::TRUE_POSITIVE) {
                            $flows[$flow]['itens']++;
                            $flows[$flow]['vp']++;
                            $flows[$flow]['origem'] += self::originMatches($decision) ? 1 : 0;
                        } elseif ($decision->outcome === Outcome::FALSE_NEGATIVE) {
                            $flows[$flow]['itens']++;
                            $flows[$flow]['fn']++;
                        }
                    }
                }

                $byExecution[$execution] = [];

                foreach ($flows as $flow => $values) {
                    $cross = $flow === self::CROSS_FILE;
                    $byExecution[$execution][] = [
                        'fluxo' => $flow,
                        'itens_gabarito' => $values['itens'],
                        'vp' => $values['vp'],
                        'fn' => $values['fn'],
                        'recall' => Counts::ratio($values['vp'], $values['vp'] + $values['fn']),
                        'origem_correta' => $cross ? $values['origem'] : null,
                        'acerto_origem' => $cross ? Counts::ratio($values['origem'], $values['vp']) : null,
                        'fp_por_origem_do_achado' => $values['fp'],
                    ];
                }
            }

            $table->addAll($this->withStatistics($approach, $byExecution, ['fluxo', 'itens_gabarito'], $stats));
        }

        return $table;
    }

    /**
     * Concordância entre o algoritmo e cada modelo de IA, por item do gabarito. Um item conta como "encontrado pela
     * IA" na base "maioria" quando é VP em mais da metade das execuções (2 de 3); a base "por execução" compara o
     * algoritmo com cada execução e resume com média e desvio. A severidade é comparada nos itens VP nas duas.
     *
     * @return list<Table>
     */
    private function concordance(): array
    {
        $items = new Table('concordancia', [
            'modelo', 'projeto', 'id_gabarito', 'categoria', 'arquivo', 'linha', 'entre_arquivos', 'faixa',
            'algoritmo_vp', 'execucoes_ia', 'execucoes_ia_vp', 'ia_maioria', 'classe',
        ]);
        $summary = new Table('concordancia_resumo', ['modelo', 'execucao', 'itens', 'ambos', 'so_algoritmo', 'so_ia', 'nenhuma']);
        $severity = new Table('concordancia_severidade', ['modelo', 'execucao', 'severidade_algoritmo', 'severidade_ia', 'quantidade']);
        $algorithm = $this->result->algorithm();

        if ($algorithm === null) {
            return [$items, $summary, $severity];
        }

        foreach ($this->result->aiApproaches() as $ai) {
            $executions = $this->result->executionsOf($ai);
            $empty = array_fill_keys(self::CONCORDANCE_CLASSES, 0);
            $perExecution = array_fill_keys($executions, $empty);
            $majority = $empty;
            $matrix = [];
            $total = 0;

            foreach ($executions as $execution) {
                foreach (Severity::cases() as $a) {
                    foreach (Severity::cases() as $b) {
                        $matrix[$execution][$a->value][$b->value] = 0;
                    }
                }
            }

            foreach ($this->result->projects as $groundTruth) {
                $algorithmRun = $this->result->run($algorithm, $groundTruth->project, 1);

                foreach ($groundTruth->items as $item) {
                    $total++;
                    $algorithmFinding = $algorithmRun->match->matchFor($item);
                    $hits = 0;

                    foreach ($executions as $execution) {
                        $aiFinding = $this->result->run($ai, $groundTruth->project, $execution)->match->matchFor($item);
                        $hits += $aiFinding === null ? 0 : 1;
                        $perExecution[$execution][self::concordanceClass($algorithmFinding !== null, $aiFinding !== null)]++;

                        if ($algorithmFinding !== null && $aiFinding !== null) {
                            $matrix[$execution][$algorithmFinding->severity->value][$aiFinding->severity->value]++;
                        }
                    }

                    $aiMajority = 2 * $hits > count($executions);
                    $class = self::concordanceClass($algorithmFinding !== null, $aiMajority);
                    $majority[$class]++;
                    $items->add([
                        'modelo' => $ai->model,
                        'projeto' => $groundTruth->project,
                        'id_gabarito' => $item->id,
                        'categoria' => $item->category->value,
                        'arquivo' => $item->file,
                        'linha' => $item->line,
                        'entre_arquivos' => $item->crossFile,
                        'faixa' => $groundTruth->metrics->band->value,
                        'algoritmo_vp' => $algorithmFinding !== null,
                        'execucoes_ia' => count($executions),
                        'execucoes_ia_vp' => $hits,
                        'ia_maioria' => $aiMajority,
                        'classe' => $class,
                    ]);
                }
            }

            foreach ($perExecution as $execution => $counts) {
                $summary->add(self::concordanceRow($ai, $execution, $total, $counts));
            }

            if (count($executions) >= 2) {
                $mean = [];
                $deviation = [];

                foreach (self::CONCORDANCE_CLASSES as $class) {
                    $series = array_values(array_map(fn (array $counts) => $counts[$class], $perExecution));
                    $mean[$class] = Statistics::mean($series);
                    $deviation[$class] = Statistics::sampleStandardDeviation($series);
                }

                $summary->add(self::concordanceRow($ai, self::MEAN, $total, $mean));
                $summary->add(self::concordanceRow($ai, self::STANDARD_DEVIATION, $total, $deviation));
            }

            $summary->add(self::concordanceRow($ai, self::MAJORITY, $total, $majority));

            foreach ($matrix as $execution => $rows) {
                foreach ($rows as $algorithmSeverity => $columns) {
                    foreach ($columns as $aiSeverity => $count) {
                        $severity->add([
                            'modelo' => $ai->model,
                            'execucao' => $execution,
                            'severidade_algoritmo' => $algorithmSeverity,
                            'severidade_ia' => $aiSeverity,
                            'quantidade' => $count,
                        ]);
                    }
                }
            }
        }

        return [$items, $summary, $severity];
    }

    private function secondary(): Table
    {
        $stats = ['achados_validos', 'duplicatas', 'erros_classificacao', 'fora_escopo', 'fp_casos_seguros', 'quase_acertos'];
        $table = new Table('secundarias', [...self::APPROACH_COLUMNS, ...$stats]);

        foreach ($this->result->approaches as $approach) {
            $byExecution = [];

            foreach ($this->result->executionsOf($approach) as $execution) {
                $row = array_fill_keys($stats, 0);

                foreach ($this->result->runsOf($approach, $execution) as $run) {
                    $row['achados_validos'] += count($run->output->findings);
                    $row['duplicatas'] += count($run->match->withOutcome(Outcome::DUPLICATE));
                    $row['erros_classificacao'] += $run->match->misclassifications();
                    $row['fora_escopo'] += count($run->match->outOfScope);
                    $row['fp_casos_seguros'] += $run->match->falsePositivesOnSafeCases();
                    $row['quase_acertos'] += count($run->match->nearMisses);
                }

                $byExecution[$execution] = [$row];
            }

            $table->addAll($this->withStatistics($approach, $byExecution, [], $stats));
        }

        return $table;
    }

    /** Estado de formato das execuções da IA, lido dos registros da tarefa 05. */
    private function aiFormat(): Table
    {
        $table = new Table('formato_ia', [
            'modelo', 'execucao', 'projetos', 'validos', 'validos_markdown', 'falhas_formato', 'recusas',
            'sem_registro', 'tentativas', 'taxa_falha_formato', 'taxa_recusa', 'taxa_markdown',
        ]);

        foreach ($this->result->aiApproaches() as $ai) {
            $sum = null;

            foreach ($this->result->executionsOf($ai) as $execution) {
                $row = ['projetos' => 0, 'validos' => 0, 'validos_markdown' => 0, 'falhas_formato' => 0, 'recusas' => 0,
                    'sem_registro' => 0, 'tentativas' => 0];

                foreach ($this->result->runsOf($ai, $execution) as $run) {
                    $row['projetos']++;
                    $row['tentativas'] += $run->record->attempts ?? 0;
                    $key = match ($run->record?->formatStatus) {
                        ExecutionRecord::VALID => 'validos',
                        ExecutionRecord::VALID_MARKDOWN => 'validos_markdown',
                        ExecutionRecord::FORMAT_FAILURE => 'falhas_formato',
                        ExecutionRecord::REFUSAL => 'recusas',
                        default => 'sem_registro',
                    };
                    $row[$key]++;
                }

                $table->add(self::formatRow($ai, $execution, $row));
                $sum = $sum === null ? $row : array_map(fn ($a, $b) => $a + $b, $sum, $row);
                $sum = array_combine(array_keys($row), $sum);
            }

            if ($sum !== null && count($this->result->executionsOf($ai)) >= 2) {
                $table->add(self::formatRow($ai, self::SUM, $sum));
            }
        }

        return $table;
    }

    private function misclassifications(): Table
    {
        $table = new Table('erros_classificacao', [
            ...self::APPROACH_COLUMNS, 'projeto', 'arquivo', 'linha_achado', 'categoria_achado', 'indice_achado',
            'id_gabarito', 'linha_gabarito', 'categoria_gabarito', 'item_casado_por_outro_achado',
        ]);

        foreach ($this->decisionRows() as [$run, $decision]) {
            if (!$decision->misclassification) {
                continue;
            }

            $table->add(self::prefix($run->approach, $run->execution) + [
                'projeto' => $run->groundTruth->project,
                'arquivo' => $decision->finding->normalizedFile,
                'linha_achado' => $decision->finding->line,
                'categoria_achado' => $decision->finding->category->value,
                'indice_achado' => $decision->finding->index,
                'id_gabarito' => $decision->item->id,
                'linha_gabarito' => $decision->item->line,
                'categoria_gabarito' => $decision->item->category->value,
                'item_casado_por_outro_achado' => $decision->itemMatchedElsewhere,
            ]);
        }

        return $table;
    }

    private function outOfScope(): Table
    {
        $table = new Table('fora_escopo', [
            ...self::APPROACH_COLUMNS, 'projeto', 'indice_achado', 'categoria', 'cwe', 'owasp', 'arquivo', 'linha', 'descricao',
        ]);

        foreach ($this->orderedRuns() as $run) {
            foreach ($run->match->outOfScope as $finding) {
                $table->add(self::prefix($run->approach, $run->execution) + [
                    'projeto' => $run->groundTruth->project,
                    'indice_achado' => $finding->index,
                    'categoria' => $finding->category,
                    'cwe' => $finding->field('cwe'),
                    'owasp' => $finding->field('owasp'),
                    'arquivo' => $finding->field('arquivo'),
                    'linha' => $finding->field('linha'),
                    'descricao' => $finding->field('descricao'),
                ]);
            }
        }

        return $table;
    }

    private function duplicates(): Table
    {
        $table = new Table('duplicatas', [
            ...self::APPROACH_COLUMNS, 'projeto', 'id_gabarito', 'categoria', 'arquivo', 'linha_gabarito', 'linha_achado',
            'distancia', 'indice_achado', 'indice_achado_vp',
        ]);

        foreach ($this->decisionRows() as [$run, $decision]) {
            if ($decision->outcome !== Outcome::DUPLICATE) {
                continue;
            }

            $table->add(self::prefix($run->approach, $run->execution) + [
                'projeto' => $run->groundTruth->project,
                'id_gabarito' => $decision->item->id,
                'categoria' => $decision->item->category->value,
                'arquivo' => $decision->item->file,
                'linha_gabarito' => $decision->item->line,
                'linha_achado' => $decision->finding->line,
                'distancia' => $decision->distance(),
                'indice_achado' => $decision->finding->index,
                'indice_achado_vp' => $decision->countedFinding->index,
            ]);
        }

        return $table;
    }

    private function nearMisses(): Table
    {
        $table = new Table('quase_acertos', [
            ...self::APPROACH_COLUMNS, 'projeto', 'indice_achado', 'arquivo_achado', 'linha_achado', 'categoria_achado',
            'resultado_achado', 'id_gabarito', 'arquivo_gabarito', 'linha_gabarito', 'categoria_gabarito', 'mesma_categoria',
        ]);

        foreach ($this->orderedRuns() as $run) {
            foreach ($run->match->nearMisses as $nearMiss) {
                $table->add(self::prefix($run->approach, $run->execution) + [
                    'projeto' => $run->groundTruth->project,
                    'indice_achado' => $nearMiss->finding->index,
                    'arquivo_achado' => $nearMiss->finding->file,
                    'linha_achado' => $nearMiss->finding->line,
                    'categoria_achado' => $nearMiss->finding->category->value,
                    'resultado_achado' => $nearMiss->findingOutcome->value,
                    'id_gabarito' => $nearMiss->item->id,
                    'arquivo_gabarito' => $nearMiss->item->file,
                    'linha_gabarito' => $nearMiss->item->line,
                    'categoria_gabarito' => $nearMiss->item->category->value,
                    'mesma_categoria' => $nearMiss->item->category === $nearMiss->finding->category,
                ]);
            }
        }

        return $table;
    }

    /**
     * Uma linha por decisão: cada VP, FP, FN, duplicata e achado fora do escopo, para auditar qualquer número.
     * Em cada saída: itens do gabarito (VP/FN) na ordem do gabarito, depois os achados restantes na ordem da saída.
     */
    private function decisions(): Table
    {
        $table = new Table('decisoes', [
            'projeto', 'abordagem', 'modelo', 'execucao', 'id_gabarito', 'arquivo', 'linha_gabarito', 'linha_achado',
            'categoria', 'resultado', 'distancia', 'indice_achado', 'arquivo_informado', 'erro_classificacao',
            'categoria_gabarito', 'caso_seguro', 'observacao',
        ]);

        foreach ($this->orderedRuns() as $run) {
            $base = [
                'projeto' => $run->groundTruth->project,
                'abordagem' => $run->approach->name,
                'modelo' => $run->approach->model,
                'execucao' => $run->execution,
            ];

            foreach ($run->match->decisions as $decision) {
                $table->add($base + self::decisionValues($decision, $run));
            }

            foreach ($run->match->outOfScope as $finding) {
                $line = $finding->data['linha'] ?? null;
                $table->add($base + [
                    'id_gabarito' => null,
                    'arquivo' => PathNormalizer::normalize($finding->field('arquivo')),
                    'linha_gabarito' => null,
                    'linha_achado' => is_int($line) ? $line : null,
                    'categoria' => $finding->category,
                    'resultado' => 'FORA_ESCOPO',
                    'distancia' => null,
                    'indice_achado' => $finding->index,
                    'arquivo_informado' => $finding->field('arquivo'),
                    'erro_classificacao' => false,
                    'categoria_gabarito' => null,
                    'caso_seguro' => null,
                    'observacao' => 'categoria fora da lista fechada: ignorado nas métricas',
                ]);
            }
        }

        return $table;
    }

    /** @return array<string, int|float|string|bool|null> */
    private static function decisionValues(Decision $decision, Run $run): array
    {
        $item = $decision->item;
        $finding = $decision->finding;
        $isFalsePositive = $decision->outcome === Outcome::FALSE_POSITIVE;
        $note = match (true) {
            $decision->outcome === Outcome::DUPLICATE => "repete o achado nº {$decision->countedFinding->index}, que ficou com o VP",
            $decision->misclassification => "local do item $item->id ({$item->category->value}), de outra categoria; "
                . ($decision->itemMatchedElsewhere ? 'o item foi casado por outro achado' : 'o item ficou FN'),
            $decision->outcome === Outcome::FALSE_NEGATIVE && $run->record?->isFailure() === true
                => "execução sem resposta válida ({$run->record->formatStatus}): \"achados\": []",
            default => '',
        };

        return [
            'id_gabarito' => $item?->id,
            'arquivo' => $item !== null && !$isFalsePositive ? $item->file : $finding->normalizedFile,
            'linha_gabarito' => $item?->line,
            'linha_achado' => $finding?->line,
            'categoria' => $decision->countedCategory()->value,
            'resultado' => $decision->outcome->value,
            'distancia' => $decision->distance(),
            'indice_achado' => $finding?->index,
            'arquivo_informado' => $finding?->file,
            'erro_classificacao' => $decision->misclassification,
            'categoria_gabarito' => $item?->category->value,
            'caso_seguro' => $decision->safeCase?->reason,
            'observacao' => $note,
        ];
    }

    /** @return list<Run> por abordagem, execução e projeto */
    private function orderedRuns(): array
    {
        $runs = [];

        foreach ($this->result->approaches as $approach) {
            foreach ($this->result->executionsOf($approach) as $execution) {
                array_push($runs, ...$this->result->runsOf($approach, $execution));
            }
        }

        return $runs;
    }

    /** @return list<array{0: Run, 1: Decision}> */
    private function decisionRows(): array
    {
        $rows = [];

        foreach ($this->orderedRuns() as $run) {
            foreach ($run->match->decisions as $decision) {
                $rows[] = [$run, $decision];
            }
        }

        return $rows;
    }

    /**
     * Linhas de uma abordagem: para cada recorte (mesma posição nas listas de cada execução), as linhas de cada
     * execução e, com 2 ou mais execuções, as linhas "media" e "desvio_padrao". Colunas-chave são copiadas, colunas
     * estatísticas recebem média e desvio-padrão amostral (null se a métrica for null em alguma execução), e as
     * demais ficam null.
     *
     * @param array<int, list<array<string, int|float|string|bool|null>>> $rowsByExecution
     * @param list<string> $keyColumns
     * @param list<string> $statColumns
     * @return list<array<string, int|float|string|bool|null>>
     */
    private function withStatistics(Approach $approach, array $rowsByExecution, array $keyColumns, array $statColumns): array
    {
        $rows = [];
        $executions = array_keys($rowsByExecution);
        $groups = $executions === [] ? 0 : count($rowsByExecution[$executions[0]]);

        for ($i = 0; $i < $groups; $i++) {
            $values = [];

            foreach ($rowsByExecution as $execution => $executionRows) {
                $rows[] = self::prefix($approach, $execution) + $executionRows[$i];
                $values[] = $executionRows[$i];
            }

            if (count($executions) < 2) {
                continue;
            }

            $mean = self::prefix($approach, self::MEAN);
            $deviation = self::prefix($approach, self::STANDARD_DEVIATION);

            foreach (array_keys($values[0]) as $column) {
                if (in_array($column, $keyColumns, true)) {
                    $mean[$column] = $deviation[$column] = $values[0][$column];
                } elseif (in_array($column, $statColumns, true)) {
                    $series = array_map(fn (array $row) => $row[$column], $values);
                    $mean[$column] = Statistics::mean($series);
                    $deviation[$column] = Statistics::sampleStandardDeviation($series);
                } else {
                    $mean[$column] = $deviation[$column] = null;
                }
            }

            $rows[] = $mean;
            $rows[] = $deviation;
        }

        return $rows;
    }

    /** @return array{abordagem: string, modelo: string|null, execucao: int|string} */
    private static function prefix(Approach $approach, int|string $execution): array
    {
        return ['abordagem' => $approach->name, 'modelo' => $approach->model, 'execucao' => $execution];
    }

    /** @return array{vp: int, fp: int, fn: int, precision: float|null, recall: float|null, f1: float|null} */
    private static function metricValues(Counts $counts): array
    {
        return [
            'vp' => $counts->truePositives,
            'fp' => $counts->falsePositives,
            'fn' => $counts->falseNegatives,
            'precision' => $counts->precision(),
            'recall' => $counts->recall(),
            'f1' => $counts->f1(),
        ];
    }

    /** A origem declarada pelo achado bate com a do gabarito: mesmo arquivo e linha a ±3. */
    private static function originMatches(Decision $decision): bool
    {
        $expected = $decision->item->origin;
        $reported = $decision->finding->origin;

        return $expected !== null && $reported !== null
            && $decision->finding->normalizedOriginFile === PathNormalizer::normalize($expected->file)
            && abs($reported->line - $expected->line) <= Matcher::LINE_TOLERANCE;
    }

    private static function concordanceClass(bool $algorithm, bool $ai): string
    {
        return match (true) {
            $algorithm && $ai => self::BOTH,
            $algorithm => self::ONLY_ALGORITHM,
            $ai => self::ONLY_AI,
            default => self::NEITHER,
        };
    }

    /**
     * @param array<string, int|float|null> $counts
     * @return array<string, int|float|string|null>
     */
    private static function concordanceRow(Approach $ai, int|string $execution, int $total, array $counts): array
    {
        return [
            'modelo' => $ai->model,
            'execucao' => $execution,
            'itens' => $total,
            'ambos' => $counts[self::BOTH],
            'so_algoritmo' => $counts[self::ONLY_ALGORITHM],
            'so_ia' => $counts[self::ONLY_AI],
            'nenhuma' => $counts[self::NEITHER],
        ];
    }

    /**
     * @param array<string, int> $row
     * @return array<string, int|float|string|null>
     */
    private static function formatRow(Approach $ai, int|string $execution, array $row): array
    {
        return [
            'modelo' => $ai->model,
            'execucao' => $execution,
            ...$row,
            'taxa_falha_formato' => Counts::ratio($row['falhas_formato'], $row['projetos']),
            'taxa_recusa' => Counts::ratio($row['recusas'], $row['projetos']),
            'taxa_markdown' => Counts::ratio($row['validos_markdown'], $row['projetos']),
        ];
    }
}
