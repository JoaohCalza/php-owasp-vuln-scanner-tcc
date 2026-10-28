<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Output;

use JsonException;
use stdClass;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\Severity;
use Tcc\Location;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção). Reutilizado pelo executor da IA (tarefa 05).
 *
 * Valida uma saída contra docs/formato-saida.md, com as listas de src/Enum/ como fonte (Category, Severity,
 * Confidence e o mapeamento CWE → OWASP). Regras (docs/metodologia-avaliacao.md, seção 7):
 *
 * - Fora do formato (a resposta INTEIRA não conta): JSON inválido; raiz que não é objeto; "projeto", "abordagem" ou
 *   "achados" ausentes ou com tipo errado; "abordagem" fora de ALGORITMO/IA; e, em qualquer achado de categoria
 *   conhecida: campo obrigatório ausente, tipo errado, valor fora do enum, CWE que não pertence à categoria, "owasp"
 *   incoerente com o CWE, "origem" ausente nas categorias 1–6 ou preenchida nas categorias 7–8.
 * - "categoria" é comparada exatamente (sensível a maiúsculas). Valor fora da lista → achado "fora do escopo", que não
 *   invalida a resposta e cujos outros campos não são validados.
 * - "origem": null é aceito nas categorias 1–6 (origem não identificada; é o que Tcc\Finding gera sem source) e é
 *   tratado como ausente nas categorias 7–8.
 * - Campos extras não invalidam: são ignorados e registrados como aviso. O "projeto" só precisa ser texto: o projeto
 *   é identificado pelo caminho do arquivo de saída, não por esse campo.
 */
final class OutputValidator
{
    public const APPROACHES = ['ALGORITMO', 'IA'];
    public const OWASP_VALUES = ['A01', 'A02', 'A04', 'A05', 'A07'];

    private const TOP_LEVEL_FIELDS = ['projeto', 'abordagem', 'achados'];
    private const REQUIRED_FINDING_FIELDS = [
        'cwe', 'owasp', 'arquivo', 'linha', 'severidade', 'confianca', 'descricao', 'recomendacao',
    ];
    private const FINDING_FIELDS = [
        'categoria', 'cwe', 'owasp', 'arquivo', 'linha', 'severidade', 'confianca', 'origem', 'descricao', 'recomendacao',
    ];
    private const ORIGIN_FIELDS = ['arquivo', 'linha'];

    /** Texto bruto de uma resposta: aceita JSON puro ou a resposta inteira num bloco Markdown (ver JsonExtractor). */
    public function validateText(string $text, ?string $expectedApproach = null): OutputValidation
    {
        $extracted = JsonExtractor::extract($text);

        return $this->validate($extracted->json, $extracted->fromMarkdownBlock, $expectedApproach);
    }

    /** JSON puro (ex.: arquivos já gravados em experimentos/saidas/). */
    public function validateJson(string $json, ?string $expectedApproach = null): OutputValidation
    {
        return $this->validate($json, false, $expectedApproach);
    }

    public function validateFile(string $path, ?string $expectedApproach = null): OutputValidation
    {
        $json = is_file($path) ? file_get_contents($path) : false;

        if ($json === false) {
            return $this->invalid(["não foi possível ler o arquivo $path"], [], false, '');
        }

        return $this->validateJson($json, $expectedApproach);
    }

