<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Report;

use Tcc\Enum\Severity;
use Tcc\Evaluation\Approach;
use Tcc\Evaluation\EvaluationResult;
use Tcc\Evaluation\GroundTruth\GroundTruth;
use Tcc\Evaluation\Metrics\Statistics;
use Tcc\Evaluation\SizeBand;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Gera o resumo.md: as tabelas prontas para o artigo, em português (vírgula decimal, "—" para indefinido).
 * Para a IA com 2 ou mais execuções, cada célula é "média ± desvio-padrão amostral"; os valores de cada execução
 * estão nos CSVs. Com uma execução só (o protocolo final), as células são os valores dela e o resumo não tem "±". Todos os números vêm das tabelas do Aggregator, nada é recalculado aqui (exceto a soma da matriz de
 * severidade e a taxa de concordância de severidade, derivadas da tabela concordancia_severidade).
 */
final class SummaryWriter
{
    private const RATIO_COLUMNS = ['precision', 'recall', 'f1', 'acerto_origem', 'taxa_falha_formato', 'taxa_recusa', 'taxa_markdown'];
    private const METRICS = ['vp' => 'VP', 'fp' => 'FP', 'fn' => 'FN', 'precision' => 'Precision', 'recall' => 'Recall', 'f1' => 'F1'];

    /** @param array<string, Table> $tables */
    public function __construct(
        private readonly EvaluationResult $result,
        private readonly array $tables,
        private readonly string $label,
    ) {
    }

    public function render(): string
    {
        $sections = [
            "# Resultados da avaliação: `$this->label`",
            '> Gerado por `bin/evaluate`. Regras de contagem e convenções em `docs/metodologia-avaliacao.md` (seções 2, 3 e '
            . '7). "—" = indefinido (divisão por zero). Totais = soma das contagens de todos os projetos. '
            . $this->executionsNote() . ' Os valores de cada projeto estão nos CSVs desta pasta, e cada VP, FP e FN está em '
            . '`decisoes.csv`.',
            $this->datasetSection(),
            $this->overallSection(),
            $this->groupSection('3. Por categoria', 'por_categoria', ['categoria' => 'Categoria', 'itens_gabarito' => 'Itens']),
            $this->groupSection('4. Por faixa de tamanho', 'por_faixa', [
                'faixa' => 'Faixa', 'projetos' => 'Projetos', 'linhas' => 'Linhas', 'itens_gabarito' => 'Itens',
            ], 'Faixas (seção 5.1 da metodologia): P < 500 linhas; M de 500 a 5.000; G > 5.000.'),
            $this->groupSection('5. Por tipo de fluxo', 'por_fluxo', ['fluxo' => 'Fluxo', 'itens_gabarito' => 'Itens'],
                'Só o recall é definido por tipo de fluxo (pelo `entre_arquivos` do gabarito). "FP pela origem do achado": '
                . 'FPs cujo achado declara a origem em outro arquivo (linha entre_arquivos) ou não (linha mesmo_arquivo). '
                . 'Acerto da origem: VPs entre arquivos cuja origem está no mesmo arquivo e a até 3 linhas de distância da '
                . 'origem do gabarito.',
                ['vp' => 'VP', 'fn' => 'FN', 'recall' => 'Recall', 'origem_correta' => 'Origem correta',
                    'acerto_origem' => 'Acerto da origem', 'fp_por_origem_do_achado' => 'FP pela origem do achado']),
            $this->groupSection('6. Por fonte do projeto', 'por_fonte', [
                'fonte' => 'Fonte', 'projetos' => 'Projetos', 'linhas' => 'Linhas', 'itens_gabarito' => 'Itens',
            ]),
            $this->concordanceSection(),
            $this->severitySection(),
            $this->secondarySection(),
            $this->warningsSection(),
        ];

        return implode("\n\n", array_filter($sections, fn (string $s) => $s !== '')) . "\n";
    }

    /**
     * Como ler as células da IA. Com uma execução por projeto (o protocolo final), não há média nem desvio-padrão, e o
     * resumo não fala deles; o "±" só aparece quando alguma abordagem tem 2 ou mais execuções.
     */
    private function executionsNote(): string
    {
        foreach ($this->result->approaches as $approach) {
            if (count($this->result->executionsOf($approach)) >= 2) {
                return 'Para a IA com 2 ou mais execuções, cada célula é **média ± desvio-padrão amostral** entre as '
                    . 'execuções, e os valores de cada execução estão nos CSVs.';
            }
        }

        return 'A IA tem uma execução por projeto: as células são os valores dessa execução, sem média nem desvio-padrão.';
    }

