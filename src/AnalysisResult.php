<?php

declare(strict_types=1);

namespace Tcc;

/**
 * Resultado de uma análise: guarda todos os achados de um projeto, descarta duplicatas
 * (mesmo sink + mesma categoria), calcula o score de segurança e gera o JSON final no formato comum ao
 * algoritmo e à IA (o score fica fora do JSON, porque a IA não o produz).
 */
final class AnalysisResult
{
    /** @var array<string, Finding> indexado por Finding::key() para descartar duplicatas */
    private array $findings = [];

    public function __construct(
        public readonly string $project,
        public readonly string $approach = 'ALGORITMO',
    ) {
    }

    public function add(Finding $finding): void
    {
        $this->findings[$finding->key()] ??= $finding;
    }

    /** @return list<Finding> */
    public function findings(): array
    {
        return array_values($this->findings);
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
