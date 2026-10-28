<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\NodeFinder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tcc\Ast\PhpFile;
use Tcc\Rule\RealpathPrefixGuard;

/**
 * Regra própria: realpath + verificação de prefixo do diretório permitido é sanitizer completo de Path Traversal.
 * Em cada trecho, o sink é a última chamada a readfile.
 */
final class RealpathPrefixGuardTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function protectedCode(): iterable
    {
        yield 'if com str_starts_with' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            if (str_starts_with($c, $base)) { readfile($c); }
            PHP];
        yield 'if com && e verificação de false' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            if ($c !== false && str_starts_with($c, $base . '/')) { readfile($c); }
            PHP];
        yield 'if com strpos === 0' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            if (strpos($c, $base) === 0) { readfile($c); }
            PHP];
        yield 'if com 0 === strpos' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            if (0 === strpos($c, $base)) { readfile($c); }
            PHP];
        yield 'saída antecipada com exit' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            if ($c === false || !str_starts_with($c, $base)) { http_response_code(403); exit; }
            readfile($c);
            PHP];
        yield 'saída antecipada com strpos !== 0 e return, dentro de função' => [<<<'PHP'
            function baixar($base) {
                $c = realpath($base . '/' . $_GET['f']);
                if (strpos($c, $base) !== 0) { return; }
                readfile($c);
            }
            PHP];
        yield 'saída antecipada com throw, sink num bloco interno' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            if (str_starts_with($c, $base) === false) { throw new RuntimeException('caminho inválido'); }
            if (is_file($c)) { readfile($c); }
            PHP];
        yield 'verificação com && no mesmo comando' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            str_starts_with($c, $base) && readfile($c);
            PHP];
    }

    /** @return iterable<string, array{string}> */
    public static function unprotectedCode(): iterable
    {
        yield 'verificação sem realpath' => [<<<'PHP'
            $c = $base . '/' . $_GET['f'];
            if (str_starts_with($c, $base)) { readfile($c); }
            PHP];
        yield 'realpath sem verificação' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            readfile($c);
            PHP];
        yield 'regex não conta' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            if (preg_match('#^/var/www/#', $c)) { readfile($c); }
            PHP];
        yield 'sink no else' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            if (str_starts_with($c, $base)) { echo 'ok'; } else { readfile($c); }
            PHP];
        yield 'if negado que não sai' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            if (!str_starts_with($c, $base)) { error_log('suspeito'); }
            readfile($c);
            PHP];
        yield 'verificação de outra variável' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            $d = realpath($base . '/' . $_GET['g']);
            if (str_starts_with($d, $base)) { readfile($c); }
            PHP];
        yield 'prefixo com substr' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            if (substr($c, 0, 9) === '/var/www/') { readfile($c); }
            PHP];
        yield 'strpos frouxo (== 0)' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            if (strpos($c, $base) == 0) { readfile($c); }
            PHP];
        yield 'realpath depois do sink' => [<<<'PHP'
            if (str_starts_with($c, $base)) { readfile($c); }
            $c = realpath($base . '/' . $_GET['f']);
            PHP];
        yield 'argumento que não é variável' => [<<<'PHP'
            $c = realpath($base . '/' . $_GET['f']);
            if (str_starts_with($c, $base)) { readfile($c . '.txt'); }
            PHP];
    }

    #[DataProvider('protectedCode')]
    public function testRecognizesTheGuard(string $code): void
    {
        [$file, $argument] = self::sinkArgument($code);

        self::assertTrue(RealpathPrefixGuard::protects($file, $argument));
    }

    #[DataProvider('unprotectedCode')]
    public function testKeepsTheFindingWithoutTheFullGuard(string $code): void
    {
        [$file, $argument] = self::sinkArgument($code);

        self::assertFalse(RealpathPrefixGuard::protects($file, $argument));
    }

    /** @return array{PhpFile, Node} o arquivo e o 1º argumento da última chamada a readfile */
    private static function sinkArgument(string $code): array
    {
        $file = PhpFile::parse("<?php\n$code\n");
        self::assertNotNull($file);

        $calls = (new NodeFinder())->find($file->statements, fn (Node $n) => $n instanceof FuncCall
            && $n->name instanceof Node\Name
            && $n->name->toString() === 'readfile');
        $call = $calls === [] ? null : $calls[array_key_last($calls)];
        self::assertInstanceOf(FuncCall::class, $call);

        return [$file, $call->getArgs()[0]->value];
    }
}
