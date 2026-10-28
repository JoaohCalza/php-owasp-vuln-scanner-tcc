<?php

declare(strict_types=1);

namespace Tcc\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tcc\AnalysisResult;
use Tcc\Analyzer;
use Tcc\Enum\Category;
use Tcc\Finding;
use Tcc\Rule\ConfigFileSecretsRule;
use Tcc\Tests\Support\TemporaryProject;
use Tcc\Tool\PhpStanIssueMapper;
use Tcc\Tool\PhpStanRunner;
use Tcc\Tool\ToolStep;

/**
 * PHPStan de verdade (com as regras próprias das categorias 7 e 8) + mapeador + scanner de arquivos de configuração
 * sobre cada projeto de tests/Fixtures/structural/<caso>, com o resultado esperado em expected.json. A comparação é
 * exata: um achado a mais (falso positivo) ou a menos (falso negativo) falha. Sem o Psalm: só o que é da tarefa 02.
 *
 * Em cada fonte .php dos casos, a linha marcada "+CWE" no comentário deve gerar um achado e a marcada "-" não; as
 * marcadas "FP" e "FN" documentam os limites conhecidos (edge/limitations.php).
 *
 * Casos: credentials (nomes de segredo, frases, senha de conexão em PDO, mysqli, mysqli_real_connect e pg_pconnect, chave
 * de cifra), crypto (hash de senha, cifra e IV), config-files (.env, .ini, .yml, .json, config.php e a divisão com as
 * regras do PHPStan) e edge (traits, erro de sintaxe, comentários de supressão, .phtml/.inc, pastas ignoradas e nomes com
 * caracteres especiais).
 */
#[Group('phpstan')]
final class StructuralCasesTest extends TestCase
{
    use TemporaryProject;

    private const FIXTURES = __DIR__ . '/../Fixtures/structural';

    /** O pipeline das categorias 7 e 8, o mesmo de Analyzer::create() sem o Psalm. */
    private static function analyzer(): Analyzer
    {
        return new Analyzer(
            tools: [new ToolStep(new PhpStanRunner(), new PhpStanIssueMapper())],
            rules: [new ConfigFileSecretsRule()],
        );
    }

    /** @return list<array<string, mixed>> */
    private static function rows(AnalysisResult $result): array
    {
        return array_map(static fn (Finding $f) => [
            'categoria' => $f->category->value,
            'cwe' => $f->cwe,
            'arquivo' => $f->sink->file,
            'linha' => $f->sink->line,
            'severidade' => $f->severity->value,
            'confianca' => $f->confidence->value,
            'detector' => $f->detector->value,
        ], $result->findings());
    }

    /** @return iterable<string, array{string}> */
    public static function cases(): iterable
    {
        foreach (glob(self::FIXTURES . '/*/expected.json') ?: [] as $expected) {
            yield basename(dirname($expected)) => [basename(dirname($expected))];
        }
    }

    #[DataProvider('cases')]
    public function testFindingsMatchTheExpectedResult(string $case): void
    {
        $expected = json_decode((string) file_get_contents(self::FIXTURES . "/$case/expected.json"), true, 512, JSON_THROW_ON_ERROR);
        $result = self::analyzer()->analyze(self::FIXTURES . "/$case", $case);

        self::assertSame($expected, self::rows($result), implode("\n", $result->debugLog->messages()));
    }

    public function testAllCasesAreCovered(): void
    {
        self::assertSame(['config-files', 'credentials', 'crypto', 'edge'], array_keys(iterator_to_array(self::cases())));
    }

    public function testDescriptionsAndRecommendationsAreAlwaysFilledAndNoFindingHasAnOrigin(): void
    {
        $result = self::analyzer()->analyze(self::FIXTURES . '/credentials', 'credentials');

        foreach ($result->toArray()['achados'] as $achado) {
            self::assertContains($achado['categoria'], [Category::HARDCODED_CREDENTIAL->value, Category::INSECURE_CRYPTO->value]);
            self::assertArrayNotHasKey('origem', $achado);
            self::assertNotSame('', $achado['descricao']);
            self::assertNotSame('', $achado['recomendacao']);
            self::assertMatchesRegularExpression('/^[A-Z]/', $achado['descricao']);
        }
    }

