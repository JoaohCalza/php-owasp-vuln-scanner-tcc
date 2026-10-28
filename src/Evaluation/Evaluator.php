<?php

declare(strict_types=1);

namespace Tcc\Evaluation;

use JsonException;
use Tcc\Evaluation\GroundTruth\GroundTruth;
use Tcc\Evaluation\GroundTruth\GroundTruthValidator;
use Tcc\Evaluation\Matching\Matcher;
use Tcc\Evaluation\Output\OutputValidator;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Lê a pasta dos experimentos (estrutura em experimentos/README.md), valida tudo e casa cada saída com o gabarito:
 * - gabaritos/<projeto>.json, conferidos contra projetos/<projeto>/ (arquivos, linhas e métricas);
 * - saidas/algoritmo/<projeto>.json (uma execução);
 * - saidas/ia/<modelo>/<projeto>/execucao-<n>.json e o registro registros/ia/<modelo>/<projeto>/execucao-<n>.json.
 *
 * Regras de completude (docs/metodologia-avaliacao.md, seção 7): a comparação só vale sobre o mesmo conjunto de
 * projetos. Se uma abordagem tem saída para algum projeto avaliado, precisa ter para todos, e a IA precisa ter as
 * mesmas execuções em todos. Faltou algo, gabarito inválido ou saída fora do formato → EvaluationException, sem
 * nenhuma correção silenciosa. Para avaliar só uma parte, use a lista de projetos (--projetos no bin/evaluate).
 *
 * Isolamento: este código lê as saídas das duas abordagens só para compará-las. Nada aqui é enviado à IA.
 */
final class Evaluator
{
    private const EXECUTION_FILE = '/^execucao-([1-9][0-9]*)\.json$/';

    public function __construct(
        private readonly GroundTruthValidator $groundTruthValidator = new GroundTruthValidator(),
        private readonly OutputValidator $outputValidator = new OutputValidator(),
        private readonly Matcher $matcher = new Matcher(),
    ) {
    }

    /**
     * @param list<string>|null $onlyProjects avaliar só estes projetos (null = todos os gabaritos)
     * @param list<string>|null $onlyModels avaliar só estes modelos de IA (null = todos de saidas/ia/)
     * @throws EvaluationException
     */
    public function evaluate(string $baseDir, ?array $onlyProjects = null, ?array $onlyModels = null): EvaluationResult
    {
        $base = rtrim(str_replace('\\', '/', $baseDir), '/');
        $problems = [];
        $warnings = [];
        $hashes = [];

        $projects = $this->groundTruths($base, $onlyProjects, $problems, $warnings, $hashes);
        $names = array_map(fn (GroundTruth $groundTruth) => $groundTruth->project, $projects);
        $plan = $problems === [] ? $this->plan($base, $names, $onlyModels, $problems, $warnings) : [];

        if ($problems === [] && $plan === []) {
            $problems[] = 'nenhuma saída para avaliar em saidas/algoritmo/ ou saidas/ia/';
        }

        if ($problems !== []) {
            throw new EvaluationException($problems);
        }

        $runs = [];
        $missingRecords = [];

        foreach ($plan as [$approach, $executions]) {
            foreach ($projects as $groundTruth) {
                foreach ($executions as $execution) {
                    $path = $this->outputPath($approach, $groundTruth->project, $execution);
                    $output = $this->outputValidator->validateFile("$base/$path", $approach->name);

                    if (!$output->isValid()) {
                        $problems[] = "$path está fora do formato: " . implode('; ', $output->errors);

                        continue;
                    }

                    foreach ($output->warnings as $warning) {
                        $warnings[] = "$path: $warning";
                    }

                    $hashes[$path] = Files::sha256("$base/$path");
                    $record = null;

                    if ($approach->isAi()) {
                        $project = $groundTruth->project;
                        $record = $this->record($base, $approach, $project, $execution, $warnings, $hashes);

                        if ($record === null) {
                            $missingRecords[$approach->label()] = ($missingRecords[$approach->label()] ?? 0) + 1;
                        } elseif ($record->isFailure() && ($output->findings !== [] || $output->outOfScope !== [])) {
                            $warnings[] = "$path: o registro diz $record->formatStatus, mas a saída tem achados";
                        }
                    }

                    $match = $this->matcher->match(
                        $groundTruth->items,
                        $output->findings,
                        $output->outOfScope,
                        $groundTruth->safeCases,
                    );
                    $runs[] = new Run($groundTruth, $approach, $execution, $path, $output, $match, $record);
                }
            }
        }

        if ($problems !== []) {
            throw new EvaluationException($problems);
        }

        foreach ($missingRecords as $label => $count) {
            $warnings[] = "$label: $count execução(ões) sem registro em registros/ia/ (status de formato desconhecido)";
        }

        $approaches = array_map(fn (array $entry) => $entry[0], $plan);
        $executions = [];

        foreach ($plan as [$approach, $list]) {
            $executions[$approach->key()] = $list;
        }

        $algorithmRecords = isset($executions[Approach::ALGORITHM])
            ? $this->algorithmRecords($base, $names, $warnings, $hashes)
            : [];
        ksort($hashes, SORT_STRING);

        return new EvaluationResult($projects, $approaches, $executions, $runs, $hashes, $algorithmRecords, $warnings);
    }