    private function datasetSection(): string
    {
        $bands = array_fill_keys(array_map(fn (SizeBand $b) => $b->value, SizeBand::cases()), 0);
        $items = 0;
        $crossFile = 0;
        $safeCases = 0;
        $lines = 0;

        foreach ($this->result->projects as $groundTruth) {
            $bands[$groundTruth->metrics->band->value]++;
            $items += count($groundTruth->items);
            $crossFile += $groundTruth->crossFileItems();
            $safeCases += count($groundTruth->safeCases);
            $lines += $groundTruth->metrics->lines;
        }

        $versions = array_values(array_unique(array_map(fn (GroundTruth $g) => (string) $g->version, $this->result->projects)));
        $text = "## 1. Conjunto avaliado\n\n" . self::table(
            ['Projetos', 'Linhas PHP', 'Itens do gabarito', 'Itens entre arquivos', 'Casos seguros', 'Faixa P', 'Faixa M', 'Faixa G'],
            [[
                self::count(count($this->result->projects)), self::count($lines), self::count($items),
                self::count($crossFile), self::count($safeCases), ...array_map(self::count(...), array_values($bands)),
            ]],
        );
        $text .= "\n\nVersões do gabarito: " . implode(', ', $versions) . '. Projetos: '
            . implode(', ', array_map(fn (GroundTruth $g) => "`$g->project`", $this->result->projects)) . '.';

        $rows = [];

        foreach ($this->result->approaches as $approach) {
            $executions = $this->result->executionsOf($approach);
            $rows[] = [$approach->label(), (string) count($executions), $approach->isAi() ? '—' : $this->algorithmVersions()];
        }

        return $text . "\n\n" . self::table(['Abordagem', 'Execuções', 'Versões (registros/algoritmo)'], $rows);
    }

    private function overallSection(): string
    {
        $header = ['Abordagem', 'Itens', ...array_values(self::METRICS)];
        $rows = [];
        $perExecution = '';

        foreach ($this->result->approaches as $approach) {
            $total = ['categoria' => Aggregator::TOTAL];

            foreach ($this->displayRows('por_categoria', $approach, $total, ['itens_gabarito'], array_keys(self::METRICS)) as $row) {
                $rows[] = [$this->approachLabel($approach), ...$row];
            }

            if (count($this->result->executionsOf($approach)) >= 2) {
                $executionRows = [];

                foreach ($this->result->executionsOf($approach) as $execution) {
                    $row = $this->find('por_categoria', $approach, $execution, $total);
                    $executionRows[] = [(string) $execution, ...array_map(
                        fn (string $column) => self::value($column, $row[$column]),
                        array_keys(self::METRICS),
                    )];
                }

                $perExecution .= "\n\n### {$approach->label()}: por execução\n\n"
                    . self::table(['Execução', ...array_values(self::METRICS)], $executionRows);
            }
        }

        return "## 2. Resultado geral\n\n" . self::table($header, $rows) . $perExecution;
    }

    /**
     * Uma tabela por abordagem com os recortes da tabela (categoria, faixa, fluxo ou fonte).
     *
     * @param array<string, string> $keys colunas-chave => título
     * @param array<string, string>|null $metrics colunas de métrica => título (padrão: VP, FP, FN, P, R, F1)
     */
    private function groupSection(string $title, string $tableName, array $keys, string $note = '', ?array $metrics = null): string
    {
        $metrics ??= self::METRICS;
        $text = "## $title" . ($note === '' ? '' : "\n\n$note");

        foreach ($this->result->approaches as $approach) {
            $rows = $this->displayRows($tableName, $approach, [], array_keys($keys), array_keys($metrics));
            $text .= "\n\n### {$this->approachLabel($approach)}\n\n"
                . self::table([...array_values($keys), ...array_values($metrics)], $rows);
        }

        return $text;
    }

    private function concordanceSection(): string
    {
        $rows = [];

        foreach ($this->tables['concordancia_resumo']->rows() as $row) {
            $executions = count($this->result->executionsOf(Approach::ai($row['modelo'])));
            $base = match ($row['execucao']) {
                Aggregator::MAJORITY => "maioria (VP em ≥ " . (intdiv($executions, 2) + 1) . " de $executions execuções)",
                Aggregator::MEAN => 'por execução: média',
                Aggregator::STANDARD_DEVIATION => 'por execução: desvio-padrão',
                default => "execução {$row['execucao']}",
            };
            $rows[] = [
                "IA ({$row['modelo']})",
                $base,
                self::count($row['itens']),
                ...array_map(fn (string $c) => self::count($row[$c]), ['ambos', 'so_algoritmo', 'so_ia', 'nenhuma']),
            ];
        }

        if ($rows === []) {
            return "## 7. Concordância entre abordagens\n\nNão calculada: é preciso avaliar o algoritmo e a IA juntos.";
        }

        return "## 7. Concordância entre abordagens\n\nPor item do gabarito: encontrado por ambas, só pelo algoritmo, só "
            . "pela IA ou por nenhuma. Base principal: maioria das execuções da IA (detalhe por item em "
            . "`concordancia.csv`).\n\n"
            . self::table(['Modelo', 'Base', 'Itens', 'Ambos', 'Só algoritmo', 'Só IA', 'Nenhuma'], $rows);
    }