    public function testTwoRunsProduceIdenticalResultsAndRawOutput(): void
    {
        $first = self::analyzer()->analyze(self::FIXTURES . '/edge', 'edge');
        $second = self::analyzer()->analyze(self::FIXTURES . '/edge', 'edge');

        self::assertSame($first->toJson(), $second->toJson());
        self::assertSame($first->toolOutput('phpstan'), $second->toolOutput('phpstan'), 'a saída bruta guardada no banco também é determinística');
        self::assertSame($first->debugLog->messages(), $second->debugLog->messages());
    }

    public function testRawOutputOnlyHoldsTccErrorsAndNeverTheSecretValues(): void
    {
        $result = self::analyzer()->analyze(self::FIXTURES . '/credentials', 'credentials');
        $raw = json_encode($result->toolOutput('phpstan'), JSON_THROW_ON_ERROR);

        foreach ($result->toolOutput('phpstan') ?? [] as $issue) {
            self::assertStringStartsWith('tcc.', (string) $issue['identifier']);
        }

        foreach ([
            'S3nh@Forte2026', 'pdosecret', 'mysqlisecret', 'pgsecret', 'hardcoded-key-123', 'viaVar', 'constSecret', 'my-app-key-456',
            'realconnectsecret', 'procrealsecret', 'pconnsecret', 'namedrealconnect', 'subclasse-de-mysqli', 'senha com espaços',
            'minha frase secreta', 'chave com espaços',
        ] as $secret) {
            self::assertStringNotContainsString($secret, $raw);
        }
    }

    public function testEveryKnownFormatInPhpCodeIsReportedWhateverTheVariableName(): void
    {
        $aws = 'AKIA' . 'IOSFODNN7EXAMPLE';
        $pem = '-----BEGIN ' . 'RSA PRIVATE KEY-----';
        $github = 'gh' . 'p_' . 'a1B2c3D4e5F6g7H8i9J0k1L2m3N4o5P6q7R8';
        $pat = 'github' . '_pat_' . '11ABCDEFG0abcdefghijkl_mnopqrstuvwxyz';
        $stripe = 'sk' . '_live_' . 'abcdefghij0123456789ABCD';
        $slack = 'xo' . 'xb-' . '1234567890-abcdefghij';
        $google = 'AI' . 'za' . 'SyA1234567890abcdefghijklmnopqrstuv';
        $masked = 'gh' . 'p_' . str_repeat('x', 36);

        $dir = $this->temporaryProject(['formatos.php' => <<<PHP
            <?php
            \$a = '$aws';
            \$b = <<<EOT
            $pem
            MIIEowIBAAKCAQEA
            EOT;
            \$c = ['token' => '$github'];
            \$d = '$pat';
            fazer('$stripe');
            \$e = "$slack";
            define('X', '$google');
            \$f = '$masked';
            \$g = 'ghp_';
            PHP]);

        $result = self::analyzer()->analyze($dir, 'formatos');

        self::assertSame(
            [[2, 798, 'ALTA'], [3, 798, 'ALTA'], [7, 798, 'ALTA'], [8, 798, 'ALTA'], [9, 798, 'ALTA'], [10, 798, 'ALTA'], [11, 798, 'ALTA']],
            array_map(static fn (Finding $f) => [$f->sink->line, $f->cwe, $f->confidence->value], $result->findings()),
        );
        self::assertStringContainsString('chave de acesso da AWS', $result->findings()[0]->description);
        self::assertStringContainsString('chave privada PEM', $result->findings()[1]->description);
        self::assertStringContainsString('token do GitHub', $result->findings()[2]->description);
    }
}
