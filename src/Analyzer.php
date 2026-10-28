<?php

declare(strict_types=1);

namespace Tcc;

use InvalidArgumentException;
use Tcc\Ast\SyntaxCheck;
use Tcc\Rule\ConfigFileSecretsRule;
use Tcc\Rule\RuleInterface;
use Tcc\Tool\PhpStanIssueMapper;
use Tcc\Tool\PhpStanRunner;
use Tcc\Tool\PsalmIssueMapper;
use Tcc\Tool\PsalmRunner;
use Tcc\Tool\ToolStep;

/**
 * Coração do algoritmo: recebe a pasta de um projeto, executa as ferramentas de apoio e as regras próprias,
 * aplica whitelist/proteção parcial/severidade/confiança e devolve o AnalysisResult.
 * Não depende de web nem de banco: é chamado pela CLI (bin/analyze) e pela interface (public/).
 *
 * Cada ferramenta de apoio só executa e devolve a saída bruta (ToolInterface); quem a interpreta é o mapeador
 * próprio dela (IssueMapperInterface), dentro de uma ToolStep.
 */
final class Analyzer
{
    /**
     * @param list<ToolStep> $tools ferramentas de apoio, cada uma com o seu mapeador
     * @param list<RuleInterface> $rules regras próprias que não usam ferramenta
     */
    public function __construct(
        private readonly array $tools = [],
        private readonly array $rules = [],
    ) {
    }

    /**
     * Pipeline usado pela CLI e pela web (o mesmo nos dois, para os experimentos medirem o que a interface mostra):
     *  - Psalm + PsalmIssueMapper: categorias 1 a 6 (taint analysis);
     *  - PHPStan + PhpStanIssueMapper: categorias 7 e 8 em arquivos .php (regras próprias executadas pelo PHPStan);
     *  - ConfigFileSecretsRule: categoria 7 em arquivos de configuração (.env, .ini, .yml, .json, config.php), sem PHPStan.
     */
    public static function create(): self
    {
        return new self(
            tools: [
                new ToolStep(new PsalmRunner(), new PsalmIssueMapper()),
                new ToolStep(new PhpStanRunner(), new PhpStanIssueMapper()),
            ],
            rules: [new ConfigFileSecretsRule()],
        );
    }

    public function analyze(string $projectDir, string $projectName): AnalysisResult
    {
        $result = new AnalysisResult($projectName);
        $root = realpath($projectDir);

        if ($root === false || !is_dir($root)) {
            throw new InvalidArgumentException("Pasta do projeto não encontrada: $projectDir");
        }

        foreach (SyntaxCheck::errors($root) as $file => $error) {
            $result->debugLog->warn("$file tem erro de sintaxe ($error); as ferramentas não analisam esse arquivo.");
        }

        foreach ($this->tools as $step) {
            $output = $step->tool->run($root);
            $result->setToolOutput($step->tool->name(), $output);

            foreach ($step->mapper->map($output, $root, $result->debugLog) as $finding) {
                $result->add($finding);
            }
        }

        foreach ($this->rules as $rule) {
            foreach ($rule->apply($root) as $finding) {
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

        foreach ($this->tools as $step) {
            $versions[$step->tool->name()] = $step->tool->version();
        }

        return $versions;
    }
}
