<?php

declare(strict_types=1);

namespace Tcc;

use Tcc\Rule\RuleInterface;
use Tcc\Tool\ToolInterface;

/**
 * Coração do algoritmo: recebe a pasta de um projeto, executa as ferramentas de apoio e as regras próprias,
 * aplica whitelist/proteção parcial/severidade/confiança e devolve o AnalysisResult.
 * Não depende de web nem de banco: é chamado pela CLI (bin/analyze) e pela interface (public/).
 */
final class Analyzer
{
    /**
     * @param list<ToolInterface> $tools
     * @param list<RuleInterface> $rules
     */
    public function __construct(
        private readonly array $tools = [],
        private readonly array $rules = [],
    ) {
    }

    public function analyze(string $projectDir, string $projectName): AnalysisResult
    {
        $result = new AnalysisResult($projectName);

        foreach ($this->tools as $tool) {
            $issues = $tool->run($projectDir);
            // TODO: converter $issues em Finding (categoria, CWE, sink, origem, severidade, confiança)
        }

        foreach ($this->rules as $rule) {
            foreach ($rule->apply($projectDir) as $finding) {
                $result->add($finding);
            }
        }

        return $result;
    }

    /**
     * Versões das ferramentas de apoio, registradas junto com cada análise (reprodutibilidade).
     *
     * @return array<string, string>
     */
    public function toolVersions(): array
    {
        $versions = [];

        foreach ($this->tools as $tool) {
            $versions[$tool->name()] = $tool->version();
        }

        return $versions;
    }
}
