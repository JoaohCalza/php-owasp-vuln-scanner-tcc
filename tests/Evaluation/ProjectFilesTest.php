<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation;

use App\ZipExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tcc\ProjectFiles;
use ZipArchive;

/** O filtro de arquivos compartilhado (Tcc\ProjectFiles): o algoritmo e a IA veem o mesmo conjunto de arquivos. */
final class ProjectFilesTest extends TestCase
{
    use TemporaryDirectory;

    public function testWantedFilesFollowTheUploadFilter(): void
    {
        foreach (['index.php', 'src/view.PHTML', 'lib/funcoes.inc', 'config/app.yml', 'app.json', '.env', '.env.local'] as $path) {
            self::assertTrue(ProjectFiles::isWanted($path), $path);
        }

        foreach ([
            'vendor/autoload.php', 'modulo/vendor/lib.php', 'node_modules/x/index.php', '.git/hooks/a.php',
            'assets/app.js', 'README.md', 'logo.png',
        ] as $path) {
            self::assertFalse(ProjectFiles::isWanted($path), $path);
        }
    }

    /** Decidido em 27/10/2026: o algoritmo não lê .xml, .neon e .conf, então nem o upload nem a IA os recebem. */
    public function testXmlNeonAndConfAreNotPartOfTheProjectFiles(): void
    {
        foreach (['psalm.xml', 'phpunit.xml.dist', 'config/web.xml', 'phpstan.neon', 'phpstan.neon.dist', 'config/app.neon',
            'nginx.conf', 'apache/site.CONF', 'settings.XML'] as $path) {
            self::assertFalse(ProjectFiles::isWanted($path), $path);
        }

        self::assertSame(['php', 'phtml', 'inc', 'ini', 'yml', 'yaml', 'json', 'env'], ProjectFiles::ALLOWED_EXTENSIONS);
    }

    public function testPhpFilesAreRecognizedByExtension(): void
    {
        self::assertTrue(ProjectFiles::isPhp('a.php'));
        self::assertTrue(ProjectFiles::isPhp('b/c.PHTML'));
        self::assertTrue(ProjectFiles::isPhp('d.inc'));
        self::assertFalse(ProjectFiles::isPhp('config.ini'));
        self::assertFalse(ProjectFiles::isPhp('.env'));
    }

    public function testListIsSortedRelativeAndSkipsIgnoredDirectoriesAndSymlinks(): void
    {
        $dir = $this->temporaryDir();
        self::writeFiles($dir, [
            'index.php' => "<?php\n",
            'B.php' => "<?php\n",
            'a/z.php' => "<?php\n",
            'a/b.inc' => "<?php\n",
            'config.ini' => "x = 1\n",
            'psalm.xml' => "<psalm/>\n",
            'phpstan.neon' => "parameters:\n",
            'nginx.conf' => "server {}\n",
            'leia.md' => "texto\n",
            'vendor/lib.php' => "<?php\n",
            'sub/node_modules/x.php' => "<?php\n",
            '.git/config.php' => "<?php\n",
        ]);
        symlink("$dir/index.php", "$dir/atalho.php");
        symlink("$dir/a", "$dir/pasta-atalho");

        self::assertSame(['B.php', 'a/b.inc', 'a/z.php', 'config.ini', 'index.php'], ProjectFiles::list($dir));
    }

    /** @param list<string> $expected */
    #[DataProvider('contents')]
    public function testLinesFollowThePhpLexerRule(string $contents, array $expected): void
    {
        self::assertSame($expected, ProjectFiles::splitLines($contents));
        self::assertSame(count($expected), ProjectFiles::countLines($contents));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function contents(): array
    {
        return [
            'vazio' => ['', []],
            'sem quebra no fim' => ["a\nb", ['a', 'b']],
            'com quebra no fim' => ["a\nb\n", ['a', 'b']],
            'linha vazia no fim' => ["a\n\n", ['a', '']],
            'só uma quebra' => ["\n", ['']],
            'CRLF' => ["a\r\nb\r\n", ['a', 'b']],
            'CR sozinho' => ["a\rb", ['a', 'b']],
            'misturado' => ["a\r\n\rb\n", ['a', '', 'b']],
        ];
    }

    public function testLineNumbersAreTheSameAsTheTokenizer(): void
    {
        $code = "<?php\r\n\$a = 1;\r\$b = 2;\n\n\$c = 3;";
        $lineOfC = null;

        foreach (token_get_all($code) as $token) {
            if (is_array($token) && $token[0] === T_VARIABLE && $token[1] === '$c') {
                $lineOfC = $token[2];
            }
        }

        self::assertSame(5, $lineOfC);
        self::assertSame('$c = 3;', ProjectFiles::splitLines($code)[$lineOfC - 1]);
        self::assertSame(5, ProjectFiles::countLines($code));
    }

    public function testUploadExtractionKeepsExactlyTheSameFiles(): void
    {
        $source = $this->temporaryDir();
        $files = [
            'projeto/index.php' => "<?php\necho 1;\n",
            'projeto/src/view.phtml' => "<p>x</p>\n",
            'projeto/config/.env.example' => "SENHA=x\n",
            'projeto/config/app.yaml' => "a: 1\n",
            'projeto/vendor/lib.php' => "<?php\n",
            'projeto/node_modules/x/y.php' => "<?php\n",
            'projeto/.git/z.php' => "<?php\n",
            'projeto/img/logo.png' => 'png',
            'projeto/docs/leia.md' => "# leia\n",
            'projeto/psalm.xml' => "<psalm autoloader=\"bootstrap.php\"/>\n",
            'projeto/phpstan.neon' => "parameters:\n    bootstrapFiles: [bootstrap.php]\n",
            'projeto/config/site.conf' => "server {}\n",
        ];
        self::writeFiles($source, $files);
        $zipPath = $this->temporaryDir() . '/projeto.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);

        foreach ($files as $path => $contents) {
            $zip->addFromString($path, $contents);
        }

        $zip->close();
        $root = (new ZipExtractor())->extract($zipPath, $this->temporaryDir());

        self::assertSame(['config/.env.example', 'config/app.yaml', 'index.php', 'src/view.phtml'], ProjectFiles::list($root));
        self::assertSame(ProjectFiles::list("$source/projeto"), ProjectFiles::list($root));

        // O psalm.xml e o phpstan.neon do upload nem chegam ao disco (não basta o filtro de listagem escondê-los)
        foreach (['psalm.xml', 'phpstan.neon', 'config/site.conf'] as $dropped) {
            self::assertFileDoesNotExist("$root/$dropped", $dropped);
        }
    }
}
