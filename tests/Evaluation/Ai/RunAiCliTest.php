<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation\Ai;

use PHPUnit\Framework\TestCase;
use Tcc\Evaluation\Ai\PromptExporter;
use Tcc\Evaluation\Output\OutputValidator;

/**
 * O bin/run-ai como processo, só com pastas temporárias e projetos de fixture (nada de /ia nem do dataset): o --export, o
 * --import com os códigos de saída (0 aceita, 1 reenviar, 3 falha gravada, 2 uso incorreto), o --status e a recusa de
 * gravar exports dentro do repositório. O caminho da API não existe mais.
 */
final class RunAiCliTest extends TestCase
{
    use AiFixtures;

    public function testExportWritesOneMarkdownPerProjectOutsideTheRepository(): void
    {
        $base = $this->makeBase(['alfa' => ['index.php' => "<?php\necho 1;\n"], 'beta' => ['index.php' => "<?php\necho 2;\n"]]);
        $out = $this->temporaryDir() . '/exports';

        [$exit, $stdout, $stderr] = $this->cli(['--export', '--base', $base, '--saida', $out]);

        self::assertSame(0, $exit, $stderr);
        $prompt = $this->prompt($base);
        $exporter = new PromptExporter("$base/projetos", $prompt);

        foreach (['alfa', 'beta'] as $project) {
            $expected = $exporter->build($project);
            self::assertSame($expected->text, file_get_contents("$out/$project.md"));
            self::assertStringContainsString("$expected->sha256  $out/$project.md  (1 arquivo(s), 2 linhas,", $stdout);
        }

        self::assertStringContainsString('2 export(s) gravado(s) em ' . $out, $stdout);
        self::assertStringContainsString("Prompt v1 (sha256 $prompt->sha256)", $stdout);
        self::assertStringContainsString('PRIMEIRA mensagem de um chat novo', $stdout);
        self::assertSame(['alfa.md', 'beta.md'], array_values(array_diff(scandir($out) ?: [], ['.', '..'])));
        self::assertStringNotContainsString('alfa', (string) file_get_contents("$out/beta.md"));
    }

    public function testExportCanBeLimitedToSomeProjectsAndIsDeterministic(): void
    {
        $base = $this->makeBase(['alfa' => ['a.php' => "<?php\n"], 'beta' => ['a.php' => "<?php\n"]]);
        $first = $this->temporaryDir();
        $second = $this->temporaryDir();

        $this->cli(['--export', '--base', $base, '--projeto', 'beta', '--saida', $first]);
        $this->cli(['--export', '--base', $base, '--projeto', 'beta', '--saida', $second]);

        self::assertSame(['beta.md'], array_values(array_diff(scandir($first) ?: [], ['.', '..'])));
        self::assertSame(file_get_contents("$first/beta.md"), file_get_contents("$second/beta.md"));
        self::assertSame(hash_file('sha256', "$first/beta.md"), hash_file('sha256', "$second/beta.md"));
    }

    public function testExportUsesTheFolderOfTheConfigWhenNoneIsGiven(): void
    {
        $folder = $this->temporaryDir() . '/padrao';
        $base = $this->makeBase(null, ['pasta_exports' => $folder]);

        [$exit, , $stderr] = $this->cli(['--export', '--base', $base]);

        self::assertSame(0, $exit, $stderr);
        self::assertFileExists("$folder/alfa.md");
    }

    public function testExportRefusesToWriteInsideTheRepositoryAndCreatesNothing(): void
    {
        $base = $this->makeBase();
        $root = dirname(__DIR__, 3);
        $name = 'ia-export-teste-' . bin2hex(random_bytes(4));

        foreach ([["$root/$name", 'absoluto'], [$name, 'relativo ao diretório atual (a raiz do repositório)'], ["$root/", 'a própria raiz']] as [$directory, $label]) {
            [$exit, $stdout, $stderr] = $this->cli(['--export', '--base', $base, '--saida', $directory]);

            self::assertSame(2, $exit, $label);
            self::assertStringContainsString('Recuso gravar os exports dentro do repositório', $stderr, $label);
            self::assertSame('', $stdout);
        }

        self::assertDirectoryDoesNotExist("$root/$name");
        self::assertFileDoesNotExist("$root/alfa.md");
    }