    private function severitySection(): string
    {
        $text = '';

        foreach ($this->result->aiApproaches() as $ai) {
            $sum = [];
            $agreement = [];
            $severities = array_map(fn (Severity $s) => $s->value, Severity::cases());

            foreach ($this->result->executionsOf($ai) as $execution) {
                $total = 0;
                $diagonal = 0;

                foreach ($this->tables['concordancia_severidade']->rows() as $row) {
                    if ($row['modelo'] !== $ai->model || $row['execucao'] !== $execution) {
                        continue;
                    }

                    $sum[$row['severidade_algoritmo']][$row['severidade_ia']] =
                        ($sum[$row['severidade_algoritmo']][$row['severidade_ia']] ?? 0) + $row['quantidade'];
                    $total += $row['quantidade'];
                    $diagonal += $row['severidade_algoritmo'] === $row['severidade_ia'] ? $row['quantidade'] : 0;
                }

                $agreement[$execution] = $total === 0 ? null : $diagonal / $total;
            }

            if ($sum === []) {
                continue;
            }

            $rows = [];

            foreach ($severities as $algorithmSeverity) {
                $rows[] = [$algorithmSeverity, ...array_map(
                    fn (string $aiSeverity) => self::count($sum[$algorithmSeverity][$aiSeverity] ?? 0),
                    $severities,
                )];
            }

            $rates = implode('; ', array_map(
                fn (int $execution, ?float $rate) => "execução $execution: " . self::ratio($rate),
                array_keys($agreement),
                array_values($agreement),
            ));

            if (count($agreement) >= 2) {
                $rates .= '; média ± dp: ' . self::ratio(Statistics::mean(array_values($agreement))) . ' ± '
                    . self::ratio(Statistics::sampleStandardDeviation(array_values($agreement)));
            }

            $text .= "\n\n### Algoritmo x {$ai->label()}\n\nLinhas: severidade do algoritmo; colunas: severidade da IA "
                . '(soma das execuções; cada item conta uma vez por execução em que as duas acertaram).'
                . "\n\n" . self::table(['Algoritmo \\ IA', ...$severities], $rows)
                . "\n\nTaxa de concordância (diagonal / total): $rates.";
        }

        if ($text === '') {
            return '';
        }

        return "## 8. Concordância de severidade (itens que as duas abordagens acertaram)$text";
    }

    private function secondarySection(): string
    {
        $columns = [
            'achados_validos' => 'Achados válidos', 'duplicatas' => 'Duplicatas', 'erros_classificacao' => 'Erros de classificação',
            'fora_escopo' => 'Fora do escopo', 'fp_casos_seguros' => 'FP em casos seguros', 'quase_acertos' => 'Quase acertos',
        ];
        $rows = [];

        foreach ($this->result->approaches as $approach) {
            foreach ($this->displayRows('secundarias', $approach, [], [], array_keys($columns)) as $row) {
                $rows[] = [$this->approachLabel($approach), ...$row];
            }
        }

        $text = "## 9. Métricas secundárias\n\n" . self::table(['Abordagem', ...array_values($columns)], $rows);
        $formatRows = [];

        foreach ($this->tables['formato_ia']->rows() as $row) {
            $formatRows[] = [
                "IA ({$row['modelo']})",
                $row['execucao'] === Aggregator::SUM ? 'todas' : (string) $row['execucao'],
                ...array_map(
                    fn (string $c) => self::value($c, $row[$c]),
                    ['projetos', 'validos', 'validos_markdown', 'falhas_formato', 'recusas', 'sem_registro', 'tentativas', 'taxa_falha_formato'],
                ),
            ];
        }

        if ($formatRows !== []) {
            $text .= "\n\n### Formato das respostas da IA (registros da tarefa 05)\n\nFalha de formato e recusa contam como "
                . '`"achados": []` (todos os itens viram FN).' . "\n\n" . self::table(
                    ['Modelo', 'Execução', 'Projetos', 'Válidos', 'Em bloco Markdown', 'Falha de formato', 'Recusa',
                        'Sem registro', 'Tentativas', 'Taxa de falha de formato'],
                    $formatRows,
                );
        }

        return $text;
    }

    private function warningsSection(): string
    {
        $warnings = $this->result->warnings === []
            ? 'Nenhum.'
            : implode("\n", array_map(fn (string $w) => '- ' . str_replace("\n", ' ', $w), $this->result->warnings));

        return "## 10. Avisos\n\n$warnings\n\nEntradas usadas (SHA-256 de cada gabarito, saída e registro): `metricas.json`.";
    }

