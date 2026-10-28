<?php

declare(strict_types=1);

namespace Tcc;

use Tcc\Enum\Category;

/**
 * Resultado de uma análise: guarda todos os achados de um projeto, descarta duplicatas
 * (mesmo sink + mesma categoria), calcula o score de segurança e gera o JSON final no formato comum ao
 * algoritmo e à IA (o score fica fora do JSON, porque a IA não o produz).
 *
 * Também guarda, fora do JSON, a saída bruta de cada ferramenta de apoio (auditoria; coluna analises.saida_psalm)
 * e o log de depuração da análise.
 */
final class AnalysisResult
{
    /** @var array<string, Finding> indexado por Finding::key() para descartar duplicatas */
    private array $findings = [];

    /** @var array<string, list<array<string, mixed>>> saída bruta por ferramenta (nome => issues) */
    private array $toolOutputs = [];

    public readonly DebugLog $debugLog;

    public function __construct(
        public readonly string $project,
        public readonly string $approach = 'ALGORITMO',
    ) {
        $this->debugLog = new DebugLog();
    }

    public function add(Finding $finding): void
    {
        $this->findings[$finding->key()] ??= $finding;
    }

    /**
     * Achados em ordem determinística: arquivo, linha e categoria (na ordem da tabela do escopo). Assim duas
     * execuções sobre o mesmo projeto geram o mesmo JSON, byte a byte.
     *
     * @return list<Finding>
     */
    public function findings(): array
    {
        $findings = array_values($this->findings);
        $order = array_flip(array_map(fn (Category $c) => $c->value, Category::cases()));

        usort($findings, fn (Finding $a, Finding $b) => strcmp($a->sink->file, $b->sink->file)
            ?: $a->sink->line <=> $b->sink->line
            ?: $order[$a->category->value] <=> $order[$b->category->value]);

        return $findings;
    }

    /** @param list<array<string, mixed>> $output */
    public function setToolOutput(string $tool, array $output): void
    {
        $this->toolOutputs[$tool] = $output;
    }

    /** @return list<array<string, mixed>>|null saída bruta da ferramenta, ou null se ela não rodou */
    public function toolOutput(string $tool): ?array
    {
        return $this->toolOutputs[$tool] ?? null;
    }

    public function score(): int
    {
        return SecurityScore::calculate($this->findings());
    }

    public function toArray(): array
    {
        return [
            'projeto' => $this->project,
            'abordagem' => $this->approach,
            'achados' => array_map(fn (Finding $f) => $f->toArray(), $this->findings()),
        ];
    }

    public function toJson(): string
    {
        return json_encode(
            $this->toArray(),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );
    }
}
