<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tcc\PhpStan\Evidence;
use Tcc\PhpStan\FileFacts;
use Tcc\PhpStan\PasswordContext;
use Tcc\PhpStan\SourceScanner;

/**
 * Leitura sintática do código .php (categoria 7 e contexto de senha da categoria 8), sem o PHPStan: padrões do escopo,
 * linha do literal, marcadores e nomes que não valem, arrays de arquivos de configuração e índice de definições.
 */
final class SourceScannerTest extends TestCase
{
    /**
     * @return list<array{int, string, int, string}> [linha, tipo, CWE, nome ou formato]; o código começa na linha 2
     */
    private static function occurrences(string $code, ?string $path = null): array
    {
        $facts = SourceScanner::scan("<?php\n$code", $path);
        $found = array_map(
            static fn ($o) => [$o->line, $o->evidence->kind, $o->evidence->cwe, (string) ($o->evidence->details['name'] ?? $o->evidence->details['format'] ?? '')],
            $facts->occurrences,
        );
        usort($found, static fn (array $a, array $b) => $a[0] <=> $b[0]);

        return $found;
    }

    public function testLiteralAssignedToASecretNameIsReportedOnTheLiteralLine(): void
    {
        $named = Evidence::NAMED_LITERAL;

        self::assertSame([
            [2, $named, 259, 'dbPassword'],
            [3, $named, 798, 'api_key'],
            [4, $named, 259, 'SENHA_ADMIN'],
            [5, $named, 259, 'DB_PASS'],
            [6, $named, 798, 'API_TOKEN'],
            [7, $named, 259, 'SMTP_PWD'],
            [8, $named, 798, 'chave_secreta'],
        ], self::occurrences(<<<'PHP'
            $dbPassword = 'S3nh@Forte2026';
            $api_key = 'abc123def';
            $SENHA_ADMIN = 'admin123';
            const DB_PASS = 'rootpass';
            define('API_TOKEN', 'tok123');
            \define('App\Cfg\SMTP_PWD', 'smtp-secret');
            $chave_secreta = 'segredo-do-sistema';
            PHP));
    }

    public function testEveryAssignmentTargetKind(): void
    {
        $targets = array_map(static fn (array $o) => $o[3], self::occurrences(<<<'PHP'
            class Cfg
            {
                const SECRET = 'a';
                private $password = 'b';
                public static $apiKey = 'c';
                public function run($senha = 'd')
                {
                    $this->token = 'e';
                    self::$pwd = 'f';
                    $config['password'] = 'g';
                    $x = ['auth' => 'h'];
                    static $pass = 'i';
                }
            }
            PHP));

        self::assertSame(['SECRET', 'password', 'apiKey', 'senha', 'token', 'pwd', 'password', 'auth', 'pass'], $targets);
    }

    public function testNothingThatIsNotASecretLiteralAssignmentIsReported(): void
    {
        self::assertSame([], self::occurrences(<<<'PHP'
            $password = '';
            $password = '   ';
            $password = 'changeme';
            $password = 'your_password_here';
            $password = '${DB_PASSWORD}';
            $token = getenv('API_TOKEN');
            $secret = $_ENV['APP_SECRET'];
            $passo = 'abc';
            $author = 'Maria';
            $chave = 'id';
            $key = 'abc';
            if ($x === 'password') {}
            switch ($campo) { case 'senha': break; }
            $password = $_POST['password'];
            $password = 'abc' . $sufixo;
            $password = "prefixo-$sufixo";
            $password = 123456;
            $password .= 'abc';
            $nome = 'senha';
            [$password, $senha] = ['a', 'b'];
            $erros['senha'] = 'Informe a senha';
            $password = 'duas palavras';
            define('API_TOKEN', 'um token qualquer');
            $rotulos = ['password' => "Senha do\tusuário", 'auth' => 'Entre com\nsua conta'];
            PHP));
    }

    /** Decisão de 27/10/2026: frase só é descartada na heurística por nome; as pontas em branco não a tornam frase. */
    public function testSentencesAreDroppedByNameButKnownFormatsAndPaddedSecretsAreNot(): void
    {
        $aws = 'AKIA' . 'IOSFODNN7EXAMPLE';

        self::assertSame([
            [2, Evidence::NAMED_LITERAL, 259, 'senha'],
            [3, Evidence::KNOWN_FORMAT, 798, 'aws-access-key'],
            [4, Evidence::KNOWN_FORMAT, 798, 'aws-access-key'],
        ], self::occurrences(<<<PHP
            \$senha = '  segredo-com-espacos-nas-pontas  ';
            \$mensagem = 'A chave $aws foi revogada';
            \$password = 'minha senha $aws';
            \$password = 'minha senha qualquer';
            PHP));
    }

