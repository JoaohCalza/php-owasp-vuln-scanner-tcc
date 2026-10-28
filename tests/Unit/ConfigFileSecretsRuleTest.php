<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\Detector;
use Tcc\Enum\Severity;
use Tcc\Finding;
use Tcc\Recommendation;
use Tcc\Rule\ConfigFileSecretsRule;
use Tcc\Tests\Support\TemporaryProject;

/**
 * Scanner de arquivos de configuração (categoria 7, CWE-260, regra própria SEM PHPStan): .env, .ini, .yml, .json e
 * config.php que retorna array. Linha = a do valor; confiança média pelo nome da chave e alta por formato conhecido.
 */
final class ConfigFileSecretsRuleTest extends TestCase
{
    use TemporaryProject;

    private const FIXTURE = __DIR__ . '/../Fixtures/structural/config-files';

    /**
     * @param list<Finding> $findings
     * @return list<array{string, int, string}>
     */
    private static function summary(array $findings): array
    {
        return array_map(static fn (Finding $f) => [$f->sink->file, $f->sink->line, $f->confidence->value], $findings);
    }

    public function testFixtureProjectWithEveryFormat(): void
    {
        $findings = (new ConfigFileSecretsRule())->apply(self::FIXTURE);

        self::assertSame([
            ['.env', 2, 'MEDIA'],          // DB_PASSWORD=hunter2
            ['.env', 3, 'MEDIA'],          // export API_KEY="abc123def"
            ['.env', 4, 'MEDIA'],          // SECRET_KEY='quoted-secret'
            ['.env', 10, 'MEDIA'],         // PASS_WITH_HASH=abc#123 (o # colado no valor não é comentário)
            ['.env', 11, 'ALTA'],          // AWS_ID=AKIA... (formato conhecido, em chave de nome comum)
            ['.env.example', 2, 'MEDIA'],  // APP_SECRET=secret ("secret" não é marcador)
            ['config.php', 3, 'MEDIA'],    // return ['db' => ['password' => ...]]
            ['config.php', 4, 'MEDIA'],    // 'api_key'
            ['config/app.ini', 3, 'MEDIA'],
            ['config/app.ini', 4, 'MEDIA'],
            ['config/app.ini', 9, 'MEDIA'],
            ['config/db.php', 3, 'MEDIA'], // pasta config
            ['docker-compose.yml', 5, 'MEDIA'],
            ['docker-compose.yml', 6, 'MEDIA'],
            ['docker-compose.yml', 14, 'MEDIA'], // - DB_PASSWORD=... (lista de ambiente)
            ['settings.json', 3, 'MEDIA'],
            ['settings.json', 9, 'MEDIA'],
            ['settings.json', 12, 'MEDIA'],
        ], self::summary($findings));

        foreach ($findings as $finding) {
            self::assertSame(Category::HARDCODED_CREDENTIAL, $finding->category);
            self::assertSame(260, $finding->cwe);
            self::assertSame('A02', $finding->owasp());
            self::assertSame(Severity::HIGH, $finding->severity);
            self::assertSame(Detector::OWN_RULE, $finding->detector);
            self::assertNull($finding->source);
            self::assertSame(Recommendation::forCategory(Category::HARDCODED_CREDENTIAL), $finding->recommendation);
            self::assertStringStartsWith('Segredo versionado em arquivo de configuração:', $finding->description);
        }

        self::assertSame("Segredo versionado em arquivo de configuração: a chave 'DB_PASSWORD' tem valor preenchido.", $findings[0]->description);
        self::assertSame('Segredo versionado em arquivo de configuração: valor no formato de chave de acesso da AWS (AKIA/ASIA).', $findings[4]->description);
    }

    public function testCodeFilesAreLeftToThePhpStanRules(): void
    {
        $files = array_unique(array_map(static fn (Finding $f) => $f->sink->file, (new ConfigFileSecretsRule())->apply(self::FIXTURE)));

        foreach (['app/settings.php', 'src/NoReturn.php', 'config/legacy.php', 'package.json'] as $codeOrManifest) {
            self::assertNotContains($codeOrManifest, $files, $codeOrManifest);
        }
    }

    public function testKnownFormatsInEveryFormatAreHighConfidence(): void
    {
        $aws = 'AKIA' . 'IOSFODNN7EXAMPLE';
        $github = 'gh' . 'p_' . 'a1B2c3D4e5F6g7H8i9J0k1L2m3N4o5P6q7R8';
        $stripe = 'sk' . '_live_' . 'abcdefghij0123456789ABCD';
        $slack = 'xo' . 'xb-' . '1234567890-abcdefghij';
        $pem = '-----BEGIN ' . 'RSA PRIVATE KEY-----';
        $masked = 'gh' . 'p_' . str_repeat('x', 36);

        $dir = $this->temporaryProject([
            '.env' => "A=1\nB=$aws\n",
            'app.ini' => "[x]\nfoo = $github\n",
            'docker-compose.yml' => "key: |\n  $pem\n  corpo\nother: $masked\n",
            'dados.json' => "{\n  \"k\": \"$stripe\"\n}\n",
            'config.php' => "<?php\nreturn ['nome' => 'x', 'a' => ['b' => '$slack']];\n",
            'chave.yaml' => "- $aws\n",
        ]);
        $findings = (new ConfigFileSecretsRule())->apply($dir);

        self::assertSame([
            ['.env', 2, 'ALTA'],
            ['app.ini', 2, 'ALTA'],
            ['chave.yaml', 1, 'ALTA'],
            ['config.php', 2, 'ALTA'],
            ['dados.json', 2, 'ALTA'],
            ['docker-compose.yml', 2, 'ALTA'], // a linha do cabeçalho PEM, dentro do bloco
        ], self::summary($findings));
        self::assertStringContainsString('chave privada PEM', $findings[5]->description);
    }

