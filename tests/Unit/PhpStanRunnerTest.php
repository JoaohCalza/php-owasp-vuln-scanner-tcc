<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tcc\Tests\Support\TemporaryProject;
use Tcc\Tool\PhpStanRunner;

/**
 * PhpStanRunner sem rodar o PHPStan de verdade: a configuração gerada, o isolamento do processo (um "phpstan" falso
 * registra os argumentos, a pasta de trabalho e a configuração que recebeu) e o tratamento da saída. O PHPStan de
 * verdade é coberto por tests/Integration (TrapTest, StructuralCasesTest).
 */
final class PhpStanRunnerTest extends TestCase
{
    use TemporaryProject;

    /** Relatório JSON do PHPStan sem nenhum erro. */
    private const EMPTY_REPORT = '{"totals":{"errors":0,"file_errors":0},"files":[],"errors":[]}';

    /** Cria um "phpstan" falso: o corpo recebe $config (conteúdo da configuração) e $argv. */
    private function fakePhpStan(string $body): string
    {
        $dir = $this->temporaryProject();
        $path = "$dir/phpstan-falso.php";
        file_put_contents($path, "<?php\n\$config = null;\nforeach (\$argv as \$a) { if (str_starts_with(\$a, '--configuration=')) { \$config = (string) file_get_contents(substr(\$a, 16)); } }\n$body\n");

        return $path;
    }

