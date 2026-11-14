<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation\Ai;

use PHPUnit\Framework\TestCase;
use Tcc\Evaluation\Ai\AgentWorkspace;
use Tcc\Tests\Evaluation\TemporaryDirectory;

/**
 * A pasta que o agente lê no protocolo v2: só os arquivos do filtro Tcc\ProjectFiles, com os mesmos caminhos, numa
 * pasta de nome neutro, recriada a cada export.
 */
final class AgentWorkspaceTest extends TestCase
{
    use TemporaryDirectory;

    public function testCopiesOnlyTheAnalyzedFilesIntoANeutralFolder(): void
    {
        $projects = $this->temporaryDir();
        $out = $this->temporaryDir();
        self::writeFiles("$projects/proprio-g-01", [
            'public/index.php' => "<?php\necho 1;\n",
            '.env' => "DB_PASSWORD=x\n",
            'README.md' => "# loja\n",
            'vendor/lib.php' => "<?php\n",
        ]);

        $target = (new AgentWorkspace($projects))->write($out, 'proprio-g-01');

        self::assertSame("$out/" . AgentWorkspace::alias('proprio-g-01'), $target);
        self::assertStringNotContainsString('proprio', $target, 'o nome do projeto não aparece na pasta do agente');
        self::assertMatchesRegularExpression('/^projeto-[0-9a-f]{8}$/', basename($target));
        self::assertSame("<?php\necho 1;\n", file_get_contents("$target/public/index.php"));
        self::assertFileExists("$target/.env");
        self::assertFileDoesNotExist("$target/README.md");
        self::assertFileDoesNotExist("$target/vendor/lib.php");
    }

    public function testRebuildsTheFolderFromScratch(): void
    {
        $projects = $this->temporaryDir();
        $out = $this->temporaryDir();
        self::writeFiles("$projects/p", ['a.php' => "<?php\n", 'b.php' => "<?php\n"]);
        $workspace = new AgentWorkspace($projects);
        $workspace->write($out, 'p');
        unlink("$projects/p/b.php");

        $target = $workspace->write($out, 'p');

        self::assertFileExists("$target/a.php");
        self::assertFileDoesNotExist("$target/b.php", 'arquivo removido do projeto não sobra na cópia');
    }
}
