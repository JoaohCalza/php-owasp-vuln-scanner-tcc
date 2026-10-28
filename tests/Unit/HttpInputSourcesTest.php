<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\Expression;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psalm\Type\TaintKind;
use Psalm\Type\TaintKindGroup;
use Tcc\Ast\PhpFile;
use Tcc\Psalm\HttpInputSources;

/**
 * Sources HTTP acrescentadas pelo plugin (regra própria). O efeito no taint é verificado nos testes de integração
 * (tests/Fixtures/sources); aqui só o reconhecimento da expressão.
 */
final class HttpInputSourcesTest extends TestCase
{
    /** @return iterable<string, array{string, bool}> */
    public static function expressions(): iterable
    {
        yield 'cabeçalho HTTP_*' => ["\$_SERVER['HTTP_USER_AGENT']", true];
        yield 'cabeçalho com aspas duplas' => ['$_SERVER["HTTP_X_FORWARDED_FOR"]', true];
        yield 'REQUEST_URI' => ["\$_SERVER['REQUEST_URI']", true];
        yield 'QUERY_STRING' => ["\$_SERVER['QUERY_STRING']", true];
        yield 'PHP_SELF' => ["\$_SERVER['PHP_SELF']", true];
        yield 'PATH_INFO' => ["\$_SERVER['PATH_INFO']", true];
        yield 'nome do arquivo enviado' => ["\$_FILES['foto']['name']", true];
        yield 'tipo do arquivo enviado' => ["\$_FILES['foto']['type']", true];
        yield 'caminho do arquivo enviado' => ["\$_FILES[\$campo]['full_path']", true];
        yield 'corpo da requisição' => ["file_get_contents('php://input')", true];
        yield 'corpo da requisição, maiúsculas' => ["file_get_contents('PHP://INPUT')", true];
        yield 'getallheaders' => ['getallheaders()', true];
        yield 'apache_request_headers' => ['\apache_request_headers()', true];

        yield 'DOCUMENT_ROOT' => ["\$_SERVER['DOCUMENT_ROOT']", false];
        yield 'REMOTE_ADDR' => ["\$_SERVER['REMOTE_ADDR']", false];
        yield 'chave dinâmica' => ['$_SERVER[$chave]', false];
        yield 'chave em minúsculas' => ["\$_SERVER['http_host']", false];
        yield 'tmp_name' => ["\$_FILES['foto']['tmp_name']", false];
        yield 'size' => ["\$_FILES['foto']['size']", false];
        yield '$_FILES inteiro' => ["\$_FILES['foto']", false];
        yield 'outro array' => ["\$dados['HTTP_HOST']", false];
        yield 'arquivo comum' => ["file_get_contents('dados.txt')", false];
        yield 'getenv' => ["getenv('HTTP_HOST')", false];
        yield '$_ENV' => ["\$_ENV['HTTP_HOST']", false];
        yield 'filter_input de GET' => ["filter_input(INPUT_GET, 'q')", true];
        yield 'filter_input de ENV' => ["filter_input(INPUT_ENV, 'q')", false];
    }

    #[DataProvider('expressions')]
    public function testRecognizesOnlyTheScopeSources(string $code, bool $isSource): void
    {
        self::assertSame($isSource, HttpInputSources::isHttpInput(self::expression($code)));
    }