    public function testImportAcceptsAValidAnswerAndWritesWhatTheEvaluatorReads(): void
    {
        $base = $this->makeBase();
        $exports = $this->temporaryDir();
        $this->cli(['--export', '--base', $base, '--saida', $exports]);
        $answer = $this->answerFile(self::responseJson([self::xssFinding()]));

        [$exit, $stdout, $stderr] = $this->cli([
            '--import', 'alfa', $answer, '--base', $base, '--raciocinio', 'sim', '--data', '2026-11-02',
            '--modelo', 'Claude Opus 5.5', '--exportados', $exports,
        ]);

        self::assertSame(0, $exit, $stdout . $stderr);
        self::assertStringContainsString('Resposta de alfa aceita na tentativa 1 de 3 (VALIDO): 1 achado(s).', $stdout);
        self::assertStringContainsString('saidas/ia/claude-opus-5-5/alfa/execucao-1.json', $stdout);
        $written = (new OutputValidator())->validateFile($this->path($base, 'saidas', 'alfa', 'execucao-1.json'), 'IA');
        self::assertTrue($written->isValid());
        self::assertSame('alfa', $written->project);
        $record = $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.json'));
        self::assertTrue($record['exportacao']['conferida_com_arquivo'], 'o arquivo exportado foi conferido');
        self::assertSame('2026-11-02', $record['data_consulta']);
        self::assertSame('sim', $record['raciocinio_estendido']);
    }

