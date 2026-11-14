<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation\Ai;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tcc\Evaluation\Ai\AiConfig;
use Tcc\Evaluation\Ai\ModelSlug;
use Tcc\Evaluation\Files;

/**
 * O config.json do protocolo da consulta manual (acesso pelo chat, modelo padrão, prompt, novas tentativas, pasta dos
 * exports) e o nome da pasta do modelo.
 */
final class AiConfigTest extends TestCase
{
    use AiFixtures;

    public function testTheRealConfigHoldsTheAgentProtocol(): void
    {
        $text = (string) file_get_contents(dirname(__DIR__, 3) . '/experimentos/ia/config.json');
        $config = AiConfig::fromFile(dirname(__DIR__, 3) . '/experimentos/ia/config.json');

        self::assertSame('ia-agente-v2', $config->protocol);
        self::assertStringStartsWith('Claude Code', $config->access);
        self::assertSame('claude-opus-5-5', $config->defaultModel);
        self::assertSame('v2', $config->promptVersion);
        self::assertSame(2, $config->formatRetries, 'até 2 novas tentativas de formato');
        self::assertSame(3, $config->maxAttempts());
        self::assertSame('/ia/export', $config->exportDir);
        self::assertTrue($config->readsFolder(), 'o agente lê a pasta do projeto');
        self::assertSame('/ia/agente', $config->agentWorkspaceDir);
        self::assertSame(1, AiConfig::EXECUTIONS_PER_PROJECT, 'uma execução por projeto');
        self::assertSame(hash('sha256', $text), $config->sha256);
    }

    public function testThereIsNothingOfTheApiPathInTheConfig(): void
    {
        $text = mb_strtolower((string) file_get_contents(dirname(__DIR__, 3) . '/experimentos/ia/config.json'));

        foreach (['preco', 'price', 'orcamento', 'api_key', 'anthropic', 'effort', 'max_tokens', 'temperature', 'rede', 'estimativa'] as $word) {
            self::assertStringNotContainsString($word, $text, "a configuração não tem mais \"$word\"");
        }
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function invalidConfigs(): iterable
    {
        yield 'novas tentativas negativas' => [['novas_tentativas_formato' => -1], '"novas_tentativas_formato"'];
        yield 'novas tentativas em texto' => [['novas_tentativas_formato' => '2'], '"novas_tentativas_formato"'];
        yield 'prompt vazio' => [['prompt_versao' => ' '], '"prompt_versao" deve ser um texto não vazio'];
        yield 'modelo vazio' => [['modelo_padrao' => ''], '"modelo_padrao"'];
        yield 'acesso ausente' => [['acesso' => null], '"acesso"'];
        yield 'pasta de exports relativa' => [['pasta_exports' => 'export'], 'caminho absoluto'];
        yield 'entrada desconhecida' => [['entrada' => 'anexo'], '"entrada"'];
        yield 'entrada pasta sem pasta do agente' => [['entrada' => 'pasta'], '"pasta_agente"'];
        yield 'pasta do agente relativa' => [['entrada' => 'pasta', 'pasta_agente' => 'agente'], 'caminho absoluto'];
    }

    /** @param array<string, mixed> $override */
    #[DataProvider('invalidConfigs')]
    public function testInvalidValuesAreRefusedWithTheFieldName(array $override, string $message): void
    {
        $dir = $this->temporaryDir();
        file_put_contents("$dir/config.json", Files::encodeJson($override + self::testConfig()));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        AiConfig::fromFile("$dir/config.json");
    }

    public function testBrokenOrMissingFilesAreRefused(): void
    {
        $dir = $this->temporaryDir();
        file_put_contents("$dir/quebrado.json", '{"protocolo": ');
        file_put_contents("$dir/lista.json", '[1, 2]');

        foreach ([["$dir/quebrado.json", 'não é um JSON válido'], ["$dir/lista.json", 'objeto JSON'], ["$dir/nao-existe.json", 'não encontrada']] as [$path, $message]) {
            try {
                AiConfig::fromFile($path);
                self::fail("Aceito: $path");
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString($message, $e->getMessage());
            }
        }
    }

    public function testTheModelFolderIsASlugOfTheTextTheUserTypes(): void
    {
        self::assertSame('claude-opus-5-5', ModelSlug::from('Claude Opus 5.5'));
        self::assertSame('claude-opus-5-5', ModelSlug::from('  claude   opus-5.5 '));
        self::assertSame('fable-5-1', ModelSlug::from('Fable 5.1!'));

        $this->expectException(InvalidArgumentException::class);

        ModelSlug::from(' .-/ ');
    }
}
