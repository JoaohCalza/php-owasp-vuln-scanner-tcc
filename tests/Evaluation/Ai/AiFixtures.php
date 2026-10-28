<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation\Ai;

use DateTimeImmutable;
use Tcc\Evaluation\Ai\AiConfig;
use Tcc\Evaluation\Ai\ChatImporter;
use Tcc\Evaluation\Ai\ImportRequest;
use Tcc\Evaluation\Ai\PromptVersion;
use Tcc\Evaluation\Files;
use Tcc\Tests\Evaluation\TemporaryDirectory;

/**
 * Bases de experimentos pequenas para os testes da consulta manual da IA: projetos de poucas linhas, um config.json de
 * teste e um prompt v1 mínimo com o sha256.json gerado. Tudo em pastas temporárias: nenhum teste usa os projetos do
 * dataset nem a pasta /ia.
 */
trait AiFixtures
{
    use TemporaryDirectory;

    public const PROMPT = "Regras de teste.\n\n<projeto>\n{{PROJETO}}\n</projeto>\n\nResponda somente com o JSON.\n";
    public const MODEL = 'Claude Opus 5.5';
    public const FOLDER = 'claude-opus-5-5';

    /**
     * @param array<string, array<string, string>>|null $projects projeto => (arquivo => conteúdo)
     * @param array<string, mixed> $configOverrides trocas no config.json
     */
    protected function makeBase(?array $projects = null, array $configOverrides = []): string
    {
        $base = $this->temporaryDir();
        $projects ??= ['alfa' => ['index.php' => "<?php\n\$x = \$_GET['a'];\necho \$x;\n"]];

        foreach ($projects as $name => $files) {
            self::writeFiles("$base/projetos/$name", $files);
        }

        self::writeFiles("$base/ia", ['config.json' => Files::encodeJson($configOverrides + self::testConfig())]);
        self::writeFiles("$base/ia/prompts/v1", [PromptVersion::PROMPT_FILE => self::PROMPT]);
        PromptVersion::writeManifest("$base/ia/prompts", 'v1');

        return $base;
    }

    protected function config(string $base): AiConfig
    {
        return AiConfig::fromFile("$base/ia/config.json");
    }

    protected function prompt(string $base): PromptVersion
    {
        return PromptVersion::load("$base/ia/prompts", 'v1');
    }

    protected function importer(string $base): ChatImporter
    {
        return new ChatImporter(
            $base,
            $this->config($base),
            $this->prompt($base),
            now: static fn (): DateTimeImmutable => new DateTimeImmutable('2026-11-03T15:20:11-03:00'),
        );
    }

    /** Escreve o texto da resposta colada num arquivo temporário e devolve o caminho. */
    protected function answerFile(string $text, string $name = 'resposta.txt'): string
    {
        $dir = $this->temporaryDir();
        file_put_contents("$dir/$name", $text);

        return "$dir/$name";
    }

    protected function request(string $project, string $text, string $reasoning = 'sim', bool $refusal = false, ?string $exportDir = null, ?string $date = null): ImportRequest
    {
        return new ImportRequest($project, $this->answerFile($text), $reasoning, self::MODEL, $date, $refusal, false, $exportDir);
    }

    /** @return array<string, mixed> */
    protected static function testConfig(): array
    {
        return [
            'protocolo' => 'ia-teste',
            'acesso' => 'chat claude.ai',
            'modelo_padrao' => self::MODEL,
            'prompt_versao' => 'v1',
            'novas_tentativas_formato' => 2,
            'pasta_exports' => '/ia/export',
        ];
    }

    /** JSON de resposta no formato do protocolo. @param list<array<string, mixed>> $findings */
    protected static function responseJson(array $findings = [], string $project = '-'): string
    {
        return json_encode(['projeto' => $project, 'abordagem' => 'IA', 'achados' => $findings], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> um achado de XSS válido */
    protected static function xssFinding(string $file = 'index.php', int $line = 3): array
    {
        return [
            'categoria' => 'XSS',
            'cwe' => 79,
            'owasp' => 'A05',
            'arquivo' => $file,
            'linha' => $line,
            'severidade' => 'ALTA',
            'confianca' => 'ALTA',
            'origem' => ['arquivo' => $file, 'linha' => 2],
            'descricao' => 'Valor de $_GET impresso sem escape.',
            'recomendacao' => 'Use htmlspecialchars.',
        ];
    }

    /** @return array<string, mixed> */
    protected function readJson(string $path): array
    {
        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    protected function path(string $base, string $kind, string $project, string $file): string
    {
        return "$base/$kind/ia/" . self::FOLDER . "/$project/$file";
    }
}