    public function testImportTellsTheUserToResendTheSameExportAndGivesUpOnTheThirdFailure(): void
    {
        $base = $this->makeBase();
        $exports = $this->temporaryDir();
        $common = ['--base', $base, '--raciocinio', 'nao', '--exportados', $exports];

        [$first, $stdout1] = $this->cli(['--import', 'alfa', $this->answerFile('ruim 1'), ...$common]);
        [$second, $stdout2] = $this->cli(['--import', 'alfa', $this->answerFile('ruim 2'), ...$common]);
        [$third, $stdout3] = $this->cli(['--import', 'alfa', $this->answerFile('ruim 3'), ...$common]);

        self::assertSame(1, $first);
        self::assertStringContainsString('Resposta de alfa NÃO aceita na tentativa 1 de 3 (FORMATO_INVALIDO)', $stdout1);
        self::assertStringContainsString("Reenvie o MESMO arquivo exportado ($exports/alfa.md) num chat novo, sem corrigir nem comentar a resposta anterior", $stdout1);
        self::assertSame(1, $second);
        self::assertStringContainsString('Resposta de alfa NÃO aceita na tentativa 2 de 3', $stdout2);
        self::assertSame(3, $third);
        self::assertStringContainsString('Resposta de alfa NÃO aceita também na tentativa 3 de 3', $stdout3);
        self::assertStringContainsString('gravado "achados": [] com o estado final FALHA_FORMATO', $stdout3);
        self::assertSame([], $this->readJson($this->path($base, 'saidas', 'alfa', 'execucao-1.json'))['achados']);
        self::assertSame(3, $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.json'))['tentativas']);
    }

    public function testImportRecordsAnExplicitRefusal(): void
    {
        $base = $this->makeBase();
        $common = ['--base', $base, '--raciocinio', 'sim', '--recusa'];

        [$first, $stdout] = $this->cli(['--import', 'alfa', $this->answerFile('Não posso ajudar.'), ...$common]);
        $this->cli(['--import', 'alfa', $this->answerFile(''), ...$common]);
        [$third] = $this->cli(['--import', 'alfa', $this->answerFile('Não.'), ...$common]);

        self::assertSame(1, $first);
        self::assertStringContainsString('(RECUSA)', $stdout);
        self::assertSame(3, $third);
        self::assertSame('RECUSA', $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.json'))['status_formato']);
    }

    public function testBadUsageIsRefusedWithExitCode2AndTheUsage(): void
    {
        $base = $this->makeBase();
        $answer = $this->answerFile(self::responseJson());

        foreach ([
            [['--import', 'alfa', $answer, '--base', $base], '--raciocinio sim|nao'],
            [['--import', 'alfa', '--base', $base, '--raciocinio', 'sim'], 'dois argumentos'],
            [['--import', 'alfa', $answer, '--base', $base, '--raciocinio', 'talvez'], '--raciocinio deve ser "sim" ou "nao"'],
            [['--import', 'alfa', $answer, '--base', $base, '--raciocinio', 'sim', '--data', '2026-13-40'], '--data deve ser uma data válida'],
            [['--import', 'nao-existe', $answer, '--base', $base, '--raciocinio', 'sim'], 'Projeto(s) não encontrado(s)'],
            [['--import', 'alfa', '/nao/existe.txt', '--base', $base, '--raciocinio', 'sim'], 'Não foi possível ler o arquivo com a resposta'],
            [['--export', '--import', 'alfa', $answer, '--base', $base], 'Escolha uma ação'],
            [['--base', $base], 'Escolha uma ação'],
            [['--export', '--base', $base, 'sobrando'], 'Argumento inesperado'],
            [['--export', '--base', $base, '--projeto', 'nao-existe', '--saida', $this->temporaryDir()], 'Projeto(s) não encontrado(s)'],
            [['--export', '--base', $base, '--prompt', 'v9', '--saida', $this->temporaryDir()], 'não encontrado'],
        ] as [$arguments, $message]) {
            [$exit, , $stderr] = $this->cli($arguments);

            self::assertSame(2, $exit, implode(' ', $arguments));
            self::assertStringContainsString($message, $stderr);
        }

        self::assertDirectoryDoesNotExist("$base/saidas");
        self::assertDirectoryDoesNotExist("$base/registros");
    }

    public function testAnAlreadyImportedProjectNeedsForce(): void
    {
        $base = $this->makeBase();
        $common = ['--base', $base, '--raciocinio', 'sim'];
        $this->cli(['--import', 'alfa', $this->answerFile(self::responseJson()), ...$common]);

        [$exit, , $stderr] = $this->cli(['--import', 'alfa', $this->answerFile(self::responseJson([self::xssFinding()])), ...$common]);
        [$forced] = $this->cli(['--import', 'alfa', $this->answerFile(self::responseJson([self::xssFinding()])), ...$common, '--force']);

        self::assertSame(2, $exit);
        self::assertStringContainsString('já foi importada', $stderr);
        self::assertSame(0, $forced);
        self::assertCount(1, $this->readJson($this->path($base, 'saidas', 'alfa', 'execucao-1.json'))['achados']);
    }

    public function testStatusListsTheProgressOfTheManualConsultation(): void
    {
        $base = $this->makeBase(['alfa' => ['a.php' => "<?php\n"], 'beta' => ['a.php' => "<?php\n"], 'gama' => ['a.php' => "<?php\n"]]);
        $this->cli(['--import', 'alfa', $this->answerFile(self::responseJson()), '--base', $base, '--raciocinio', 'sim']);
        $this->cli(['--import', 'beta', $this->answerFile('ruim'), '--base', $base, '--raciocinio', 'sim']);

        [$exit, $stdout] = $this->cli(['--status', '--base', $base]);

        self::assertSame(0, $exit);
        self::assertStringContainsString('Andamento da consulta manual (Claude Opus 5.5)', $stdout);
        self::assertMatchesRegularExpression('/^alfa\s+concluída\s+VALIDO, 1 tentativa\(s\)$/m', $stdout);
        self::assertMatchesRegularExpression('/^beta\s+em andamento\s+1 tentativa\(s\) fora do formato/m', $stdout);
        self::assertMatchesRegularExpression('/^gama\s+não iniciada\s*$/m', $stdout);
        self::assertStringContainsString('3 projeto(s): 1 concluída(s), 1 em andamento, 1 não iniciada(s).', $stdout);
    }

    public function testTheManifestOfANewPromptVersionIsGeneratedOnceAndNeverOverwritten(): void
    {
        $base = $this->makeBase();
        self::writeFiles("$base/ia/prompts/v2", ['prompt.md' => "Regras novas.\n{{PROJETO}}\n"]);

        [$first, $stdout] = $this->cli(['--gerar-manifesto', '--base', $base, '--prompt', 'v2']);
        [$second, , $stderr] = $this->cli(['--gerar-manifesto', '--base', $base, '--prompt', 'v2']);

        self::assertSame(0, $first);
        self::assertStringContainsString('Manifesto gravado', $stdout);
        self::assertFileExists("$base/ia/prompts/v2/sha256.json");
        self::assertSame(2, $second);
        self::assertStringContainsString('imutável', $stderr);
    }

    public function testThereIsNoApiPathAnymore(): void
    {
        $base = $this->makeBase();

        foreach (['--dry-run', '--orcamento-usd', '--execucoes', '--force-api'] as $oldFlag) {
            [$exit, , $stderr] = $this->cli(['--base', $base, $oldFlag, '5']);

            self::assertSame(2, $exit, $oldFlag);
            self::assertStringNotContainsString('ANTHROPIC', $stderr);
        }

        [, , $usage] = $this->cli(['--base', $base]);

        foreach (['orcamento', 'ANTHROPIC', 'API', 'dry-run'] as $word) {
            self::assertStringNotContainsString($word, $usage, "o uso não menciona \"$word\"");
        }
    }

    /**
     * @param list<string> $arguments
     * @return array{0: int, 1: string, 2: string} código de saída, stdout, stderr
     */
    private function cli(array $arguments): array
    {
        $process = proc_open(
            [PHP_BINARY, dirname(__DIR__, 3) . '/bin/run-ai', ...$arguments],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            dirname(__DIR__, 3),
            ['PATH' => (string) getenv('PATH'), 'HOME' => sys_get_temp_dir()],
        );

        self::assertIsResource($process);
        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $stdout, $stderr];
    }
}