    /**
     * @param list<string>|null $only
     * @param list<string> $problems
     * @param list<string> $warnings
     * @param array<string, string> $hashes
     * @return list<GroundTruth>
     */
    private function groundTruths(string $base, ?array $only, array &$problems, array &$warnings, array &$hashes): array
    {
        $names = [];

        foreach (self::entries("$base/gabaritos") as $entry) {
            if (str_ends_with($entry, '.json') && is_file("$base/gabaritos/$entry")) {
                $names[] = substr($entry, 0, -5);
            }
        }

        if ($names === []) {
            $problems[] = "nenhum gabarito em $base/gabaritos/";

            return [];
        }

        if ($only !== null) {
            foreach (array_diff($only, $names) as $missing) {
                $problems[] = "projeto sem gabarito: $missing (gabaritos/$missing.json)";
            }

            $names = array_values(array_intersect($names, $only));
        }

        $projects = [];

        foreach ($names as $name) {
            $relative = "gabaritos/$name.json";
            $validation = $this->groundTruthValidator->validateFile("$base/$relative", "$base/projetos/$name");

            foreach ($validation->errors as $error) {
                $problems[] = "$relative: $error";
            }

            foreach ($validation->warnings as $warning) {
                $warnings[] = "$relative: $warning";
            }

            if ($validation->groundTruth === null) {
                continue;
            }

            if ($validation->groundTruth->metrics === null) {
                $problems[] = "$relative: \"metricas\" não calculadas (a faixa é usada nas métricas por faixa); "
                    . "rode php bin/project-stats projetos/$name --gabarito $relative --gravar";

                continue;
            }

            $hashes[$relative] = Files::sha256("$base/$relative");
            $projects[] = $validation->groundTruth;
        }

        return $projects;
    }

    /**
     * Quais abordagens e execuções avaliar, com as regras de completude.
     *
     * @param list<string> $projects
     * @param list<string>|null $onlyModels
     * @param list<string> $problems
     * @param list<string> $warnings
     * @return list<array{0: Approach, 1: list<int>}>
     */
    private function plan(string $base, array $projects, ?array $onlyModels, array &$problems, array &$warnings): array
    {
        $plan = [];
        $available = [];

        foreach (self::entries("$base/saidas/algoritmo") as $entry) {
            if (str_ends_with($entry, '.json')) {
                $available[] = substr($entry, 0, -5);
            }
        }

        $present = array_values(array_intersect($projects, $available));

        if ($present === []) {
            $warnings[] = 'nenhuma saída do algoritmo para os projetos avaliados (saidas/algoritmo/): '
                . 'o algoritmo não foi avaliado';
        } else {
            foreach (array_diff($projects, $present) as $missing) {
                $problems[] = "falta a saída do algoritmo: saidas/algoritmo/$missing.json";
            }

            $plan[] = [Approach::algorithm(), [1]];
        }

        $models = array_values(array_filter(
            self::entries("$base/saidas/ia"),
            fn (string $entry) => is_dir("$base/saidas/ia/$entry"),
        ));

        if ($onlyModels !== null) {
            foreach (array_diff($onlyModels, $models) as $missing) {
                $problems[] = "modelo sem saídas: saidas/ia/$missing/";
            }

            $models = array_values(array_intersect($models, $onlyModels));
        }

        foreach ($models as $model) {
            $byProject = [];

            foreach ($projects as $project) {
                $byProject[$project] = [];

                foreach (self::entries("$base/saidas/ia/$model/$project") as $entry) {
                    if (preg_match(self::EXECUTION_FILE, $entry, $match) === 1) {
                        $byProject[$project][] = (int) $match[1];
                    }
                }
            }

            $all = array_values(array_unique(array_merge(...array_values($byProject))));
            sort($all);

            if ($all === []) {
                $warnings[] = "modelo $model sem saídas para os projetos avaliados: não foi avaliado";

                continue;
            }

            foreach ($byProject as $project => $found) {
                foreach (array_diff($all, $found) as $execution) {
                    $problems[] = "falta a execução $execution da IA ($model) no projeto $project: "
                        . "saidas/ia/$model/$project/execucao-$execution.json";
                }
            }

            $plan[] = [Approach::ai($model), $all];
        }

        return $plan;
    }

