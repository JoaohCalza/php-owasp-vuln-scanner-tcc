<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation\Ai;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tcc\Evaluation\Ai\PromptVersion;

/**
 * O prompt versionado: o sha256.json é a trava de que uma versão não muda depois de gerada, e o texto para o chat
 * recebe o código do projeto sem reexaminar o conteúdo dele.
 */
final class PromptVersionTest extends TestCase
{
    use AiFixtures;

    public function testLoadsAVersionAndRendersTheTextForTheChat(): void
    {
        $base = $this->makeBase();

        $prompt = PromptVersion::load("$base/ia/prompts", 'v1');

        self::assertSame('v1', $prompt->version);
        self::assertSame(self::PROMPT, $prompt->template, 'o conteúdo do prompt.md, byte a byte');
        self::assertSame(
            "Regras de teste.\n\n<projeto>\nCÓDIGO\n</projeto>\n\nResponda somente com o JSON.\n",
            $prompt->render('CÓDIGO'),
        );
    }

    public function testTheVersionHashIsTheSha256OfThePromptFile(): void
    {
        $base = $this->makeBase();

        $prompt = PromptVersion::load("$base/ia/prompts", 'v1');

        self::assertSame(hash('sha256', self::PROMPT), $prompt->sha256, 'sha256sum prompt.md');
        self::assertSame(['prompt.md' => hash('sha256', self::PROMPT)], $prompt->fileHashes);
        $manifest = $this->readJson("$base/ia/prompts/v1/sha256.json");
        self::assertSame($prompt->sha256, $manifest['sha256']);
        self::assertSame('v1', $manifest['versao']);
        self::assertSame('sha256sum prompt.md', $manifest['como_conferir']);
    }

    public function testTheProjectTextIsInsertedOnceAndNeverReexamined(): void
    {
        $base = $this->makeBase();
        $prompt = PromptVersion::load("$base/ia/prompts", 'v1');
        $code = "echo '{{PROJETO}}'; // \$1 \\0 \\1";

        $text = $prompt->render($code);

        self::assertSame("Regras de teste.\n\n<projeto>\n$code\n</projeto>\n\nResponda somente com o JSON.\n", $text);
        self::assertSame(2, substr_count($text, '{{PROJETO}}') + 1, 'o marcador do código do projeto não é expandido de novo');
    }

    public function testEditingThePromptAfterTheManifestWasGeneratedIsRefused(): void
    {
        $base = $this->makeBase();
        file_put_contents("$base/ia/prompts/v1/prompt.md", self::PROMPT . "Uma linha a mais.\n");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('não bate');

        PromptVersion::load("$base/ia/prompts", 'v1');
    }

    public function testAVersionWithoutAManifestExplainsHowToGenerateIt(): void
    {
        $base = $this->makeBase();
        unlink("$base/ia/prompts/v1/sha256.json");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('--gerar-manifesto');

        PromptVersion::load("$base/ia/prompts", 'v1');
    }

    public function testTheManifestOfAGeneratedVersionIsNeverOverwritten(): void
    {
        $base = $this->makeBase();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('imutável');

        PromptVersion::writeManifest("$base/ia/prompts", 'v1');
    }

    public function testANewVersionGetsItsOwnManifest(): void
    {
        $base = $this->makeBase();
        self::writeFiles("$base/ia/prompts/v2", ['prompt.md' => "Outras regras.\n{{PROJETO}}\n"]);

        $path = PromptVersion::writeManifest("$base/ia/prompts", 'v2');

        self::assertFileExists($path);
        self::assertNotSame(
            PromptVersion::load("$base/ia/prompts", 'v1')->sha256,
            PromptVersion::load("$base/ia/prompts", 'v2')->sha256,
        );
    }

    public function testInvalidVersionNamesAndTemplatesAreRefused(): void
    {
        $base = $this->makeBase();

        foreach (['1', 'v', 'v0', '../v1', 'V1', 'v1/'] as $name) {
            try {
                PromptVersion::load("$base/ia/prompts", $name);
                self::fail("Versão aceita: $name");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        foreach (["sem marcador\n", "{{PROJETO}} e {{PROJETO}}\n"] as $index => $template) {
            $version = 'v' . ($index + 2);
            self::writeFiles("$base/ia/prompts/$version", ['prompt.md' => $template]);
            PromptVersion::writeManifest("$base/ia/prompts", $version);

            try {
                PromptVersion::load("$base/ia/prompts", $version);
                self::fail('Prompt aceito sem exatamente um marcador');
            } catch (RuntimeException $e) {
                self::assertStringContainsString('exatamente uma vez', $e->getMessage());
            }
        }
    }

    public function testAMissingVersionIsAnError(): void
    {
        $base = $this->makeBase();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('não encontrado');

        PromptVersion::load("$base/ia/prompts", 'v9');
    }
}