    private function validate(string $json, bool $fromMarkdownBlock, ?string $expectedApproach): OutputValidation
    {
        try {
            $decoded = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            return $this->invalid(['JSON inválido: ' . $e->getMessage()], [], $fromMarkdownBlock, $json);
        }

        if (!$decoded instanceof stdClass) {
            return $this->invalid(
                ['a resposta deve ser um objeto JSON com "projeto", "abordagem" e "achados"'],
                [],
                $fromMarkdownBlock,
                $json,
            );
        }

        $errors = [];
        $warnings = [];
        $top = get_object_vars($decoded);

        if (!array_key_exists('projeto', $top)) {
            $errors[] = 'campo obrigatório ausente: "projeto"';
        } elseif (!is_string($top['projeto'])) {
            $errors[] = '"projeto" deve ser texto';
        }

        $approach = $top['abordagem'] ?? null;

        if (!array_key_exists('abordagem', $top)) {
            $errors[] = 'campo obrigatório ausente: "abordagem"';
        } elseif (!is_string($approach) || !in_array($approach, self::APPROACHES, true)) {
            $errors[] = '"abordagem" deve ser "ALGORITMO" ou "IA"';
        } elseif ($expectedApproach !== null && $approach !== $expectedApproach) {
            $warnings[] = "\"abordagem\" é \"$approach\", mas o arquivo é da abordagem $expectedApproach";
        }

        foreach (array_diff(array_keys($top), self::TOP_LEVEL_FIELDS) as $extra) {
            $warnings[] = "campo extra ignorado: \"$extra\"";
        }

        $findings = [];
        $outOfScope = [];

        if (!array_key_exists('achados', $top)) {
            $errors[] = 'campo obrigatório ausente: "achados"';
        } elseif (!is_array($top['achados'])) {
            $errors[] = '"achados" deve ser uma lista';
        } else {
            foreach (array_values($top['achados']) as $position => $raw) {
                $finding = $this->finding($raw, $position + 1, $errors, $warnings);

                if ($finding instanceof ReportedFinding) {
                    $findings[] = $finding;
                } elseif ($finding instanceof OutOfScopeFinding) {
                    $outOfScope[] = $finding;
                }
            }
        }

        if ($errors !== []) {
            return $this->invalid($errors, $warnings, $fromMarkdownBlock, $json);
        }

        return new OutputValidation(
            [],
            $warnings,
            $fromMarkdownBlock,
            $json,
            self::toArray($decoded),
            $top['projeto'],
            $approach,
            $findings,
            $outOfScope,
        );
    }

    /**
     * @param list<string> $errors
     * @param list<string> $warnings
     */
    private function finding(
        mixed $raw,
        int $index,
        array &$errors,
        array &$warnings,
    ): ReportedFinding|OutOfScopeFinding|null {
        $where = "achado nº $index";

        if (!$raw instanceof stdClass) {
            $errors[] = "$where: deve ser um objeto JSON";

            return null;
        }

        $fields = get_object_vars($raw);

        if (!array_key_exists('categoria', $fields)) {
            $errors[] = "$where: campo obrigatório ausente: \"categoria\"";

            return null;
        }

        if (!is_string($fields['categoria'])) {
            $errors[] = "$where: \"categoria\" deve ser texto";

            return null;
        }

        $category = Category::tryFrom($fields['categoria']);

        if ($category === null) {
            return new OutOfScopeFinding($index, $fields['categoria'], self::toArray($raw));
        }

        $where .= " ({$category->value})";
        $errorsBefore = count($errors);

        foreach (self::REQUIRED_FINDING_FIELDS as $field) {
            if (!array_key_exists($field, $fields)) {
                $errors[] = "$where: campo obrigatório ausente: \"$field\"";
            }
        }

        $cwe = $fields['cwe'] ?? null;
        $owasp = $fields['owasp'] ?? null;

        if (array_key_exists('cwe', $fields) && !is_int($cwe)) {
            $errors[] = "$where: \"cwe\" deve ser inteiro";
        } elseif (is_int($cwe) && !in_array($cwe, $category->acceptedCwes(), true)) {
            $errors[] = "$where: CWE-$cwe não pertence a {$category->value} (aceitos: "
                . implode(', ', $category->acceptedCwes()) . ')';
        }

        if (array_key_exists('owasp', $fields) && (!is_string($owasp) || !in_array($owasp, self::OWASP_VALUES, true))) {
            $errors[] = "$where: \"owasp\" deve ser um de " . implode(', ', self::OWASP_VALUES);
        } elseif (is_string($owasp) && is_int($cwe) && in_array($cwe, $category->acceptedCwes(), true)
            && $owasp !== Category::owaspForCwe($cwe)) {
            $errors[] = "$where: \"owasp\" deve ser \"" . Category::owaspForCwe($cwe) . "\" para CWE-$cwe";
        }

        $file = $fields['arquivo'] ?? null;

        if (array_key_exists('arquivo', $fields) && (!is_string($file) || trim($file) === '')) {
            $errors[] = "$where: \"arquivo\" deve ser texto não vazio";
        }

        $line = $fields['linha'] ?? null;

        if (array_key_exists('linha', $fields) && (!is_int($line) || $line < 1)) {
            $errors[] = "$where: \"linha\" deve ser inteiro maior ou igual a 1";
        }

        $severity = is_string($fields['severidade'] ?? null) ? Severity::tryFrom($fields['severidade']) : null;

        if (array_key_exists('severidade', $fields) && $severity === null) {
            $errors[] = "$where: \"severidade\" deve ser CRITICA, ALTA, MEDIA ou BAIXA";
        }

        $confidence = is_string($fields['confianca'] ?? null) ? Confidence::tryFrom($fields['confianca']) : null;

        if (array_key_exists('confianca', $fields) && $confidence === null) {
            $errors[] = "$where: \"confianca\" deve ser ALTA ou MEDIA";
        }

        foreach (['descricao', 'recomendacao'] as $field) {
            if (array_key_exists($field, $fields) && !is_string($fields[$field])) {
                $errors[] = "$where: \"$field\" deve ser texto";
            }
        }

        $origin = $this->origin($fields, $category, $where, $errors, $warnings);

        foreach (array_diff(array_keys($fields), self::FINDING_FIELDS) as $extra) {
            $warnings[] = "$where: campo extra ignorado: \"$extra\"";
        }

        if (count($errors) > $errorsBefore) {
            return null;
        }

        return new ReportedFinding(
            $index,
            $category,
            $cwe,
            $owasp,
            $file,
            $line,
            $severity,
            $confidence,
            $origin,
            $fields['descricao'],
        );
    }