    public function testConcatenationOfLiteralsIsALiteral(): void
    {
        self::assertSame([[2, Evidence::NAMED_LITERAL, 259, 'password']], self::occurrences('$password = \'ab\' . \'cd\';'));
    }

    public function testLiteralIsReportedOnItsOwnLineEvenWhenTheAssignmentStartsEarlier(): void
    {
        self::assertSame([[3, Evidence::NAMED_LITERAL, 259, 'senha']], self::occurrences("\$senha =\n    'segredo-na-linha-de-baixo';"));
    }

    public function testKnownFormatsAreReportedInAnyLiteralRegardlessOfTheName(): void
    {
        $aws = 'AKIA' . 'IOSFODNN7EXAMPLE';
        $pem = '-----BEGIN ' . 'RSA PRIVATE KEY-----';

        self::assertSame([
            [2, Evidence::KNOWN_FORMAT, 798, 'aws-access-key'],
            [3, Evidence::KNOWN_FORMAT, 798, 'private-key'],
            [6, Evidence::KNOWN_FORMAT, 798, 'aws-access-key'],
        ], self::occurrences("\$id = '$aws';\n\$texto = <<<EOT\n$pem\nEOT;\nfuncao('$aws');"));
    }

    public function testSecretNameAndKnownFormatOnTheSameLiteralGiveTwoEvidencesOnTheSameLine(): void
    {
        $aws = 'AKIA' . 'IOSFODNN7EXAMPLE';
        $lines = array_map(static fn (array $o) => [$o[0], $o[1]], self::occurrences("\$apiKey = '$aws';"));

        self::assertEqualsCanonicalizing([[2, Evidence::KNOWN_FORMAT], [2, Evidence::NAMED_LITERAL]], $lines);
    }

    public function testArraysReturnedByConfigFilesBelongToTheConfigFileScanner(): void
    {
        $code = "define('API_TOKEN', 'tok123');\nreturn ['db' => ['password' => 'p1'], 'x' => 'y'];\n\$senha = 's1';";

        // arquivo de configuração: o array devolvido sai, o resto (define e atribuição) continua
        self::assertSame([[2, Evidence::NAMED_LITERAL, 798, 'API_TOKEN'], [4, Evidence::NAMED_LITERAL, 259, 'senha']], self::occurrences($code, 'config.php'));
        self::assertSame([[2, Evidence::NAMED_LITERAL, 798, 'API_TOKEN'], [4, Evidence::NAMED_LITERAL, 259, 'senha']], self::occurrences($code, 'app/config/db.php'));
        self::assertSame([[2, Evidence::NAMED_LITERAL, 798, 'API_TOKEN'], [3, Evidence::NAMED_LITERAL, 259, 'password'], [4, Evidence::NAMED_LITERAL, 259, 'senha']], self::occurrences($code, 'src/settings.php'));
        self::assertCount(3, self::occurrences($code), 'sem caminho conhecido, vale como código');
    }

    public function testKnownFormatInsideAConfigArrayIsAlsoLeftToTheConfigFileScanner(): void
    {
        $aws = 'AKIA' . 'IOSFODNN7EXAMPLE';

        self::assertSame([], self::occurrences("return ['id' => '$aws'];", 'config.php'));
        self::assertCount(1, self::occurrences("return ['id' => '$aws'];", 'routes.php'));
        self::assertCount(1, self::occurrences("\$id = '$aws';\nreturn ['x' => 1];", 'config.php'), 'fora do array devolvido, é código');
    }

    public function testDefinitionsIndexLinksAValueToTheLineOfItsLiteral(): void
    {
        $facts = SourceScanner::scan(<<<'PHP'
            <?php
            $user = 'root';
            $pass = 'root';
            const DB = 'valor';
            $generico = 'segredo-x';
            function f() {
                $generico = 'segredo-x';
            }
            PHP);

        self::assertSame(3, $facts->locate('$pass', 'root', 10), 'a mesma chave vale mais que a ordem');
        self::assertSame(2, $facts->locate('$user', 'root', 10));
        self::assertSame(4, $facts->locate('DB', 'valor', 1), 'sem nenhuma definição antes, a primeira depois');
        self::assertSame(5, $facts->locate('$generico', 'segredo-x', 6), 'a mais próxima antes do uso');
        self::assertSame(7, $facts->locate('$generico', 'segredo-x', 8));
        self::assertSame(3, $facts->locate('$outra', 'root', 99), 'sem a chave, vale o valor e a definição mais próxima antes do uso');
        self::assertNull($facts->locate('$pass', 'inexistente', 10));
    }

