<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation\Ai;

use PHPUnit\Framework\TestCase;
use Tcc\Evaluation\Ai\ProjectInputBuilder;
use Tcc\ProjectFiles;
use Tcc\Tests\Evaluation\TemporaryDirectory;

/**
 * A entrada da IA: os mesmos arquivos do filtro Tcc\ProjectFiles, em ordem de caminho, cabeçalho por arquivo e linhas
 * numeradas "  12| código" com a mesma regra de linhas do gabarito.
 */
final class ProjectInputBuilderTest extends TestCase
{
    use TemporaryDirectory;

    public function testFormatsEachFileWithAHeaderAndNumberedLines(): void
    {
        $dir = $this->temporaryDir();
        self::writeFiles($dir, [
            'index.php' => "<?php\n\techo \$_GET['a'];\n\n?>\n",
            'config/app.ini' => "senha=1\n",
        ]);

        $input = (new ProjectInputBuilder())->build($dir);

        self::assertSame(
            "=== arquivo: config/app.ini ===\n   1| senha=1\n\n"
            . "=== arquivo: index.php ===\n   1| <?php\n   2| \techo \$_GET['a'];\n   3| \n   4| ?>",
            $input->text,
        );
        self::assertSame(2, $input->files);
        self::assertSame(5, $input->lines);
        self::assertSame(mb_strlen($input->text), $input->characters);
        self::assertSame(hash('sha256', $input->text), $input->sha256);
        self::assertSame([], $input->warnings);
    }

    public function testListOnlyModeListsTheSameFilesWithoutTheirCode(): void
    {
        $dir = $this->temporaryDir();
        self::writeFiles($dir, [
            'index.php' => "<?php\n\techo \$_GET['a'];\n\n?>\n",
            'config/app.ini' => "senha=1\n",
            'vendor/lib.php' => "<?php\n",
        ]);

        $input = (new ProjectInputBuilder(listOnly: true))->build($dir);

        self::assertSame("- config/app.ini (1 linhas)\n- index.php (4 linhas)", $input->text);
        self::assertStringNotContainsString('$_GET', $input->text, 'o código não vai no texto: o agente lê os arquivos');
        self::assertSame(2, $input->files);
        self::assertSame(5, $input->lines);
        self::assertSame(hash('sha256', $input->text), $input->sha256);
    }

    public function testSendsExactlyTheFilesThatTheAlgorithmSees(): void
    {
        $dir = $this->temporaryDir();
        self::writeFiles($dir, [
            'b.php' => "<?php\n",
            'B.php' => "<?php\n",
            'a/c.inc' => "<?php\n",
            'a.php' => "<?php\n",
            '.env' => "DB_PASSWORD=x\n",
            'vendor/lib.php' => "<?php\n",
            'node_modules/x/y.php' => "<?php\n",
            '.git/hooks.php' => "<?php\n",
            'LICENSE.txt' => 'licença',
            'README.md' => 'leia-me',
            'dados/config.json' => "{}\n",
        ]);

        $input = (new ProjectInputBuilder())->build($dir);

        preg_match_all('/^=== arquivo: (.+) ===$/m', $input->text, $headers);
        self::assertSame(ProjectFiles::list($dir), $headers[1], 'a lista é a do filtro compartilhado, na mesma ordem');
        self::assertSame(['.env', 'B.php', 'a.php', 'a/c.inc', 'b.php', 'dados/config.json'], $headers[1], 'comparação de bytes: maiúsculas primeiro');
        self::assertStringNotContainsString('licença', $input->text);
        self::assertStringNotContainsString('leia-me', $input->text);
    }

    public function testLineNumbersFollowTheSameRuleAsTheGroundTruthAndTheMetrics(): void
    {
        $dir = $this->temporaryDir();
        self::writeFiles($dir, [
            'crlf.php' => "<?php\r\necho 1;\r\necho 2;\r\n",
            'cr.php' => "<?php\recho 1;\r",
            'sem-quebra-final.php' => "<?php\necho 1;",
            'vazio.php' => '',
        ]);

        $input = (new ProjectInputBuilder())->build($dir);

        self::assertStringContainsString("=== arquivo: cr.php ===\n   1| <?php\n   2| echo 1;\n\n=== arquivo: crlf.php ===", $input->text);
        self::assertStringContainsString("=== arquivo: crlf.php ===\n   1| <?php\n   2| echo 1;\n   3| echo 2;\n\n=== arquivo: sem-quebra-final.php", $input->text);
        self::assertStringContainsString("   2| echo 1;\n\n=== arquivo: vazio.php ===", $input->text);
        self::assertStringEndsWith("=== arquivo: vazio.php ===", $input->text, 'arquivo vazio: só o cabeçalho');
        self::assertStringNotContainsString("\r", $input->text);
        self::assertSame(2 + 3 + 2 + 0, $input->lines);

        $expected = 0;

        foreach (ProjectFiles::list($dir) as $path) {
            $expected += ProjectFiles::countLines((string) file_get_contents("$dir/$path"));
        }

        self::assertSame($expected, $input->lines);
    }

    public function testTheNumberColumnGrowsForFilesWithMoreThan9999Lines(): void
    {
        $dir = $this->temporaryDir();
        self::writeFiles($dir, ['grande.php' => str_repeat("x\n", 10000), 'pequeno.php' => "x\n"]);

        $input = (new ProjectInputBuilder())->build($dir);

        self::assertStringContainsString("\n    1| x\n", $input->text, 'arquivo grande: 5 colunas');
        self::assertStringContainsString("\n10000| x", $input->text);
        self::assertStringContainsString("=== arquivo: pequeno.php ===\n   1| x", $input->text, 'o outro continua com 4 colunas');
    }

    public function testAFileThatIsNotValidUtf8IsConvertedAndReported(): void
    {
        $dir = $this->temporaryDir();
        self::writeFiles($dir, ['latin.php' => "<?php\necho 'a\xE7\xE3o';\n", 'utf8.php' => "<?php\necho 'ação';\n"]);

        $input = (new ProjectInputBuilder())->build($dir);

        self::assertTrue(mb_check_encoding($input->text, 'UTF-8'));
        self::assertStringContainsString("echo 'ação';", $input->text);
        self::assertSame(['latin.php: não é UTF-8 válido; convertido de ISO-8859-1 para o envio'], $input->warnings);
        self::assertNotFalse(json_encode($input->text), 'o texto é UTF-8 válido e codificável em JSON');
    }

    public function testTheOutputIsDeterministicAndNeverShowsAbsolutePaths(): void
    {
        $dir = $this->temporaryDir();
        self::writeFiles($dir, ['x/y.php' => "<?php\n", 'z.php' => "<?php\n"]);
        $builder = new ProjectInputBuilder();

        $first = $builder->build($dir);
        $second = $builder->build($dir . '/');

        self::assertSame($first->text, $second->text);
        self::assertSame($first->sha256, $second->sha256);
        self::assertStringNotContainsString(basename($dir), $first->text, 'nem o nome da pasta do projeto vai à IA');
        self::assertStringNotContainsString('/tmp', $first->text);
    }

    public function testSymbolicLinksAreNotFollowed(): void
    {
        $dir = $this->temporaryDir();
        $outside = $this->temporaryDir();
        self::writeFiles($outside, ['segredo.php' => "<?php // FORA\n"]);
        self::writeFiles($dir, ['a.php' => "<?php\n"]);
        symlink("$outside/segredo.php", "$dir/atalho.php");

        $input = (new ProjectInputBuilder())->build($dir);

        self::assertStringNotContainsString('FORA', $input->text);
        self::assertSame(1, $input->files);
    }
}
