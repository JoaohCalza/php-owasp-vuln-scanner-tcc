<?php

declare(strict_types=1);

namespace Tcc\Evaluation\GroundTruth;

use JsonException;
use stdClass;
use Tcc\Enum\Category;
use Tcc\Evaluation\Matching\Matcher;
use Tcc\Evaluation\PathNormalizer;
use Tcc\Evaluation\SizeBand;
use Tcc\Evaluation\Stats\ProjectStatsCalculator;
use Tcc\Location;
use Tcc\ProjectFiles;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Valida um gabarito no formato de docs/metodologia-avaliacao.md, seção 6. Erros (o gabarito não pode ser usado):
 * - campos obrigatórios ausentes ou com tipo errado; "projeto" diferente do nome do arquivo ou fora do padrão
 *   (minúsculas, dígitos e hífen);
 * - categoria fora das 8 do escopo; CWE que não pertence à categoria;
 * - ids repetidos; dois itens no mesmo sink (arquivo + linha + categoria);
 * - caminho fora da forma canônica (sem "./", "\" ou "//"); arquivo que não existe no projeto ou não está no conjunto
 *   analisado (filtro de Tcc\ProjectFiles); linha fora do arquivo;
 * - "origem" ausente quando "entre_arquivos" é true; origem em outro arquivo com "entre_arquivos" false;
 *   "origem" ou "entre_arquivos": true nas categorias 7 e 8 (sem fluxo, como no formato de saída);
 * - caso seguro no mesmo local e categoria de uma vulnerabilidade;
 * - "metricas" incoerentes (faixa x linhas, fluxos x itens) ou desatualizadas (diferentes do bin/project-stats).
 * Avisos (não bloqueiam): "metricas" null, campos extras, itens da mesma categoria a ±3 linhas um do outro,
 * "entre_arquivos" true com a origem no mesmo arquivo do sink.
 * As conferências de arquivo, linha e métricas só são feitas quando a pasta do projeto é informada.
 */
final class GroundTruthValidator
{
    public const PROJECT_NAME_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    private const TOP_LEVEL_FIELDS = [
        'projeto', 'fonte', 'versao_gabarito', 'metricas', 'observacoes', 'vulnerabilidades', 'casos_seguros',
    ];
    private const ITEM_FIELDS = ['id', 'categoria', 'cwe', 'arquivo', 'linha', 'entre_arquivos', 'origem', 'observacao'];
    private const SAFE_CASE_FIELDS = ['arquivo', 'linha', 'categoria', 'motivo'];
    private const METRICS_FIELDS = ['arquivos', 'linhas', 'fluxos_entre_arquivos', 'profundidade_include', 'faixa'];

    /** @var list<string> */
    private array $errors = [];

    /** @var list<string> */
    private array $warnings = [];

    /** @var array<string, int>|null linhas de cada arquivo do conjunto analisado (null sem a pasta do projeto) */
    private ?array $lineCounts = null;

    public function __construct(
        private readonly ProjectStatsCalculator $statsCalculator = new ProjectStatsCalculator(),
    ) {
    }

    /** O nome esperado do projeto vem do nome do arquivo (<projeto>.json). */
    public function validateFile(string $path, ?string $projectDir): GroundTruthValidation
    {
        $json = is_file($path) ? file_get_contents($path) : false;

        if ($json === false) {
            return new GroundTruthValidation(["não foi possível ler $path"], [], null);
        }

        return $this->validateJson($json, $projectDir, basename($path, '.json'));
    }

    public function validateJson(string $json, ?string $projectDir, ?string $expectedProject = null): GroundTruthValidation
    {
        $this->errors = [];
        $this->warnings = [];
        $this->lineCounts = null;

        try {
            $data = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            return new GroundTruthValidation(['JSON inválido: ' . $e->getMessage()], [], null);
        }

        if (!$data instanceof stdClass) {
            return new GroundTruthValidation(['o gabarito deve ser um objeto JSON'], [], null);
        }

        if ($projectDir !== null) {
            if (is_dir($projectDir)) {
                $this->lineCounts = [];

                foreach (ProjectFiles::list($projectDir) as $file) {
                    $this->lineCounts[$file] = ProjectFiles::countLines((string) file_get_contents("$projectDir/$file"));
                }
            } else {
                $this->errors[] = "pasta do projeto não encontrada: $projectDir";
            }
        }

        $fields = get_object_vars($data);
        $project = $this->text($fields, 'projeto', 'gabarito');

        if ($project !== null && preg_match(self::PROJECT_NAME_PATTERN, $project) !== 1) {
            $this->errors[] = "\"projeto\" deve ter só letras minúsculas, dígitos e hífen: \"$project\"";
        }

        if ($project !== null && $expectedProject !== null && $project !== $expectedProject) {
            $this->errors[] = "\"projeto\" é \"$project\", mas o arquivo se chama $expectedProject.json";
        }

        $source = $this->text($fields, 'fonte', 'gabarito');
        $version = $fields['versao_gabarito'] ?? null;

        if (!is_int($version) || $version < 1) {
            $this->errors[] = '"versao_gabarito" deve ser inteiro maior ou igual a 1';
        }

        $observations = $this->observations($fields);
        $items = $this->list($fields, 'vulnerabilidades', $this->item(...));
        $safeCases = $this->list($fields, 'casos_seguros', $this->safeCase(...));
        $this->crossChecks($items, $safeCases);
        $metrics = $this->metrics($fields, $items, $projectDir);

        foreach (array_diff(array_keys($fields), self::TOP_LEVEL_FIELDS) as $extra) {
            $this->warnings[] = "campo extra ignorado: \"$extra\"";
        }

        if ($this->errors !== []) {
            return new GroundTruthValidation($this->errors, $this->warnings, null);
        }

        return new GroundTruthValidation(
            [],
            $this->warnings,
            new GroundTruth($project, $source, $version, $metrics, $items, $safeCases, $observations),
        );
    }

    /**
     * @param array<string, mixed> $fields
     * @param callable(mixed, int): (GroundTruthItem|SafeCase|null) $parse
     * @return list<GroundTruthItem>|list<SafeCase>
     */
    private function list(array $fields, string $name, callable $parse): array
    {
        if (!array_key_exists($name, $fields)) {
            $this->errors[] = "campo obrigatório ausente: \"$name\" (use [] se não houver nenhum)";

            return [];
        }

        if (!is_array($fields[$name])) {
            $this->errors[] = "\"$name\" deve ser uma lista";

            return [];
        }

        $parsed = [];

        foreach (array_values($fields[$name]) as $position => $raw) {
            $value = $parse($raw, $position);

            if ($value !== null) {
                $parsed[] = $value;
            }
        }

        return $parsed;
    }

    private function item(mixed $raw, int $position): ?GroundTruthItem
    {
        $where = 'vulnerabilidade nº ' . ($position + 1);

        if (!$raw instanceof stdClass) {
            $this->errors[] = "$where: deve ser um objeto JSON";

            return null;
        }

        $fields = get_object_vars($raw);
        $errorsBefore = count($this->errors);
        $id = $this->text($fields, 'id', $where);
        $where .= $id === null ? '' : " (id $id)";
        $category = $this->category($fields, $where);
        $cwe = $fields['cwe'] ?? null;

        if (!is_int($cwe)) {
            $this->errors[] = "$where: \"cwe\" deve ser inteiro";
        } elseif ($category !== null && !in_array($cwe, $category->acceptedCwes(), true)) {
            $this->errors[] = "$where: CWE-$cwe não pertence a {$category->value} (aceitos: "
                . implode(', ', $category->acceptedCwes()) . ')';
        }

        $location = $this->location($fields, $where);
        $crossFile = $fields['entre_arquivos'] ?? null;

        if (!is_bool($crossFile)) {
            $this->errors[] = "$where: \"entre_arquivos\" deve ser true ou false";
        }

        $origin = $this->origin($fields, $where, $category, $crossFile, $location);
        $note = $fields['observacao'] ?? '';

        if (!is_string($note)) {
            $this->errors[] = "$where: \"observacao\" deve ser texto";
        }

        foreach (array_diff(array_keys($fields), self::ITEM_FIELDS) as $extra) {
            $this->warnings[] = "$where: campo extra ignorado: \"$extra\"";
        }

        if (count($this->errors) > $errorsBefore) {
            return null;
        }

        return new GroundTruthItem(
            $position,
            $id,
            $category,
            $cwe,
            $location->file,
            $location->line,
            $crossFile,
            $origin,
            $note,
        );
    }

    private function safeCase(mixed $raw, int $position): ?SafeCase
    {
        $where = 'caso seguro nº ' . ($position + 1);

        if (!$raw instanceof stdClass) {
            $this->errors[] = "$where: deve ser um objeto JSON";

            return null;
        }

        $fields = get_object_vars($raw);
        $errorsBefore = count($this->errors);
        $location = $this->location($fields, $where);
        $category = $this->category($fields, $where);
        $reason = $this->text($fields, 'motivo', $where);

        foreach (array_diff(array_keys($fields), self::SAFE_CASE_FIELDS) as $extra) {
            $this->warnings[] = "$where: campo extra ignorado: \"$extra\"";
        }

        if (count($this->errors) > $errorsBefore) {
            return null;
        }

        return new SafeCase($location->file, $location->line, $category, $reason);
    }

    /** @param array<string, mixed> $fields */
    private function category(array $fields, string $where): ?Category
    {
        $value = $fields['categoria'] ?? null;
        $category = is_string($value) ? Category::tryFrom($value) : null;

        if ($category === null) {
            $this->errors[] = "$where: \"categoria\" deve ser uma das 8 do escopo ("
                . implode(', ', array_map(fn (Category $c) => $c->value, Category::cases())) . ')';
        }

        return $category;
    }

    /**
     * "arquivo" + "linha": caminho canônico, arquivo do conjunto analisado e linha dentro dele.
     *
     * @param array<string, mixed> $fields
     */
    private function location(array $fields, string $where, string $prefix = ''): ?Location
    {
        $file = $fields['arquivo'] ?? null;
        $line = $fields['linha'] ?? null;
        $valid = true;

        if (!is_string($file) || trim($file) === '') {
            $this->errors[] = "$where: \"{$prefix}arquivo\" deve ser texto não vazio";
            $valid = false;
        } elseif (PathNormalizer::normalize($file) !== $file) {
            $this->errors[] = "$where: \"{$prefix}arquivo\" deve estar na forma canônica, relativo à raiz e com \"/\" ("
                . "\"" . PathNormalizer::normalize($file) . "\" em vez de \"$file\")";
            $valid = false;
        }

        if (!is_int($line) || $line < 1) {
            $this->errors[] = "$where: \"{$prefix}linha\" deve ser inteiro maior ou igual a 1";
            $valid = false;
        }

        if (!$valid) {
            return null;
        }

        if ($this->lineCounts !== null) {
            if (!isset($this->lineCounts[$file])) {
                $this->errors[] = "$where: \"{$prefix}arquivo\" $file não existe no projeto ou está fora do conjunto "
                    . 'analisado (filtro de Tcc\ProjectFiles)';

                return null;
            }

            if ($line > $this->lineCounts[$file]) {
                $this->errors[] = "$where: \"{$prefix}linha\" $line fora do arquivo $file ({$this->lineCounts[$file]} linhas)";

                return null;
            }
        }

        return new Location($file, $line);
    }

    /** @param array<string, mixed> $fields */
    private function origin(array $fields, string $where, ?Category $category, mixed $crossFile, ?Location $sink): ?Location
    {
        $value = $fields['origem'] ?? null;

        if ($category !== null && !$category->isTaintFlow()) {
            if ($value !== null) {
                $this->errors[] = "$where: \"origem\" só existe nas categorias 1 a 6";
            }

            if ($crossFile === true) {
                $this->errors[] = "$where: \"entre_arquivos\" deve ser false nas categorias 7 e 8 (sem fluxo de dados)";
            }

            return null;
        }

        if ($value === null) {
            if ($crossFile === true) {
                $this->errors[] = "$where: \"origem\" é obrigatória quando \"entre_arquivos\" é true";
            }

            return null;
        }

        if (!$value instanceof stdClass) {
            $this->errors[] = "$where: \"origem\" deve ser um objeto {\"arquivo\", \"linha\"} ou null";

            return null;
        }

        $originFields = get_object_vars($value);
        $origin = $this->location($originFields, $where, 'origem.');

        foreach (array_diff(array_keys($originFields), ['arquivo', 'linha']) as $extra) {
            $this->warnings[] = "$where: campo extra ignorado: \"origem.$extra\"";
        }

        if ($origin === null || $sink === null) {
            return $origin;
        }

        if ($crossFile === false && $origin->file !== $sink->file) {
            $this->errors[] = "$where: a origem está em outro arquivo ($origin->file), então \"entre_arquivos\" deve ser true";
        }

        if ($crossFile === true && $origin->file === $sink->file) {
            $this->warnings[] = "$where: \"entre_arquivos\" é true, mas a origem está no mesmo arquivo do sink; "
                . 'confirme que o fluxo passa por outro arquivo';
        }

        return $origin;
    }

    /**
     * @param list<GroundTruthItem> $items
     * @param list<SafeCase> $safeCases
     */
    private function crossChecks(array $items, array $safeCases): void
    {
        $ids = [];
        $sinks = [];

        foreach ($items as $item) {
            if (isset($ids[$item->id])) {
                $this->errors[] = "id repetido: $item->id";
            }

            $ids[$item->id] = true;
            $sink = "$item->file|$item->line|{$item->category->value}";

            if (isset($sinks[$sink])) {
                $this->errors[] = "itens $sinks[$sink] e $item->id estão no mesmo sink ($item->file:$item->line, "
                    . "{$item->category->value}); um sink é uma vulnerabilidade só";
            }

            $sinks[$sink] ??= $item->id;
        }

        foreach ($items as $a) {
            foreach ($items as $b) {
                if ($a->position < $b->position && $a->file === $b->file && $a->category === $b->category
                    && $a->line !== $b->line && abs($a->line - $b->line) <= Matcher::LINE_TOLERANCE) {
                    $this->warnings[] = "itens $a->id e $b->id ({$a->category->value}) estão a até "
                        . Matcher::LINE_TOLERANCE . " linhas um do outro em $a->file: um achado entre os dois casa com "
                        . 'só um deles';
                }
            }
        }

        foreach ($safeCases as $case) {
            $sink = "$case->file|$case->line|{$case->category->value}";

            if (isset($sinks[$sink])) {
                $this->errors[] = "o caso seguro em $case->file:$case->line ({$case->category->value}) está no mesmo "
                    . "sink do item $sinks[$sink]";
            }
        }
    }

    /**
     * @param array<string, mixed> $fields
     * @param list<GroundTruthItem> $items
     */
    private function metrics(array $fields, array $items, ?string $projectDir): ?ProjectMetrics
    {
        $command = 'php bin/project-stats <pasta-do-projeto> --gabarito <arquivo> --gravar';

        if (!array_key_exists('metricas', $fields)) {
            $this->errors[] = "campo obrigatório ausente: \"metricas\" (use null e depois rode $command)";

            return null;
        }

        if ($fields['metricas'] === null) {
            $this->warnings[] = "métricas ainda não calculadas: rode $command";

            return null;
        }

        if (!$fields['metricas'] instanceof stdClass) {
            $this->errors[] = '"metricas" deve ser um objeto ou null';

            return null;
        }

        $values = get_object_vars($fields['metricas']);
        $errorsBefore = count($this->errors);

        foreach (['arquivos', 'linhas', 'fluxos_entre_arquivos', 'profundidade_include'] as $name) {
            if (!is_int($values[$name] ?? null) || $values[$name] < 0) {
                $this->errors[] = "\"metricas.$name\" deve ser inteiro maior ou igual a 0";
            }
        }

        $band = is_string($values['faixa'] ?? null) ? SizeBand::tryFrom($values['faixa']) : null;

        if ($band === null) {
            $this->errors[] = '"metricas.faixa" deve ser P, M ou G';
        }

        foreach (array_diff(array_keys($values), self::METRICS_FIELDS) as $extra) {
            $this->warnings[] = "campo extra ignorado: \"metricas.$extra\"";
        }

        if (count($this->errors) > $errorsBefore) {
            return null;
        }

        $metrics = new ProjectMetrics(
            $values['arquivos'],
            $values['linhas'],
            $values['fluxos_entre_arquivos'],
            $values['profundidade_include'],
            $band,
        );

        if (SizeBand::fromLines($metrics->lines) !== $band) {
            $this->errors[] = "\"metricas.faixa\" é $band->value, mas $metrics->lines linhas correspondem à faixa "
                . SizeBand::fromLines($metrics->lines)->value;
        }

        $crossFile = count(array_filter($items, fn (GroundTruthItem $item) => $item->crossFile));

        if ($metrics->crossFileFlows !== $crossFile) {
            $this->errors[] = "\"metricas.fluxos_entre_arquivos\" é $metrics->crossFileFlows, mas o gabarito tem "
                . "$crossFile itens com \"entre_arquivos\": true; rode $command";
        }

        if ($projectDir !== null && $this->lineCounts !== null) {
            $calculated = $this->statsCalculator->calculate($projectDir, $crossFile)->metrics();

            foreach (['arquivos', 'linhas', 'profundidade_include'] as $name) {
                if ($metrics->toArray()[$name] !== $calculated->toArray()[$name]) {
                    $this->errors[] = "métricas desatualizadas: \"metricas.$name\" é {$metrics->toArray()[$name]}, "
                        . "mas o projeto tem {$calculated->toArray()[$name]}; rode $command";
                }
            }
        }

        return $metrics;
    }

    /**
     * @param array<string, mixed> $fields
     * @return list<string>
     */
    private function observations(array $fields): array
    {
        $value = $fields['observacoes'] ?? [];

        if (!is_array($value) || array_filter($value, fn (mixed $v) => !is_string($v)) !== []) {
            $this->errors[] = '"observacoes" deve ser uma lista de textos';

            return [];
        }

        return array_values($value);
    }

    /** @param array<string, mixed> $fields */
    private function text(array $fields, string $name, string $where): ?string
    {
        $value = $fields[$name] ?? null;

        if (!is_string($value) || trim($value) === '') {
            $this->errors[] = "$where: \"$name\" deve ser texto não vazio";

            return null;
        }

        return $value;
    }
}