    /**
     * filter_input (decisão 3 de 27/10/2026): source como a superglobal que lê, com a regra do filtro.
     * null = não é source (ou o filtro neutraliza); 'todos' = dado bruto; 'sem html' = proteção parcial de XSS.
     *
     * @return iterable<string, array{string, ?string}>
     */
    public static function filterInputCalls(): iterable
    {
        yield 'GET sem filtro' => ["filter_input(INPUT_GET, 'q')", 'todos'];
        yield 'POST com FILTER_DEFAULT' => ["filter_input(INPUT_POST, 'q', FILTER_DEFAULT)", 'todos'];
        yield 'COOKIE com FILTER_UNSAFE_RAW' => ["filter_input(INPUT_COOKIE, 'q', FILTER_UNSAFE_RAW)", 'todos'];
        yield 'SERVER com cabeçalho' => ["filter_input(INPUT_SERVER, 'HTTP_REFERER')", 'todos'];
        yield 'SERVER com REQUEST_URI' => ["filter_input(INPUT_SERVER, 'REQUEST_URI')", 'todos'];
        yield 'argumentos nomeados' => ["filter_input(var_name: 'q', type: INPUT_GET)", 'todos'];
        yield 'constante totalmente qualificada' => ["\\filter_input(\\INPUT_GET, 'q')", 'todos'];
        yield 'número no lugar da constante' => ["filter_input(1, 'q', 515)", 'sem html'];
        yield 'validação que não limpa' => ["filter_input(INPUT_POST, 'e', FILTER_VALIDATE_EMAIL)", 'todos'];
        yield 'filtro desconhecido' => ["filter_input(INPUT_GET, 'q', \$filtro)", 'todos'];
        yield 'SANITIZE_SPECIAL_CHARS' => ["filter_input(INPUT_GET, 'q', FILTER_SANITIZE_SPECIAL_CHARS)", 'sem html'];
        yield 'SANITIZE_FULL_SPECIAL_CHARS' => ["filter_input(INPUT_GET, 'q', FILTER_SANITIZE_FULL_SPECIAL_CHARS)", 'sem html'];
        yield 'SANITIZE_STRING' => ["filter_input(INPUT_GET, 'q', FILTER_SANITIZE_STRING)", 'sem html'];
        yield 'SANITIZE_URL' => ["filter_input(INPUT_GET, 'q', FILTER_SANITIZE_URL)", 'sem html'];
        yield 'VALIDATE_INT' => ["filter_input(INPUT_GET, 'q', FILTER_VALIDATE_INT)", null];
        yield 'VALIDATE_FLOAT' => ["filter_input(INPUT_GET, 'q', FILTER_VALIDATE_FLOAT)", null];
        yield 'VALIDATE_BOOLEAN' => ["filter_input(INPUT_GET, 'q', FILTER_VALIDATE_BOOLEAN)", null];
        yield 'SANITIZE_NUMBER_INT' => ["filter_input(INPUT_GET, 'q', FILTER_SANITIZE_NUMBER_INT)", null];
        yield 'SANITIZE_NUMBER_FLOAT' => ["filter_input(INPUT_GET, 'q', FILTER_SANITIZE_NUMBER_FLOAT)", null];
        yield 'ENV (como $_ENV)' => ["filter_input(INPUT_ENV, 'APP_ENV')", null];
        yield 'SERVER com chave não controlável' => ["filter_input(INPUT_SERVER, 'DOCUMENT_ROOT')", null];
        yield 'SERVER com chave dinâmica' => ["filter_input(INPUT_SERVER, \$chave)", null];
        yield 'tipo desconhecido' => ["filter_input(\$tipo, 'q')", null];
    }

    #[DataProvider('filterInputCalls')]
    public function testFilterInputFollowsTheFilterRule(string $code, ?string $expected): void
    {
        $taints = HttpInputSources::taints(self::expression($code));
        $withoutHtml = array_values(array_diff(TaintKindGroup::ALL_INPUT, [TaintKind::INPUT_HTML]));

        self::assertSame(match ($expected) {
            'todos' => TaintKindGroup::ALL_INPUT,
            'sem html' => $withoutHtml,
            default => null,
        }, $taints);
    }

    public function testConstantTableMatchesPhp(): void
    {
        foreach (HttpInputSources::CONSTANTS as $name => $value) {
            if (in_array($name, ['FILTER_SANITIZE_STRING', 'FILTER_SANITIZE_STRIPPED'], true)) {
                continue; // obsoletas no PHP 8.1+: ler a constante emitiria aviso
            }

            self::assertSame(constant($name), $value, $name);
        }
    }

    private static function expression(string $code): Expr
    {
        $statement = PhpFile::parse("<?php $code;")?->statements[0];
        self::assertInstanceOf(Expression::class, $statement);

        return $statement->expr;
    }
}
