<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tcc\Ast\SyntaxCheck;

final class SyntaxCheckTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/tcc-sintaxe-' . bin2hex(random_bytes(6));

        foreach ([
            'ok.php' => "<?php echo \$_GET['a'];\n",
            'quebrado.php' => "<?php\necho 1;\nfunction ( {\n",
            'views/quebrado.phtml' => "<p><?= \$x ?></p><?php if ( ?>\n",
            'lib/quebrado.inc' => "<?php class {\n",
            'vendor/quebrado.php' => "<?php class {\n",
            'modulo/node_modules/quebrado.php' => "<?php class {\n",
            'notas.txt' => "<?php class {\n",
        ] as $file => $code) {
            @mkdir(dirname("$this->dir/$file"), 0777, true);
            file_put_contents("$this->dir/$file", $code);
        }
    }

    protected function tearDown(): void
    {
        foreach (['ok.php', 'quebrado.php', 'views/quebrado.phtml', 'lib/quebrado.inc', 'vendor/quebrado.php',
            'modulo/node_modules/quebrado.php', 'notas.txt'] as $file) {
            unlink("$this->dir/$file");
        }

        foreach (['views', 'lib', 'vendor', 'modulo/node_modules', 'modulo', ''] as $dir) {
            rmdir(rtrim("$this->dir/$dir", '/'));
        }
    }

    public function testReportsOnlyAnalyzedFilesWithSyntaxErrors(): void
    {
        $errors = SyntaxCheck::errors($this->dir);

        self::assertSame(['lib/quebrado.inc', 'quebrado.php', 'views/quebrado.phtml'], array_keys($errors));
        self::assertStringContainsString('line 3', $errors['quebrado.php']);
    }
}
