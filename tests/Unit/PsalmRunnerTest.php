<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use SimpleXMLElement;
use Tcc\Psalm\TaintPlugin;
use Tcc\Tool\PsalmRunner;

/**
 * PsalmRunner sem rodar o Psalm: a config gerada e o isolamento do processo (um "psalm" falso registra os
 * argumentos, a pasta de trabalho e o --root que recebeu).
 */
final class PsalmRunnerTest extends TestCase
{
    private string $tmp;

    protected function setUp(): void
    {
        $this->tmp = sys_get_temp_dir() . '/tcc-teste-' . bin2hex(random_bytes(6));
        mkdir($this->tmp . '/projeto -- & <"teste">', 0777, true);
    }

    protected function tearDown(): void
    {
        self::remove($this->tmp);
    }

    private static function remove(string $path): void
    {
        if (is_dir($path) && !is_link($path)) {
            foreach (array_diff((array) scandir($path), ['.', '..']) as $item) {
                self::remove("$path/$item");
            }

            rmdir($path);
        } elseif (file_exists($path) || is_link($path)) {
            unlink($path);
        }
    }

    public function testConfigComesOnlyFromTheTemplateWithTheProjectInProjectFiles(): void
    {
        $project = $this->tmp . '/projeto -- & <"teste">';
        $config = (new PsalmRunner())->config($project);
        $xml = new SimpleXMLElement($config);

        self::assertStringNotContainsString('{{', $config);
        self::assertSame($project, (string) $xml->projectFiles->directory['name']);
        self::assertSame('true', (string) $xml->projectFiles->ignoreFiles['allowMissingFiles']);
        self::assertSame('8.3', (string) $xml['phpVersion']);
        self::assertSame('1', (string) $xml['threads']);
        self::assertSame('false', (string) $xml['resolveFromConfigFile']);
        self::assertSame(['.php', '.phtml', '.inc'], array_map(
            fn (SimpleXMLElement $extension) => (string) $extension['name'],
            iterator_to_array($xml->fileExtensions->extension, false),
        ));
        self::assertSame(['pdo', 'mysqli'], array_map(
            fn (SimpleXMLElement $extension) => (string) $extension['name'],
            iterator_to_array($xml->enableExtensions->extension, false),
        ));
        self::assertSame(TaintPlugin::class, (string) $xml->plugins->pluginClass['class']);
        self::assertTrue(class_exists(TaintPlugin::class));

        foreach ($xml->stubs->file as $stub) {
            self::assertFileExists((string) $stub['name']);
        }

        // O projeto só aparece em projectFiles (1) e ignoreFiles (6): nem autoloader, nem plugin, nem stub vêm dele
        self::assertSame(7, substr_count($config, htmlspecialchars($project, ENT_XML1 | ENT_QUOTES)));
        self::assertFalse(isset($xml['autoloader']));
        self::assertCount(0, $xml->plugins->plugin);
    }

    public function testRunsPsalmIsolatedFromTheProject(): void
    {
        $project = $this->tmp . '/projeto -- & <"teste">';
        $record = $this->tmp . '/chamada.json';
        $fake = $this->fakePsalm(<<<PHP
            \$root = null;
            foreach (\$argv as \$arg) {
                if (str_starts_with(\$arg, '--root=')) { \$root = substr(\$arg, 7); }
            }
            file_put_contents('$record', json_encode([
                'argv' => array_slice(\$argv, 1),
                'cwd' => getcwd(),
                'root' => \$root,
                'rootFiles' => array_values(array_diff(scandir(\$root), ['.', '..'])),
                'nested' => file_exists(dirname(\$root, 2) . '/autoload.php'),
            ]));
            echo '[]';
            exit(0);
            PHP);

        self::assertSame([], (new PsalmRunner($fake))->run($project));

        $call = json_decode((string) file_get_contents($record), true);
        $realProject = (string) realpath($project);

        self::assertContains('--taint-analysis', $call['argv']);
        self::assertContains('--no-cache', $call['argv']);
        self::assertContains('--output-format=json', $call['argv']);
        self::assertStringStartsNotWith($realProject, $call['cwd']);
        self::assertStringStartsNotWith($realProject, $call['root']);
        self::assertSame([], $call['rootFiles'], 'o --root do Psalm precisa ser uma pasta vazia');
        self::assertFalse($call['nested'], 'dirname(root, 2)/autoload.php não pode existir');
        self::assertDirectoryDoesNotExist($call['root'], 'a pasta temporária é apagada no final');
    }

    public function testExitCodeTwoMeansIssuesFound(): void
    {
        $fake = $this->fakePsalm("echo json_encode([['type' => 'TaintedSql']]); exit(2);");

        self::assertSame([['type' => 'TaintedSql']], (new PsalmRunner($fake))->run($this->tmp));
    }

    public function testOtherExitCodesThrowWithStderr(): void
    {
        $fake = $this->fakePsalm("fwrite(STDERR, 'Could not resolve config path'); exit(1);");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('O Psalm terminou com erro (código 1): Could not resolve config path');

        (new PsalmRunner($fake))->run($this->tmp);
    }

    public function testInvalidJsonThrows(): void
    {
        $fake = $this->fakePsalm("echo 'isto não é JSON'; exit(2);");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Saída do Psalm não é um JSON válido');

        (new PsalmRunner($fake))->run($this->tmp);
    }

    public function testRejectsMissingDirectoryAndGlobCharacters(): void
    {
        $runner = new PsalmRunner($this->fakePsalm('exit(0);'));

        try {
            $runner->run($this->tmp . '/nao-existe');
            self::fail('Deveria recusar uma pasta inexistente');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('não encontrada', $e->getMessage());
        }

        mkdir($this->tmp . '/a*b');
        $this->expectExceptionMessage('não pode conter "*"');
        $runner->run($this->tmp . '/a*b');
    }

    private function fakePsalm(string $body): string
    {
        $path = $this->tmp . '/psalm-falso-' . bin2hex(random_bytes(4)) . '.php';
        file_put_contents($path, "<?php\n$body\n");

        return $path;
    }
}
