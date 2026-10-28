<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tcc\DebugLog;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\CryptoSubgroup;
use Tcc\Enum\Detector;
use Tcc\Enum\Severity;
use Tcc\Finding;
use Tcc\PhpStan\Evidence;
use Tcc\Recommendation;
use Tcc\Tool\PhpStanIssueMapper;

/**
 * Mapeador do PHPStan (algoritmo próprio) alimentado com a saída gravada em tests/Fixtures/phpstan-output (rápido, sem
 * rodar o PHPStan) e com erros montados no teste. Cada arquivo gravado é a saída do PhpStanRunner sobre um fixture, com
 * a raiz do projeto trocada por {{RAIZ}}; os testes de integração cobrem os mesmos casos com o PHPStan de verdade.
 */
final class PhpStanIssueMapperTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../Fixtures';
    private const ROOT = '/projeto';

    /** @return array{list<Finding>, DebugLog} */
    private function mapRecorded(string $recording, string $fixture): array
    {
        $root = (string) realpath(self::FIXTURES . "/$fixture");
        $issues = json_decode(str_replace('{{RAIZ}}', $root, (string) file_get_contents(self::FIXTURES . "/phpstan-output/$recording.json")), true, 512, JSON_THROW_ON_ERROR);
        $log = new DebugLog();

        return [(new PhpStanIssueMapper())->map($issues, $root, $log), $log];
    }

    /**
     * @param list<Evidence> $evidences
     * @return list<array<string, mixed>> erros do PHPStan, como o PhpStanRunner os devolve
     */
    private static function issues(array $evidences, string $file = 'a.php', int $line = 5): array
    {
        return array_map(static fn (Evidence $e) => [
            'file' => self::ROOT . "/$file",
            'line' => $line,
            'message' => $e->toMessage(),
            'identifier' => $e->identifier(),
            'ignorable' => false,
        ], $evidences);
    }

    /** @param array<string, string|int|bool|null> $details */
    private static function credential(string $kind, int $cwe, Confidence $confidence, array $details = []): Evidence
    {
        return new Evidence($kind, Category::HARDCODED_CREDENTIAL, $cwe, Severity::HIGH, $confidence, null, $details);
    }

    /** @param array<string, string|int|bool|null> $details */
    private static function crypto(string $kind, CryptoSubgroup $subgroup, int $cwe, Severity $severity, Confidence $confidence, array $details = []): Evidence
    {
        return new Evidence($kind, Category::INSECURE_CRYPTO, $cwe, $severity, $confidence, $subgroup, $details);
    }

    /** @param list<Evidence> $evidences */
    private static function mapOne(array $evidences): Finding
    {
        $findings = (new PhpStanIssueMapper())->map(self::issues($evidences), self::ROOT, new DebugLog());

        self::assertCount(1, $findings);

        return $findings[0];
    }

    public function testSmokeHasTheThreeStructuralFindings(): void
    {
        [$findings] = $this->mapRecorded('smoke', 'smoke');

        self::assertSame([
            [Category::HARDCODED_CREDENTIAL, 259, 'index.php', 9, Severity::HIGH, Confidence::HIGH],
            [Category::INSECURE_CRYPTO, 916, 'index.php', 32, Severity::HIGH, Confidence::MEDIUM],
            [Category::INSECURE_CRYPTO, 327, 'index.php', 35, Severity::MEDIUM, Confidence::HIGH],
        ], array_map(static fn (Finding $f) => [$f->category, $f->cwe, $f->sink->file, $f->sink->line, $f->severity, $f->confidence], $findings));

        foreach ($findings as $finding) {
            self::assertSame(Detector::PHPSTAN, $finding->detector);
            self::assertNull($finding->source, 'as categorias 7 e 8 não têm origem');
            self::assertArrayNotHasKey('origem', $finding->toArray());
        }

        self::assertSame('A07', $findings[0]->owasp());
        self::assertSame('A04', $findings[1]->owasp());
        self::assertSame('Senha de banco gravada no código: o literal é usado como senha de mysqli_connect (linha 10), por meio de $dbPassword.', $findings[0]->description);
        self::assertSame('md5() aplicado a uma senha (senha): hash rápido, sem custo computacional para guardar senhas.', $findings[1]->description);
        self::assertSame('openssl_encrypt com cifra fraca (des-ecb: DES, modo ECB).', $findings[2]->description);
        self::assertSame(Recommendation::forCategory(Category::HARDCODED_CREDENTIAL), $findings[0]->recommendation);
        self::assertSame(Recommendation::forCryptoSubgroup(CryptoSubgroup::WEAK_PASSWORD_HASH), $findings[1]->recommendation);
        self::assertSame(Recommendation::forCryptoSubgroup(CryptoSubgroup::WEAK_ALGORITHM), $findings[2]->recommendation);
    }

    public function testCredentialEvidencesOnTheSameLineBecomeOneFindingWithTheHighestConfidence(): void
    {
        [$findings, $log] = $this->mapRecorded('smoke', 'smoke');

        self::assertCount(1, array_filter($findings, static fn (Finding $f) => $f->sink->line === 9));
        self::assertSame(
            ['PHPStan: 2 evidências em index.php:9 combinadas em um achado (credential.connectionPassword CWE-259, credential.namedLiteral CWE-259); vale a de credential.connectionPassword.'],
            $log->messages(),
        );
    }

    public function testTraitCodeIsAnalyzedOncePerUsingClassButReportedOnce(): void
    {
        [$findings, $log] = $this->mapRecorded('edge', 'structural/edge');
        $trait = array_values(array_filter($findings, static fn (Finding $f) => str_ends_with($f->sink->file, 'trait.php')));

        self::assertCount(1, $trait);
        self::assertSame('dir %env% x é/trait.php', $trait[0]->sink->file);
        self::assertSame(8, $trait[0]->sink->line);
        self::assertContains(
            'PHPStan: 2 evidências em dir %env% x é/trait.php:8 combinadas em um achado (crypto.weakCipher CWE-327, crypto.weakCipher CWE-327); vale a de crypto.weakCipher.',
            $log->messages(),
        );
    }

    public function testRunnerNotesGoToTheLogAndNeverBecomeFindings(): void
    {
        [$findings, $log] = $this->mapRecorded('edge', 'structural/edge');

        self::assertNotContains('broken.php', array_map(static fn (Finding $f) => $f->sink->file, $findings));
        self::assertSame([], $log->warnings(), 'o erro de sintaxe já é avisado pelo Analyzer');
        self::assertContains(
            'PHPStan: arquivo broken.php não foi analisado (erro de sintaxe: Syntax error, unexpected EOF, expecting T_VARIABLE on line 5).',
            $log->messages(),
        );

        $issues = [['file' => self::ROOT . '/x.php', 'line' => null, 'message' => 'erro grave do PHPStan: algo', 'identifier' => 'tcc.runner.excludedFile', 'ignorable' => false]];
        $log = new DebugLog();

        self::assertSame([], (new PhpStanIssueMapper())->map($issues, self::ROOT, $log));
        self::assertSame(['PHPStan: arquivo x.php não foi analisado (erro grave do PHPStan: algo)'], $log->warnings());
    }

    public function testErrorsThatAreNotFromTheTccRulesAreDiscardedAndCounted(): void
    {
        $issues = [
            ['file' => self::ROOT . '/a.php', 'line' => 3, 'message' => 'Unsafe usage of new static().', 'identifier' => 'new.static', 'ignorable' => true],
            ['file' => self::ROOT . '/b.php', 'line' => 4, 'message' => 'Outro.', 'identifier' => 'new.static', 'ignorable' => true],
            ['file' => self::ROOT . '/b.php', 'line' => 9, 'message' => 'Sem identificador.', 'identifier' => null, 'ignorable' => true],
        ];
        $log = new DebugLog();

        self::assertSame([], (new PhpStanIssueMapper())->map($issues, self::ROOT, $log));
        self::assertSame([
            'PHPStan: 1 erro(s) (sem identificador) descartado(s): não vêm das regras do TCC.',
            'PHPStan: 2 erro(s) new.static descartado(s): não vêm das regras do TCC.',
        ], $log->messages());
    }

    public function testInvalidMessagesAndSinksOutsideTheProjectAreDiscardedWithAReason(): void
    {
        $valid = self::credential(Evidence::NAMED_LITERAL, 798, Confidence::MEDIUM, ['target' => 'variable', 'name' => 'token']);
        $issues = [
            ['file' => self::ROOT . '/a.php', 'line' => 2, 'message' => 'não é JSON', 'identifier' => 'tcc.credential.namedLiteral'],
            ['file' => '/outro/lugar/b.php', 'line' => 3, 'message' => $valid->toMessage(), 'identifier' => $valid->identifier()],
            ['file' => self::ROOT . '/c.php', 'line' => null, 'message' => $valid->toMessage(), 'identifier' => $valid->identifier()],
            ['file' => self::ROOT . '/d.php', 'line' => 6, 'message' => $valid->toMessage(), 'identifier' => $valid->identifier()],
        ];
        $log = new DebugLog();
        $findings = (new PhpStanIssueMapper())->map($issues, self::ROOT, $log);

        self::assertSame([['d.php', 6]], array_map(static fn (Finding $f) => [$f->sink->file, $f->sink->line], $findings));
        self::assertSame([
            'PHPStan: erro tcc.credential.namedLiteral em a.php:2 descartado: a mensagem não é uma evidência válida.',
            'PHPStan: erro tcc.credential.namedLiteral em /outro/lugar/b.php:3 descartado: sink fora da pasta do projeto.',
            'PHPStan: erro tcc.credential.namedLiteral em c.php:0 descartado: sink fora da pasta do projeto.',
        ], $log->messages());
    }

    public function testNamedLiteralDescriptionsByTargetAndKind(): void
    {
        $expected = [
            ['variable', 'dbPassword', 259, 'Senha gravada no código: literal atribuído à variável $dbPassword, cujo nome indica uma senha.'],
            ['property', 'token', 798, 'Segredo gravado no código: literal atribuído à propriedade token, cujo nome indica um segredo.'],
            ['staticProperty', 'apiKey', 798, 'Segredo gravado no código: literal atribuído à propriedade estática apiKey, cujo nome indica um segredo.'],
            ['arrayKey', 'pwd', 259, "Senha gravada no código: literal atribuído à chave de array 'pwd', cujo nome indica uma senha."],
            ['constant', 'DB_PASS', 259, 'Senha gravada no código: literal atribuído à constante DB_PASS, cujo nome indica uma senha.'],
            ['define', 'API_TOKEN', 798, 'Segredo gravado no código: literal atribuído à constante API_TOKEN (define), cujo nome indica um segredo.'],
            ['parameter', 'senha', 259, 'Senha gravada no código: literal atribuído ao valor padrão do parâmetro $senha, cujo nome indica uma senha.'],
            ['staticVariable', 'secret', 798, 'Segredo gravado no código: literal atribuído à variável estática $secret, cujo nome indica um segredo.'],
        ];

        foreach ($expected as [$target, $name, $cwe, $description]) {
            $finding = self::mapOne([self::credential(Evidence::NAMED_LITERAL, $cwe, Confidence::MEDIUM, ['target' => $target, 'name' => $name])]);

            self::assertSame($description, $finding->description);
            self::assertSame($cwe, $finding->cwe);
            self::assertSame(Confidence::MEDIUM, $finding->confidence);
        }
    }

    public function testMostSpecificCredentialEvidenceWins(): void
    {
        $named = self::credential(Evidence::NAMED_LITERAL, 798, Confidence::MEDIUM, ['target' => 'variable', 'name' => 'secret']);
        $format = self::credential(Evidence::KNOWN_FORMAT, 798, Confidence::HIGH, ['format' => 'aws-access-key']);
        $key = self::credential(Evidence::CIPHER_KEY, 321, Confidence::HIGH, ['call' => 'openssl_encrypt', 'callLine' => 9, 'origin' => 'literal']);
        $connection = self::credential(Evidence::CONNECTION_PASSWORD, 259, Confidence::HIGH, ['call' => 'new PDO', 'callLine' => 7, 'origin' => 'literal']);

        $finding = self::mapOne([$named, $format]);
        self::assertSame([798, Confidence::HIGH], [$finding->cwe, $finding->confidence]);
        self::assertSame('Segredo gravado no código: literal no formato de chave de acesso da AWS (AKIA/ASIA).', $finding->description);

        $finding = self::mapOne([$named, $key]);
        self::assertSame([321, 'A04', Confidence::HIGH], [$finding->cwe, $finding->owasp(), $finding->confidence]);
        self::assertSame('Chave de cifra gravada no código: o literal é a chave de openssl_encrypt.', $finding->description);

        $finding = self::mapOne([$key, $connection, $named, $format]);
        self::assertSame([259, 'A07'], [$finding->cwe, $finding->owasp()]);
        self::assertSame('Senha de banco gravada no código: o literal é a senha de new PDO.', $finding->description);

        // a ordem em que o PHPStan devolve os erros não muda o achado
        self::assertEquals($finding, self::mapOne([$named, $format, $connection, $key]));
    }

    public function testWeakCipherAndFixedIvOnTheSameCallAreOneFindingWithCwe327(): void
    {
        $cipher = self::crypto(Evidence::WEAK_CIPHER, CryptoSubgroup::WEAK_ALGORITHM, 327, Severity::MEDIUM, Confidence::HIGH, ['function' => 'openssl_encrypt', 'cipher' => 'des-cbc', 'reason' => 'des']);
        $iv = self::crypto(Evidence::FIXED_IV, CryptoSubgroup::FIXED_IV_OR_KEY, 329, Severity::MEDIUM, Confidence::HIGH, ['function' => 'openssl_encrypt', 'iv' => 'literal']);

        foreach ([[$cipher, $iv], [$iv, $cipher]] as $evidences) {
            $finding = self::mapOne($evidences);

            self::assertSame([327, Severity::MEDIUM], [$finding->cwe, $finding->severity]);
            self::assertSame(Recommendation::forCryptoSubgroup(CryptoSubgroup::WEAK_ALGORITHM), $finding->recommendation);
        }
    }

    public function testHigherSeverityWinsOnTheSameLineInTheCrypto(): void
    {
        $hash = self::crypto(Evidence::WEAK_PASSWORD_HASH, CryptoSubgroup::WEAK_PASSWORD_HASH, 916, Severity::HIGH, Confidence::MEDIUM, ['function' => 'md5', 'algorithm' => 'md5', 'context' => 'argument', 'name' => 'senha']);
        $cipher = self::crypto(Evidence::WEAK_CIPHER, CryptoSubgroup::WEAK_ALGORITHM, 327, Severity::MEDIUM, Confidence::HIGH, ['function' => 'openssl_encrypt', 'cipher' => 'des-ecb', 'reason' => 'des,ecb']);

        $finding = self::mapOne([$cipher, $hash]);

        self::assertSame([916, Severity::HIGH, Confidence::MEDIUM], [$finding->cwe, $finding->severity, $finding->confidence]);
        self::assertSame(Recommendation::forCryptoSubgroup(CryptoSubgroup::WEAK_PASSWORD_HASH), $finding->recommendation);
    }

    public function testCryptoDescriptions(): void
    {
        $descriptions = [
            [self::crypto(Evidence::WEAK_PASSWORD_HASH, CryptoSubgroup::WEAK_PASSWORD_HASH, 916, Severity::HIGH, Confidence::MEDIUM, ['function' => 'hash', 'algorithm' => 'sha256', 'context' => 'assignment', 'name' => 'senha']),
                "hash('sha256') gravado como senha em senha: hash rápido, sem custo computacional para guardar senhas."],
            [self::crypto(Evidence::WEAK_PASSWORD_HASH, CryptoSubgroup::WEAK_PASSWORD_HASH, 916, Severity::HIGH, Confidence::MEDIUM, ['function' => 'sha1', 'algorithm' => 'sha1', 'context' => 'arrayItem', 'name' => 'password']),
                "sha1() gravado na chave 'password': hash rápido, sem custo computacional para guardar senhas."],
            [self::crypto(Evidence::WEAK_PASSWORD_HASH, CryptoSubgroup::WEAK_PASSWORD_HASH, 916, Severity::HIGH, Confidence::MEDIUM, ['function' => 'md5', 'algorithm' => 'md5', 'context' => 'comparison', 'name' => 'senha']),
                'md5() comparado com senha: hash rápido, sem custo computacional para guardar senhas.'],
            [self::crypto(Evidence::WEAK_PASSWORD_HASH, CryptoSubgroup::WEAK_PASSWORD_HASH, 916, Severity::HIGH, Confidence::MEDIUM, ['function' => 'md5', 'algorithm' => 'md5', 'context' => 'call', 'name' => 'setPassword']),
                'md5() passado a setPassword(): hash rápido, sem custo computacional para guardar senhas.'],
            [self::crypto(Evidence::WEAK_PASSWORD_HASH, CryptoSubgroup::WEAK_PASSWORD_HASH, 759, Severity::HIGH, Confidence::MEDIUM, ['function' => 'crypt', 'algorithm' => 'crypt', 'context' => 'argument', 'name' => 'password']),
                'crypt() aplicado a uma senha (password): sem salt adequado.'],
            [self::crypto(Evidence::WEAK_CIPHER, CryptoSubgroup::WEAK_ALGORITHM, 327, Severity::MEDIUM, Confidence::HIGH, ['function' => 'openssl_decrypt', 'cipher' => 'bf-cbc', 'reason' => 'blowfish']),
                'openssl_decrypt com cifra fraca (bf-cbc: Blowfish).'],
            [self::crypto(Evidence::WEAK_CIPHER, CryptoSubgroup::WEAK_ALGORITHM, 327, Severity::MEDIUM, Confidence::HIGH, ['function' => 'mcrypt_encrypt', 'cipher' => null, 'reason' => 'mcrypt']),
                'mcrypt_encrypt(): a extensão mcrypt está abandonada (removida do PHP 7.2) e usa algoritmos e modos fracos.'],
            [self::crypto(Evidence::WEAK_CIPHER, CryptoSubgroup::WEAK_ALGORITHM, 327, Severity::MEDIUM, Confidence::HIGH, ['function' => 'openssl_public_encrypt', 'cipher' => null, 'reason' => 'rsa-pkcs1']),
                'openssl_public_encrypt() com padding PKCS#1 v1.5 (o padrão): use OPENSSL_PKCS1_OAEP_PADDING.'],
            [self::crypto(Evidence::FIXED_IV, CryptoSubgroup::FIXED_IV_OR_KEY, 329, Severity::MEDIUM, Confidence::HIGH, ['function' => 'openssl_encrypt', 'iv' => 'literal']),
                'openssl_encrypt com IV fixo (literal ou constante): o IV de cada cifragem precisa ser aleatório e novo.'],
            [self::crypto(Evidence::FIXED_IV, CryptoSubgroup::FIXED_IV_OR_KEY, 329, Severity::MEDIUM, Confidence::HIGH, ['function' => 'openssl_encrypt', 'iv' => 'empty']),
                'openssl_encrypt com IV vazio: o IV de cada cifragem precisa ser aleatório e novo.'],
            [self::crypto(Evidence::FIXED_IV, CryptoSubgroup::FIXED_IV_OR_KEY, 329, Severity::MEDIUM, Confidence::HIGH, ['function' => 'openssl_encrypt', 'iv' => 'missing']),
                'openssl_encrypt com IV não informado (IV vazio): o IV de cada cifragem precisa ser aleatório e novo.'],
            [self::credential(Evidence::CONNECTION_PASSWORD, 259, Confidence::HIGH, ['call' => 'pg_connect', 'callLine' => 12, 'origin' => 'resolved', 'via' => '$connStr']),
                'Senha de banco gravada no código: o literal é usado como senha de pg_connect (linha 12), por meio de $connStr.'],
            [self::credential(Evidence::CONNECTION_PASSWORD, 259, Confidence::HIGH, ['call' => 'mysqli::real_connect', 'callLine' => 5, 'origin' => 'literal']),
                'Senha de banco gravada no código: o literal é a senha de mysqli::real_connect.'],
            [self::credential(Evidence::CONNECTION_PASSWORD, 259, Confidence::HIGH, ['call' => 'pg_pconnect', 'callLine' => 7, 'origin' => 'resolved', 'via' => '$dsn']),
                'Senha de banco gravada no código: o literal é usado como senha de pg_pconnect (linha 7), por meio de $dsn.'],
            [self::credential(Evidence::CIPHER_KEY, 321, Confidence::HIGH, ['call' => 'openssl_encrypt', 'callLine' => 55, 'origin' => 'resolved', 'via' => 'APP_KEY']),
                'Chave de cifra gravada no código: o literal é usado como chave de openssl_encrypt (linha 55), por meio de APP_KEY.'],
        ];

        foreach ($descriptions as [$evidence, $description]) {
            self::assertSame($description, self::mapOne([$evidence])->description);
        }
    }

    public function testFileNamesWithSeparatorCharactersKeepTheirNameAndTheLinesAreOrderedAsNumbers(): void
    {
        $evidence = self::credential(Evidence::NAMED_LITERAL, 798, Confidence::MEDIUM, ['target' => 'variable', 'name' => 'token']);
        $issues = [
            ...self::issues([$evidence], 'sub|dir/a|b.php', 10),
            ...self::issues([$evidence], 'sub|dir/a|b.php', 9),
            ...self::issues([$evidence], "com\nquebra.php", 2),
        ];
        $findings = (new PhpStanIssueMapper())->map($issues, self::ROOT, new DebugLog());

        self::assertSame(
            [["com\nquebra.php", 2], ['sub|dir/a|b.php', 9], ['sub|dir/a|b.php', 10]],
            array_map(static fn (Finding $f) => [$f->sink->file, $f->sink->line], $findings),
        );
    }

    public function testMappingIsDeterministicAndIndependentOfTheErrorOrder(): void
    {
        $recorded = json_decode(str_replace('{{RAIZ}}', (string) realpath(self::FIXTURES . '/structural/edge'), (string) file_get_contents(self::FIXTURES . '/phpstan-output/edge.json')), true);
        $root = (string) realpath(self::FIXTURES . '/structural/edge');
        $mapper = new PhpStanIssueMapper();

        $first = $mapper->map($recorded, $root, new DebugLog());
        $reversed = $mapper->map(array_reverse($recorded), $root, new DebugLog());

        self::assertEquals($first, $mapper->map($recorded, $root, new DebugLog()));
        self::assertEquals($first, $reversed);
    }
}
