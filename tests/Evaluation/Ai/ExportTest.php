<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation\Ai;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tcc\Evaluation\Ai\ExportWriter;
use Tcc\Evaluation\Ai\PromptExporter;
use Tcc\ProjectFiles;

/**
 * O export: o prompt com o código do projeto, pronto para colar como primeira mensagem de um chat novo. Determinístico,
 * sem o nome do projeto e sem nada das outras pastas, e gravado só fora do repositório. Tudo com projetos de fixture em
 * pastas temporárias: nenhum projeto do dataset é exportado.
 */
final class ExportTest extends TestCase
{
    use AiFixtures;

    private string $cwd = '';

    protected function setUp(): void
    {
        $this->cwd = (string) getcwd();
    }

    protected function tearDown(): void
    {
        chdir($this->cwd);
    }

    public function testTheExportIsThePromptWithTheNumberedCodeInPlaceOfThePlaceholder(): void
    {
        $base = $this->makeBase();

        $export = $this->exporter($base)->build('alfa');

        self::assertSame(
            "Regras de teste.\n\n<projeto>\n=== arquivo: index.php ===\n   1| <?php\n   2| \$x = \$_GET['a'];\n   3| echo \$x;\n</projeto>\n\nResponda somente com o JSON.\n",
            $export->text,
        );
        self::assertSame(hash('sha256', $export->text), $export->sha256);
        self::assertSame('alfa', $export->project);
        self::assertSame(1, $export->input->files);
        self::assertSame(3, $export->input->lines);
        self::assertSame([], $export->warnings);
    }

    public function testTheCodeIsTheSameFilesTheAlgorithmSeesInAlphabeticalOrder(): void
    {
        $base = $this->makeBase(['alfa' => [
            'b.php' => "<?php // B\n",
            'a/z.php' => "<?php // AZ\n",
            'A.php' => "<?php // A maiúsculo\n",
            '.env' => "DB_PASSWORD=x\n",
            'vendor/lib.php' => "<?php // VENDOR\n",
            'README.md' => 'leia-me',
        ]]);

        $export = $this->exporter($base)->build('alfa');

        preg_match_all('/^=== arquivo: (.+) ===$/m', $export->text, $headers);
        self::assertSame(ProjectFiles::list("$base/projetos/alfa"), $headers[1]);
        self::assertSame(['.env', 'A.php', 'a/z.php', 'b.php'], $headers[1]);
        self::assertStringNotContainsString('VENDOR', $export->text);
        self::assertStringNotContainsString('leia-me', $export->text);
        self::assertStringContainsString('   1| DB_PASSWORD=x', $export->text);
    }

    public function testTheOutputIsDeterministic(): void
    {
        $base = $this->makeBase(['alfa' => ['a.php' => "<?php\necho 1;\n", 'b/c.php' => "<?php\necho 2;\n"]]);
        $out = $this->temporaryDir();
        $writer = new ExportWriter($this->temporaryDir());

        $first = $this->exporter($base)->build('alfa');
        $path = $writer->write("$out/um", $first);
        touch("$base/projetos/alfa/a.php", time() + 100);
        $second = $this->exporter($base)->build('alfa');
        $again = $writer->write("$out/dois", $second);

        self::assertSame($first->text, $second->text);
        self::assertSame($first->sha256, $second->sha256);
        self::assertSame((string) file_get_contents($path), (string) file_get_contents($again));
        self::assertSame($first->sha256, hash_file('sha256', $path), 'o hash do arquivo é o hash guardado no registro');
    }

    public function testTheContentNeverHasTheProjectNameNorAnythingFromTheOtherFolders(): void
    {
        $base = $this->makeBase(['sard-77' => ['index.php' => "<?php\necho \$_GET['q'];\n"]]);
        self::writeFiles($base, [
            'saidas/algoritmo/sard-77.json' => 'SENTINELA-SAIDA',
            'registros/algoritmo/sard-77.json' => 'SENTINELA-REGISTRO',
            'gabaritos/sard-77.json' => 'SENTINELA-GABARITO',
            'mapeamentos/sard-77.json' => 'SENTINELA-MAPEAMENTO',
            'metricas/padrao/resumo.md' => 'SENTINELA-METRICAS',
            'projetos/FONTES.md' => 'SENTINELA-FONTES',
            'docs/escopo.md' => 'SENTINELA-DOCS',
            'projetos/sard-77/NOTAS.txt' => 'SENTINELA-FORA-DO-FILTRO',
        ]);

        $export = $this->exporter($base)->build('sard-77');

        self::assertStringNotContainsString('sard-77', $export->text);
        self::assertStringNotContainsString('sard', strtolower($export->text));
        self::assertStringNotContainsString('SENTINELA', $export->text);
        self::assertStringNotContainsString($base, $export->text, 'nenhum caminho absoluto');
    }