    /**
     * @param list<string> $warnings
     * @param array<string, string> $hashes
     */
    private function record(
        string $base,
        Approach $approach,
        string $project,
        int $execution,
        array &$warnings,
        array &$hashes,
    ): ?ExecutionRecord {
        $relative = "registros/ia/$approach->model/$project/execucao-$execution.json";

        if (!is_file("$base/$relative")) {
            return null;
        }

        try {
            $data = json_decode(Files::read("$base/$relative"), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $data = null;
        }

        if (!is_array($data)) {
            $warnings[] = "$relative: registro ilegível (não é um objeto JSON); status de formato desconhecido";

            return null;
        }

        $status = $data['status_formato'] ?? null;
        $attempts = $data['tentativas'] ?? null;

        if (!in_array($status, ExecutionRecord::STATUSES, true)) {
            $warnings[] = "$relative: \"status_formato\" ausente ou inválido (esperado: "
                . implode(', ', ExecutionRecord::STATUSES) . ')';
            $status = null;
        }

        if (!is_int($attempts) || $attempts < 1) {
            $warnings[] = "$relative: \"tentativas\" ausente ou inválido";
            $attempts = null;
        }

        $hashes[$relative] = Files::sha256("$base/$relative");

        return new ExecutionRecord($status, $attempts);
    }

    /**
     * Registros do bin/run-algorithm (commit, versões das ferramentas) dos projetos avaliados.
     *
     * @param list<string> $projects
     * @param list<string> $warnings
     * @param array<string, string> $hashes
     * @return list<array<string, mixed>>
     */
    private function algorithmRecords(string $base, array $projects, array &$warnings, array &$hashes): array
    {
        $records = [];
        $missing = [];

        foreach ($projects as $project) {
            $relative = "registros/algoritmo/$project.json";

            try {
                $data = is_file("$base/$relative")
                    ? json_decode(Files::read("$base/$relative"), true, 512, JSON_THROW_ON_ERROR)
                    : null;
            } catch (JsonException) {
                $data = null;
            }

            if (!is_array($data)) {
                $missing[] = $project;

                continue;
            }

            $hashes[$relative] = Files::sha256("$base/$relative");
            $records[] = [
                'projeto' => $project,
                'commit' => $data['commit'] ?? null,
                'alteracoes_nao_commitadas' => $data['alteracoes_nao_commitadas'] ?? null,
                'versoes_ferramentas' => $data['versoes_ferramentas'] ?? null,
                'php' => $data['php'] ?? null,
            ];
        }

        if ($missing !== []) {
            $warnings[] = 'saídas do algoritmo sem registro legível em registros/algoritmo/ (versões e commit '
                . 'desconhecidos): ' . implode(', ', $missing);
        }

        $withCommit = array_filter($records, fn (array $r) => is_string($r['commit']) && $r['commit'] !== '');
        $commits = array_values(array_unique(array_column($withCommit, 'commit')));

        if (count($commits) > 1) {
            $warnings[] = 'as saídas do algoritmo vieram de commits diferentes: ' . implode(', ', $commits);
        }

        if (count($withCommit) < count($records)) {
            $warnings[] = 'saídas do algoritmo sem commit registrado (git indisponível na execução; não reproduzíveis '
                . 'pelo commit): ' . implode(', ', array_column(array_diff_key($records, $withCommit), 'projeto'));
        }

        $dirty = array_filter($records, fn (array $r) => ($r['alteracoes_nao_commitadas'] ?? false) === true);

        if ($dirty !== []) {
            $warnings[] = 'saídas do algoritmo geradas com alterações não commitadas no código (não reproduzíveis pelo '
                . 'commit): ' . implode(', ', array_column($dirty, 'projeto'));
        }

        return $records;
    }

    private function outputPath(Approach $approach, string $project, int $execution): string
    {
        return $approach->isAi()
            ? "saidas/ia/$approach->model/$project/execucao-$execution.json"
            : "saidas/algoritmo/$project.json";
    }

    /** @return list<string> nomes na pasta, em ordem de bytes (vazio se a pasta não existe) */
    private static function entries(string $dir): array
    {
        if (!is_dir($dir)) {
            return [];
        }

        $entries = array_values(array_filter(
            scandir($dir) ?: [],
            fn (string $entry) => $entry !== '.' && $entry !== '..' && !str_starts_with($entry, '.'),
        ));
        usort($entries, strcmp(...));

        return $entries;
    }
}