    /** @return array<string, mixed> */
    private static function recorded(string $record): array
    {
        return json_decode((string) file_get_contents($record), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testRunsPhpStanIsolatedFromTheProject(): void
    {
        $project = $this->temporaryProject([
            'index.php' => "<?php\necho 1;\n",
            'views/a.phtml' => "<p><?= 1 ?></p>\n",
            'lib/b.inc' => "<?php\n",
            'vendor/autoload.php' => "<?php\n",
            'vendor/x/y.php' => "<?php\n",
            'node_modules/n.php' => "<?php\n",
            'composer.json' => '{"config": {"vendor-dir": "lib"}}',
            'phpstan.neon' => "parameters:\n    bootstrapFiles:\n        - index.php\n",
            '.env' => "A=1\n",
            'config.ini' => "a=1\n",
            'quebrado.php' => "<?php\nfunction ( {\n",
        ]);
        $record = $this->temporaryProject() . '/chamada.json';
        $fake = $this->fakePhpStan(<<<PHP
            file_put_contents('$record', json_encode([
                'argv' => array_slice(\$argv, 1),
                'cwd' => getcwd(),
                'cwdFiles' => array_values(array_diff(scandir(getcwd()), ['.', '..'])),
                'config' => \$config,
                'configPath' => array_values(array_filter(\$argv, fn (\$a) => str_starts_with(\$a, '--configuration=')))[0] ?? null,
            ]));
            echo '{"totals":{"errors":0,"file_errors":0},"files":[],"errors":[]}';
            exit(0);
            PHP);

        $issues = (new PhpStanRunner($fake))->run($project);
        $call = self::recorded($record);
        $realProject = (string) realpath($project);

        // Só o "analyse" com a saída em JSON e a configuração gerada; nada de -a/--autoload-file nem de nível
        self::assertSame('analyse', $call['argv'][0]);
        self::assertContains('--error-format=json', $call['argv']);
        self::assertContains('--no-progress', $call['argv']);
        self::assertContains('--memory-limit=2G', $call['argv']);
        self::assertSame([], array_filter($call['argv'], static fn (string $a) => in_array($a, ['-a', '--autoload-file', '-l', '--level', '-b', '--generate-baseline'], true) || str_starts_with($a, '--autoload-file=') || str_starts_with($a, '--level=')));

        // O diretório de trabalho e a configuração ficam FORA do projeto; o diretório de trabalho está vazio
        self::assertStringStartsNotWith($realProject, $call['cwd']);
        self::assertStringStartsNotWith($realProject, substr($call['configPath'], strlen('--configuration=')));
        self::assertSame([], $call['cwdFiles'], 'sem composer.json, vendor/ nem phpstan.neon no diretório de trabalho');
        self::assertFileDoesNotExist($call['cwd'], 'a pasta temporária é apagada no final');

        // A configuração vem do modelo, com os arquivos PHP do projeto (sem vendor/, node_modules/ e arquivo quebrado)
        $config = (string) $call['config'];
        self::assertStringNotContainsString('{{', $config);
        self::assertStringContainsString('customRulesetUsed: true', $config);
        self::assertStringContainsString('maximumNumberOfProcesses: 1', $config);
        self::assertDoesNotMatchRegularExpression('/^\s*(level|bootstrapFiles|scanFiles|scanDirectories|includes):/m', $config);
        self::assertStringContainsString('class: Tcc\PhpStan\Rule\HardcodedLiteralRule', $config);
        self::assertStringContainsString('class: Tcc\PhpStan\Rule\FunctionCallRule', $config);
        self::assertStringContainsString('class: Tcc\PhpStan\Rule\NewObjectRule', $config);
        self::assertStringContainsString('class: Tcc\PhpStan\Rule\MethodCallRule', $config);
        preg_match_all('/^        - "(.*)"$/m', $config, $paths);
        self::assertSame(["$realProject/index.php", "$realProject/lib/b.inc", "$realProject/views/a.phtml"], $paths[1]);
        self::assertStringContainsString("arguments: [\"$realProject\"]", $config);
        self::assertStringNotContainsString("$realProject/phpstan.neon", $config);

        // O arquivo com erro de sintaxe vira aviso do runner, que o mapeador registra
        self::assertCount(1, $issues);
        self::assertSame(["$realProject/quebrado.php", null, PhpStanRunner::SYNTAX_ERROR, false], [$issues[0]['file'], $issues[0]['line'], $issues[0]['identifier'], $issues[0]['ignorable']]);
        self::assertStringStartsWith('erro de sintaxe: Syntax error', $issues[0]['message']);
    }

    public function testVersionRunsFromTheRepositoryRootNeverFromTheCallerDirectory(): void
    {
        $record = $this->temporaryProject() . '/versao.json';
        $fake = $this->fakePhpStan("file_put_contents('$record', json_encode(['cwd' => getcwd(), 'argv' => array_slice(\$argv, 1)])); echo \"PHPStan - falso 9.9.9\\n\";");

        self::assertSame('PHPStan - falso 9.9.9', (new PhpStanRunner($fake))->version());
        self::assertSame(['--version'], self::recorded($record)['argv']);
        self::assertSame(realpath(__DIR__ . '/../..'), realpath(self::recorded($record)['cwd']));
    }

    public function testConfigEscapesPathsForNeonAndDuplicatesPercentSigns(): void
    {
        $config = (new PhpStanRunner('/falso'))->config('/proj/com "aspas" %env% é', ['a b.php', 'sub/c\'d.php'], '/tmp/tcc "x" %y%');

        self::assertStringNotContainsString('{{', $config);
        self::assertStringContainsString('tmpDir: "/tmp/tcc \"x\" %%y%%"', $config);
        self::assertStringContainsString('arguments: ["/proj/com \"aspas\" %%env%% é"]', $config);
        self::assertStringContainsString('        - "/proj/com \"aspas\" %%env%% é/a b.php"', $config);
        self::assertStringContainsString('        - "/proj/com \"aspas\" %%env%% é/sub/c\'d.php"', $config);
    }

    public function testErrorsAreFlattenedAndSortedWhateverTheOrderOfThePhpStanReport(): void
    {
        $project = $this->temporaryProject(['a.php' => "<?php\n", 'b.php' => "<?php\n"]);
        $root = (string) realpath($project);
        $report = json_encode([
            'totals' => ['errors' => 0, 'file_errors' => 4],
            'files' => [
                "$root/b.php" => ['errors' => 2, 'messages' => [
                    ['message' => 'segunda', 'line' => 9, 'ignorable' => false, 'identifier' => 'tcc.crypto.weakCipher'],
                    ['message' => 'primeira', 'line' => 3, 'ignorable' => true, 'identifier' => 'new.static', 'tip' => 'dica'],
                ]],
                "$root/a.php" => ['errors' => 2, 'messages' => [
                    ['message' => 'sem identificador', 'line' => 1, 'ignorable' => true],
                    ['message' => 'terceira', 'line' => 3, 'ignorable' => false, 'identifier' => 'tcc.credential.namedLiteral'],
                ]],
            ],
            'errors' => [],
        ], JSON_THROW_ON_ERROR);
        $fake = $this->fakePhpStan("echo '" . str_replace("'", "\\'", $report) . "'; exit(1);");

        $issues = (new PhpStanRunner($fake))->run($project);

        self::assertSame([
            ["$root/a.php", 1, null, 'sem identificador', true],
            ["$root/a.php", 3, 'tcc.credential.namedLiteral', 'terceira', false],
            ["$root/b.php", 3, 'new.static', 'primeira', true],
            ["$root/b.php", 9, 'tcc.crypto.weakCipher', 'segunda', false],
        ], array_map(static fn (array $i) => [$i['file'], $i['line'], $i['identifier'], $i['message'], $i['ignorable']], $issues));
    }

    public function testFailuresOfPhpStanAreErrorsWithTheStderr(): void
    {
        $project = $this->temporaryProject(['a.php' => "<?php\n"]);

        foreach ([
            ["fwrite(STDERR, 'Invalid configuration'); exit(255);", 'O PHPStan terminou com erro (código 255): Invalid configuration'],
            ["fwrite(STDERR, 'Allowed memory size'); echo 'lixo'; exit(2);", 'O PHPStan terminou com erro (código 2): Allowed memory size'],
            ["echo 'isto não é JSON'; exit(1);", 'Saída do PHPStan não é um JSON válido'],
            ["echo ''; exit(0);", 'Saída do PHPStan não é um JSON válido'],
            ["echo '{\"totals\":{}}'; exit(0);", 'Saída do PHPStan fora do formato esperado'],
            ["echo '{\"files\":[],\"errors\":[\"No rules detected\"]}'; exit(1);", 'O PHPStan reportou erros gerais'],
        ] as [$body, $message]) {
            try {
                (new PhpStanRunner($this->fakePhpStan($body)))->run($project);
                self::fail("Deveria falhar: $body");
            } catch (RuntimeException $e) {
                self::assertStringContainsString($message, $e->getMessage(), $body);
            }
        }
    }

    public function testFileThatCausesASevereErrorLeavesTheListAndThePhpStanRunsAgain(): void
    {
        $project = $this->temporaryProject(['bom.php' => "<?php\n", 'ruim.php' => "<?php\n", 'sub/outro.php' => "<?php\n"]);
        $root = (string) realpath($project);
        $calls = $this->temporaryProject() . '/chamadas.log';
        $fake = $this->fakePhpStan(<<<PHP
            file_put_contents('$calls', (str_contains(\$config, 'ruim.php') ? 'com-ruim' : 'sem-ruim') . "\\n", FILE_APPEND);
            if (str_contains(\$config, 'ruim.php')) {
                echo json_encode(['totals' => ['errors' => 0, 'file_errors' => 1], 'files' => ['$root/ruim.php' => ['errors' => 1, 'messages' => [
                    ['message' => 'Internal error: boom', 'line' => null, 'ignorable' => false, 'identifier' => 'phpstan.internal'],
                ]]], 'errors' => []]);
                exit(1);
            }
            echo json_encode(['totals' => ['errors' => 0, 'file_errors' => 1], 'files' => ['$root/bom.php' => ['errors' => 1, 'messages' => [
                ['message' => 'x', 'line' => 1, 'ignorable' => false, 'identifier' => 'tcc.crypto.weakCipher'],
                ['message' => 'regra comum', 'line' => 1, 'ignorable' => true, 'identifier' => 'new.static'],
            ]]], 'errors' => []]);
            exit(1);
            PHP);

        $issues = (new PhpStanRunner($fake))->run($project);

        self::assertSame("com-ruim\nsem-ruim\n", file_get_contents($calls));
        self::assertSame(
            [["$root/bom.php", 'new.static'], ["$root/bom.php", 'tcc.crypto.weakCipher'], ["$root/ruim.php", PhpStanRunner::EXCLUDED_FILE]],
            array_map(static fn (array $i) => [$i['file'], $i['identifier']], $issues),
        );
        self::assertSame('erro grave do PHPStan: Internal error: boom', $issues[2]['message']);
    }

    public function testGivesUpWhenSevereErrorsKeepComingBack(): void
    {
        $project = $this->temporaryProject(['a.php' => "<?php\n", 'b.php' => "<?php\n", 'c.php' => "<?php\n", 'd.php' => "<?php\n"]);
        $root = (string) realpath($project);
        $fake = $this->fakePhpStan(<<<PHP
            foreach (['a', 'b', 'c', 'd'] as \$name) {
                if (str_contains(\$config, "/\$name.php")) {
                    echo json_encode(['totals' => [], 'files' => ["$root/\$name.php" => ['errors' => 1, 'messages' => [
                        ['message' => "erro em \$name", 'line' => 1, 'ignorable' => false, 'identifier' => 'phpstan.reflection'],
                    ]]], 'errors' => []]);
                    exit(1);
                }
            }
            echo '{"totals":{},"files":[],"errors":[]}';
            PHP);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('O PHPStan terminou com erros graves mesmo depois de excluir arquivos');

        (new PhpStanRunner($fake))->run($project);
    }

    public function testProjectWithoutPhpFilesDoesNotRunPhpStan(): void
    {
        $project = $this->temporaryProject(['.env' => "A=1\n", 'dados.json' => '{}']);
        $calls = $this->temporaryProject() . '/chamadas.log';
        $fake = $this->fakePhpStan("file_put_contents('$calls', 'rodou'); echo '" . self::EMPTY_REPORT . "';");

        self::assertSame([], (new PhpStanRunner($fake))->run($project));
        self::assertFileDoesNotExist($calls);
    }

    public function testFileNameThatIsNotUtf8IsLeftOutWithANote(): void
    {
        $project = $this->temporaryProject(['ok.php' => "<?php\n"]);
        file_put_contents("$project/caf\xe9.php", "<?php\n");
        $record = $this->temporaryProject() . '/config.txt';
        $fake = $this->fakePhpStan("file_put_contents('$record', \$config); echo '" . self::EMPTY_REPORT . "';");

        $issues = (new PhpStanRunner($fake))->run($project);

        preg_match_all('/^        - "(.*)"$/m', (string) file_get_contents($record), $paths);
        self::assertSame([(string) realpath($project) . '/ok.php'], $paths[1]);
        self::assertSame([PhpStanRunner::EXCLUDED_FILE], array_column($issues, 'identifier'));
        self::assertSame('o nome do arquivo não é UTF-8 válido', $issues[0]['message']);
    }

    public function testContextSuffixOfTraitErrorsIsRemoved(): void
    {
        self::assertSame('/p/a.php', PhpStanRunner::stripContext('/p/a.php (in context of class Foo\Bar)'));
        self::assertSame('/p/a.php', PhpStanRunner::stripContext('/p/a.php (in context of trait T)'));
        self::assertSame('/p/a.php', PhpStanRunner::stripContext('/p/a.php'));
        self::assertSame('/p/a (b).php', PhpStanRunner::stripContext('/p/a (b).php'));
    }

    public function testMissingProjectFolderIsAnError(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Pasta do projeto não encontrada');

        (new PhpStanRunner($this->fakePhpStan('exit(0);')))->run('/nao/existe');
    }
}