    /**
     * Decisão de 27/10/2026: na heurística por nome, valor com espaço em branco no meio é frase, não segredo. Formato
     * conhecido continua sendo reportado, com espaço e em qualquer chave.
     */
    public function testSentencesAreNotSecretsByNameButKnownFormatsStillAre(): void
    {
        $github = 'gh' . 'p_' . 'a1B2c3D4e5F6g7H8i9J0k1L2m3N4o5P6q7R8';

        $dir = $this->temporaryProject([
            '.env' => "MAIL_PASSWORD=Informe a senha do e-mail\nDB_PASSWORD=hunter2\nAPI_TOKEN=\"Bearer $github\"\nSECRET=\"duas palavras\"\n",
            'app.ini' => "[x]\nsenha = digite sua senha aqui\ntoken = abc123\n",
            'app.yml' => "password: Informe a senha\napi_key: segredo-sem-espaco\ntoken: 'com espaco'\n",
            'dados.json' => "{\n  \"password\": \"Senha obrigatória\",\n  \"secret\": \"s3gr3d0\"\n}\n",
            'config.php' => "<?php\nreturn ['password' => 'Informe a senha', 'api_key' => 'k3y-sem-espaco'];\n",
        ]);

        self::assertSame([
            ['.env', 2, 'MEDIA'],
            ['.env', 3, 'ALTA'],
            ['app.ini', 3, 'MEDIA'],
            ['app.yml', 2, 'MEDIA'],
            ['config.php', 2, 'MEDIA'],
            ['dados.json', 3, 'MEDIA'],
        ], self::summary((new ConfigFileSecretsRule())->apply($dir)));
    }

    public function testNameAndFormatOnTheSameLineGiveASingleHighConfidenceFinding(): void
    {
        $dir = $this->temporaryProject(['.env' => 'API_KEY=' . 'AKIA' . "IOSFODNN7EXAMPLE\n"]);
        $findings = (new ConfigFileSecretsRule())->apply($dir);

        self::assertSame([['.env', 1, 'ALTA']], self::summary($findings));
    }

    /**
     * Só os formatos do escopo são lidos. .xml, .neon e .conf nem fazem parte do conjunto de arquivos do projeto
     * (Tcc\ProjectFiles, decisão de 27/10/2026), e os manifestos de ferramentas, as pastas ignoradas e o código
     * comum também ficam de fora.
     */
    public function testOnlyTheDocumentedFilesAreRead(): void
    {
        $dir = $this->temporaryProject([
            'settings.xml' => "<config><password>abc</password></config>\n",
            'app.neon' => "password: abc\n",
            'app.conf' => "password = abc\n",
            'notas.txt' => "password=abc\n",
            'composer.json' => '{"config": {"github-oauth": {"auth": "abc"}}}',
            'package.json' => '{"auth": "abc"}',
            'package-lock.json' => '{"token": "abc"}',
            'vendor/dados.env' => "PASSWORD=abc\n",
            'node_modules/x/.env' => "PASSWORD=abc\n",
            '.git/config.ini' => "password = abc\n",
            'src/Servico.php' => "<?php\n\$x = ['password' => 'abc'];\n",
            'ok/.env.production' => "DB_PASSWORD=abc\n",
        ]);

        self::assertSame([['ok/.env.production', 1, 'MEDIA']], self::summary((new ConfigFileSecretsRule())->apply($dir)));
    }

    public function testConfigPhpWithoutAReturnedArrayIsNotReadAndBrokenFilesDoNotBreak(): void
    {
        $dir = $this->temporaryProject([
            'config.php' => "<?php\n\$password = 'x1y2z3';\n",
            'config.inc' => "<?php\nreturn ['senha' => 'inc-senha'];\n",
            'quebrado/config.php' => "<?php\nreturn ['senha' => 'abc'\n",
            'dados.json' => '{"password": "json-quebrado',
            'vazio.ini' => '',
            'invalido.yml' => "::: [ {\n  - - :\n",
        ]);

        self::assertSame([['config.inc', 2, 'MEDIA']], self::summary((new ConfigFileSecretsRule())->apply($dir)));
    }

    public function testResultIsTheSameOnEveryRun(): void
    {
        $rule = new ConfigFileSecretsRule();

        self::assertEquals($rule->apply(self::FIXTURE), $rule->apply(self::FIXTURE));
    }

    public function testMissingDirectoryIsAnError(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ConfigFileSecretsRule())->apply(self::FIXTURE . '/nao-existe');
    }

    public function testConfidenceEnumIsUsedForTheScore(): void
    {
        $dir = $this->temporaryProject(['.env' => "DB_PASSWORD=hunter2\n"]);

        self::assertSame(Confidence::MEDIUM, (new ConfigFileSecretsRule())->apply($dir)[0]->confidence);
    }
}