    /**
     * @param array<string, mixed> $fields
     * @param list<string> $errors
     * @param list<string> $warnings
     */
    private function origin(array $fields, Category $category, string $where, array &$errors, array &$warnings): ?Location
    {
        $value = $fields['origem'] ?? null;

        if (!$category->isTaintFlow()) {
            if ($value !== null) {
                $errors[] = "$where: \"origem\" só existe nas categorias 1 a 6";
            }

            return null;
        }

        if (!array_key_exists('origem', $fields)) {
            $errors[] = "$where: campo obrigatório ausente: \"origem\" (obrigatório nas categorias 1 a 6)";

            return null;
        }

        if ($value === null) {
            return null;
        }

        if (!$value instanceof stdClass) {
            $errors[] = "$where: \"origem\" deve ser um objeto {\"arquivo\", \"linha\"} ou null";

            return null;
        }

        $origin = get_object_vars($value);
        $file = $origin['arquivo'] ?? null;
        $line = $origin['linha'] ?? null;
        $valid = true;

        if (!is_string($file) || trim($file) === '') {
            $errors[] = "$where: \"origem.arquivo\" deve ser texto não vazio";
            $valid = false;
        }

        if (!is_int($line) || $line < 1) {
            $errors[] = "$where: \"origem.linha\" deve ser inteiro maior ou igual a 1";
            $valid = false;
        }

        foreach (array_diff(array_keys($origin), self::ORIGIN_FIELDS) as $extra) {
            $warnings[] = "$where: campo extra ignorado: \"origem.$extra\"";
        }

        return $valid ? new Location($file, $line) : null;
    }

    /**
     * @param list<string> $errors
     * @param list<string> $warnings
     */
    private function invalid(array $errors, array $warnings, bool $fromMarkdownBlock, string $json): OutputValidation
    {
        return new OutputValidation($errors, $warnings, $fromMarkdownBlock, $json, null, null, null, [], []);
    }

    /** @return array<string, mixed> */
    private static function toArray(stdClass $value): array
    {
        return json_decode(json_encode($value, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }
}