    public function testNeitherOccurrencesNorDefinitionsKeepTheSecretValue(): void
    {
        $facts = SourceScanner::scan("<?php\n\$password = 'valor-secreto-123';");

        self::assertStringNotContainsString('valor-secreto-123', serialize($facts));
        self::assertStringNotContainsString('valor-secreto-123', $facts->occurrences[0]->evidence->toMessage());
    }

    public function testFileWithoutPhpCodeGivesNoFacts(): void
    {
        self::assertEquals(new FileFacts(), SourceScanner::scan('texto qualquer {{{ sem código PHP'));
    }

    /** @param array{context: string, name: string}|null $expected */
    #[DataProvider('hashContexts')]
    public function testPasswordContextOfHashCalls(string $code, ?array $expected): void
    {
        $php = "<?php\n$code";
        $facts = SourceScanner::scan($php);
        $contexts = [];

        foreach ([['md5(', 4], ['sha1(', 5], ['hash(', 5], ['crypt(', 6]] as [$needle]) {
            $position = strpos($php, $needle);

            if ($position !== false) {
                $contexts[] = $facts->passwordHashContext($position);
            }
        }

        self::assertSame($expected === null ? [null] : [$expected], $contexts, $code);
    }

    /** @return iterable<string, array{string, ?array{context: string, name: string}}> */
    public static function hashContexts(): iterable
    {
        $argument = PasswordContext::ARGUMENT;

        yield 'argumento: chave de array' => ['$h = md5($_POST[\'senha\']);', ['context' => $argument, 'name' => 'senha']];
        yield 'argumento: variável' => ['$x = sha1($password);', ['context' => $argument, 'name' => 'password']];
        yield 'argumento: propriedade' => ['$x = md5($this->pwd);', ['context' => $argument, 'name' => 'pwd']];
        yield 'argumento: método' => ['$x = sha1($user->getPassword());', ['context' => $argument, 'name' => 'getPassword']];
        yield 'argumento: dentro de outra expressão' => ['$x = md5(trim($salt . $senha));', ['context' => $argument, 'name' => 'senha']];
        yield 'argumento: chave literal passada a uma chamada' => ['$x = md5($req->get(\'password\'));', ['context' => $argument, 'name' => 'password']];
        yield 'argumento de hash(): o 2º' => ['$x = hash(\'sha256\', $senha);', ['context' => $argument, 'name' => 'senha']];
        yield 'resultado gravado em variável de senha' => ['$password = md5($input);', ['context' => PasswordContext::ASSIGNMENT, 'name' => 'password']];
        yield 'resultado gravado em propriedade de senha' => ['$this->senha = sha1($input);', ['context' => PasswordContext::ASSIGNMENT, 'name' => 'senha']];
        yield 'resultado gravado em chave de array' => ['$u[\'passwd\'] = md5($input);', ['context' => PasswordContext::ASSIGNMENT, 'name' => 'passwd']];
        yield 'resultado numa chave de senha de um array literal' => ['$r = [\'password\' => md5($input)];', ['context' => PasswordContext::ARRAY_ITEM, 'name' => 'password']];
        yield 'resultado comparado com senha' => ['if (md5($input) === $row[\'senha\']) {}', ['context' => PasswordContext::COMPARISON, 'name' => 'senha']];
        yield 'resultado comparado, lado direito' => ['if ($stored->password == sha1($input)) {}', ['context' => PasswordContext::COMPARISON, 'name' => 'password']];
        yield 'resultado passado a função de nome de senha' => ['$user->setPassword(sha1($input));', ['context' => PasswordContext::CALL, 'name' => 'setPassword']];
        yield 'resultado embrulhado em outra chamada' => ['$senha = strtolower(md5($input));', ['context' => PasswordContext::ASSIGNMENT, 'name' => 'senha']];
        yield 'checksum' => ['$etag = md5($conteudo);', null];
        yield 'chave de cache' => ['$chave = md5($url);', null];
        yield 'token não é senha' => ['$x = md5($token);', null];
        yield 'palavra parecida' => ['$x = md5($passo);', null];
        yield 'comparação sem senha' => ['if (md5($a) === $b) {}', null];
        yield 'função de nome de senha em outra instrução' => ['$x = md5($a); $user->setPassword($b);', null];
        yield 'dentro de closure a atribuição de fora não vale' => ['$senha = function ($v) { return md5($v); };', null];
    }
}