    public function testWhenTheCodeItselfHasTheProjectNameItIsOnlyAWarning(): void
    {
        $base = $this->makeBase(['dvwa' => ['dvwaPage.php' => "<?php\nfunction dvwaStart() {}\n"]]);

        $export = $this->exporter($base)->build('dvwa');

        self::assertCount(1, $export->warnings);
        self::assertStringContainsString('aparece 2 vez(es) no próprio código', $export->warnings[0]);
        self::assertStringContainsString('é do dataset', $export->warnings[0]);
    }

    public function testAPromptThatHasTheProjectNameIsRefused(): void
    {
        $base = $this->makeBase(['regras' => ['a.php' => "<?php\n"]]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('contém o nome do projeto (regras)');

        $this->exporter($base)->build('regras');
    }

    public function testAProjectWithoutFilesInTheScopeCannotBeExported(): void
    {
        $base = $this->makeBase(['vazio' => ['LICENSE.txt' => 'texto', 'vendor/x.php' => "<?php\n"]]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('não tem arquivos do escopo');

        $this->exporter($base)->build('vazio');
    }

    public function testTheFileIsWrittenOutsideTheRepositoryAsProjectMd(): void
    {
        $base = $this->makeBase();
        $repository = $this->temporaryDir();
        $out = $this->temporaryDir() . '/export/novo';
        $export = $this->exporter($base)->build('alfa');

        $path = (new ExportWriter($repository))->write($out, $export);

        self::assertSame(realpath($this->dirOf($out)) . '/novo/alfa.md', $path);
        self::assertSame($export->text, file_get_contents($path));
    }

    public function testItRefusesToWriteInsideTheRepositoryAndCreatesNothing(): void
    {
        $base = $this->makeBase();
        $repository = $this->temporaryDir();
        $outside = $this->temporaryDir();
        mkdir("$repository/pasta", 0775, true);
        symlink("$repository/pasta", "$outside/atalho");
        $writer = new ExportWriter($repository);
        $export = $this->exporter($base)->build('alfa');

        $cases = [
            'a raiz do repositório' => $repository,
            'uma pasta nova dentro dele' => "$repository/export",
            'uma pasta que já existe nele' => "$repository/pasta",
            'um caminho com barra no fim' => "$repository/export/",
            'um link simbólico para dentro dele' => "$outside/atalho/sub",
            '".." que volta para dentro dele' => "$outside/../" . basename($repository) . '/export',
        ];

        foreach ($cases as $label => $directory) {
            try {
                $writer->write($directory, $export);
                self::fail("Gravou em $label.");
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString('Recuso gravar', $e->getMessage(), $label);
            }
        }

        self::assertSame([], glob("$repository/*/*") ?: [], 'nada foi criado dentro do repositório');
        self::assertDirectoryDoesNotExist("$repository/export");
        self::assertFileDoesNotExist("$repository/alfa.md");
    }

    public function testARelativeFolderIsResolvedFromTheCurrentDirectory(): void
    {
        $base = $this->makeBase();
        $repository = $this->temporaryDir();
        $export = $this->exporter($base)->build('alfa');
        chdir($repository);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Recuso gravar');

        try {
            (new ExportWriter($repository))->write('export', $export);
        } finally {
            self::assertDirectoryDoesNotExist("$repository/export");
        }
    }

    public function testTheRealRepositoryIsProtectedToo(): void
    {
        $base = $this->makeBase();
        $root = dirname(__DIR__, 3);
        $export = $this->exporter($base)->build('alfa');
        $target = $root . '/ia-export-teste-' . bin2hex(random_bytes(4));

        try {
            (new ExportWriter($root))->write($target, $export);
            self::fail('Gravou dentro do repositório.');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('Recuso gravar', $e->getMessage());
        }

        self::assertDirectoryDoesNotExist($target);
    }

    public function testPathsWithDotDotAfterAMissingFolderAndEmptyOnesAreRefused(): void
    {
        $base = $this->makeBase();
        $export = $this->exporter($base)->build('alfa');
        $writer = new ExportWriter($this->temporaryDir());
        $outside = $this->temporaryDir();

        foreach (['', "$outside/nao-existe/../x"] as $directory) {
            try {
                $writer->write($directory, $export);
                self::fail("Aceito: \"$directory\"");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    private function exporter(string $base): PromptExporter
    {
        return new PromptExporter("$base/projetos", $this->prompt($base));
    }

    private function dirOf(string $path): string
    {
        return dirname($path);
    }
}