    /**
     * Linhas formatadas de uma abordagem numa tabela: a execução única, ou "média ± dp" quando há 2 ou mais execuções
     * (a linha "desvio_padrao" vem sempre logo depois da linha "media", ver Aggregator::withStatistics).
     *
     * @param array<string, int|string> $where filtro adicional (ex.: categoria = TOTAL)
     * @param list<string> $keyColumns colunas exibidas como estão (ex.: categoria, itens)
     * @param list<string> $statColumns colunas exibidas como valor ou "média ± dp"
     * @return list<list<string>>
     */
    private function displayRows(string $tableName, Approach $approach, array $where, array $keyColumns, array $statColumns): array
    {
        $executions = $this->result->executionsOf($approach);
        $multiple = count($executions) >= 2;
        $target = $multiple ? Aggregator::MEAN : $executions[0];
        $tableRows = $this->tables[$tableName]->rows();
        $rows = [];

        foreach ($tableRows as $position => $row) {
            if ($row['abordagem'] !== $approach->name || $row['modelo'] !== $approach->model || $row['execucao'] !== $target) {
                continue;
            }

            foreach ($where as $column => $value) {
                if ($row[$column] !== $value) {
                    continue 2;
                }
            }

            $deviation = $multiple ? $tableRows[$position + 1] : null;
            $cells = array_map(fn (string $column) => self::value($column, $row[$column]), $keyColumns);

            foreach ($statColumns as $column) {
                $cells[] = $deviation === null || $row[$column] === null
                    ? self::value($column, $row[$column])
                    : self::value($column, $row[$column]) . ' ± ' . self::value($column, $deviation[$column], true);
            }

            $rows[] = $cells;
        }

        return $rows;
    }

    /**
     * @param array<string, int|string> $where
     * @return array<string, int|float|string|bool|null>
     */
    private function find(string $tableName, Approach $approach, int|string $execution, array $where): array
    {
        foreach ($this->tables[$tableName]->rows() as $row) {
            if ($row['abordagem'] === $approach->name && $row['modelo'] === $approach->model && $row['execucao'] === $execution
                && array_intersect_assoc($where, $row) === $where) {
                return $row;
            }
        }

        return [];
    }

    private function approachLabel(Approach $approach): string
    {
        $executions = count($this->result->executionsOf($approach));

        return $executions >= 2 ? "{$approach->label()}, média ± dp ($executions execuções)" : $approach->label();
    }

    private function algorithmVersions(): string
    {
        $descriptions = [];

        foreach ($this->result->algorithmRecords as $record) {
            $versions = is_array($record['versoes_ferramentas']) ? $record['versoes_ferramentas'] : [];
            ksort($versions);
            $commit = is_string($record['commit']) ? substr($record['commit'], 0, 12) : 'desconhecido';
            $descriptions[] = "commit $commit"
                . ($record['alteracoes_nao_commitadas'] === true ? ' (com alterações não commitadas)' : '')
                . ($versions === [] ? '' : '; ' . implode('; ', array_map(
                    fn (string $tool, mixed $version) => "$tool " . (is_string($version) ? $version : '?'),
                    array_keys($versions),
                    array_values($versions),
                )));
        }

        $descriptions = array_values(array_unique($descriptions));

        return $descriptions === [] ? 'sem registro' : implode(' / ', $descriptions);
    }

    private static function value(string $column, int|float|string|bool|null $value, bool $deviation = false): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (in_array($column, self::RATIO_COLUMNS, true)) {
            return self::ratio($value === null ? null : (float) $value);
        }

        return $deviation && is_float($value) ? self::number($value, 2) : self::count($value);
    }

    private static function count(int|float|bool|null $value): string
    {
        return match (true) {
            $value === null => '—',
            is_bool($value) => $value ? 'sim' : 'não',
            is_int($value) => number_format($value, 0, ',', '.'),
            default => self::number($value, 2),
        };
    }

    private static function ratio(?float $value): string
    {
        return $value === null ? '—' : self::number($value, 3);
    }

    private static function number(float $value, int $decimals): string
    {
        return number_format($value, $decimals, ',', '.');
    }

    /**
     * @param list<string> $header
     * @param list<list<string>> $rows
     */
    private static function table(array $header, array $rows): string
    {
        $escape = fn (string $cell): string => str_replace(['|', "\n"], ['\|', ' '], $cell);
        $lines = [
            '| ' . implode(' | ', array_map($escape, $header)) . ' |',
            '|' . str_repeat('---|', count($header)),
        ];

        foreach ($rows as $row) {
            $lines[] = '| ' . implode(' | ', array_map($escape, $row)) . ' |';
        }

        return implode("\n", $lines);
    }
}
