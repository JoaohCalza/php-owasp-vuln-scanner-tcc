<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\CryptoSubgroup;
use Tcc\Enum\Severity;
use Tcc\PhpStan\Check\CipherStrength;
use Tcc\PhpStan\Check\ConnectionPasswordCheck;
use Tcc\PhpStan\Evidence;

/**
 * Contrato entre as regras que rodam dentro do PHPStan e o PhpStanIssueMapper (a evidência viaja como identificador +
 * mensagem JSON + linha) e os pequenos classificadores que as regras usam.
 */
final class EvidenceTest extends TestCase
{
    private static function named(): Evidence
    {
        return new Evidence(
            Evidence::NAMED_LITERAL,
            Category::HARDCODED_CREDENTIAL,
            259,
            Severity::HIGH,
            Confidence::MEDIUM,
            null,
            ['target' => 'variable', 'name' => 'dbPassword'],
        );
    }

    private static function weakCipher(): Evidence
    {
        return new Evidence(
            Evidence::WEAK_CIPHER,
            Category::INSECURE_CRYPTO,
            327,
            Severity::MEDIUM,
            Confidence::HIGH,
            CryptoSubgroup::WEAK_ALGORITHM,
            ['function' => 'openssl_encrypt', 'cipher' => 'des-ecb', 'reason' => 'des,ecb', 'line' => 3, 'flag' => true, 'none' => null],
        );
    }

    public function testMessageRoundTripKeepsEverything(): void
    {
        foreach ([self::named(), self::weakCipher()] as $evidence) {
            $read = Evidence::fromMessage($evidence->toMessage(), $evidence->identifier());

            self::assertEquals($evidence, $read);
        }
    }

    public function testIdentifierHasThePrefixAndOnlyLettersDigitsAndDots(): void
    {
        self::assertSame('tcc.credential.namedLiteral', self::named()->identifier());
        self::assertSame('tcc.crypto.weakCipher', self::weakCipher()->identifier());

        foreach ([Evidence::NAMED_LITERAL, Evidence::KNOWN_FORMAT, Evidence::CONNECTION_PASSWORD, Evidence::CIPHER_KEY,
            Evidence::WEAK_PASSWORD_HASH, Evidence::WEAK_CIPHER, Evidence::FIXED_IV] as $kind) {
            // mesma regra do PHPStan para identificadores de erro
            self::assertMatchesRegularExpression('/^[a-zA-Z0-9](?:[a-zA-Z0-9\.]*[a-zA-Z0-9])?$/', Evidence::IDENTIFIER_PREFIX . $kind);
        }
    }

    public function testMessageIsOneLineOfAsciiJson(): void
    {
        $evidence = new Evidence(
            Evidence::NAMED_LITERAL,
            Category::HARDCODED_CREDENTIAL,
            798,
            Severity::HIGH,
            Confidence::MEDIUM,
            null,
            ['target' => 'variable', 'name' => "caf\xe9_\u{00e7}ão\n\tsenha" . str_repeat('x', 300)],
        );
        $message = $evidence->toMessage();

        self::assertMatchesRegularExpression('/^[\x20-\x7e]+$/', $message, 'só ASCII imprimível, em uma linha');
        self::assertLessThan(600, strlen($message), 'nomes longos são cortados');

        $read = Evidence::fromMessage($message, $evidence->identifier());

        self::assertNotNull($read);
        self::assertStringStartsWith('caf', (string) $read->details['name']);
        self::assertStringNotContainsString("\n", (string) $read->details['name']);
    }

    /** @return iterable<string, array{string, string}> mensagem inválida e o identificador */
    public static function invalidMessages(): iterable
    {
        $valid = json_decode(self::named()->toMessage(), true);
        $id = 'tcc.credential.namedLiteral';

        yield 'não é JSON' => ['isto não é JSON', $id];
        yield 'JSON que não é objeto' => ['"texto"', $id];
        yield 'versão diferente' => [json_encode(['v' => 2] + $valid), $id];
        yield 'identificador não bate com o tipo' => [json_encode($valid), 'tcc.credential.knownFormat'];
        yield 'tipo desconhecido' => [json_encode(['kind' => 'credential.outro'] + $valid), 'tcc.credential.outro'];
        yield 'categoria desconhecida' => [json_encode(['category' => 'XSS_X'] + $valid), $id];
        yield 'categoria incoerente com o tipo' => [json_encode(['category' => 'CRIPTO_INSEGURA', 'cwe' => 327] + $valid), $id];
        yield 'CWE de outra categoria' => [json_encode(['cwe' => 89] + $valid), $id];
        yield 'CWE que não é inteiro' => [json_encode(['cwe' => '259'] + $valid), $id];
        yield 'severidade inválida' => [json_encode(['severity' => 'GRAVE'] + $valid), $id];
        yield 'confiança inválida' => [json_encode(['confidence' => 'BAIXA'] + $valid), $id];
        yield 'subgrupo onde não cabe' => [json_encode(['subgroup' => 'WEAK_ALGORITHM'] + $valid), $id];
        yield 'detalhes que não são mapa' => [json_encode(['details' => 'x'] + $valid), $id];
        yield 'detalhe com valor composto' => [json_encode(['details' => ['name' => ['a']]] + $valid), $id];
    }

    #[DataProvider('invalidMessages')]
    public function testInvalidMessagesAreRejected(string $message, string $identifier): void
    {
        self::assertNull(Evidence::fromMessage($message, $identifier));
    }

    public function testConstructorRejectsIncoherentEvidence(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Evidence(Evidence::FIXED_IV, Category::INSECURE_CRYPTO, 329, Severity::MEDIUM, Confidence::HIGH, CryptoSubgroup::WEAK_ALGORITHM);
    }

    public function testConstructorRejectsCweOutsideTheCategory(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Evidence(Evidence::NAMED_LITERAL, Category::HARDCODED_CREDENTIAL, 327, Severity::HIGH, Confidence::MEDIUM);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function ciphers(): iterable
    {
        yield 'des-ecb' => ['des-ecb', ['des', 'ecb']];
        yield 'DES-CBC' => ['DES-CBC', ['des']];
        yield 'des' => ['des', ['des']];
        yield 'desx' => ['desx-cbc', ['des']];
        yield '3des por des-ede3' => ['des-ede3-cbc', ['3des']];
        yield '3des por des3' => ['DES3', ['3des']];
        yield 'rc2' => ['rc2-40-cbc', ['rc2']];
        yield 'rc4' => ['RC4', ['rc4']];
        yield 'rc4-hmac-md5' => ['rc4-hmac-md5', ['rc4']];
        yield 'blowfish bf' => ['bf-cbc', ['blowfish']];
        yield 'blowfish' => ['blowfish', ['blowfish']];
        yield 'aes ecb' => ['aes-256-ecb', ['ecb']];
        yield 'AES ECB maiúsculo' => ['AES-128-ECB', ['ecb']];
        yield 'bf ecb' => ['bf-ecb', ['blowfish', 'ecb']];
        yield 'aes-256-cbc' => ['aes-256-cbc', []];
        yield 'aes-256-gcm' => ['aes-256-gcm', []];
        yield 'AES-256-CTR' => ['AES-256-CTR', []];
        yield 'chacha20' => ['chacha20-poly1305', []];
        yield 'desconhecida' => ['designer', []];
    }

    /** @param list<string> $expected */
    #[DataProvider('ciphers')]
    public function testWeakCiphers(string $cipher, array $expected): void
    {
        self::assertSame($expected, CipherStrength::weaknesses($cipher));
        self::assertSame(str_ends_with(strtolower($cipher), '-ecb'), CipherStrength::isEcb($cipher));
    }

    public function testPasswordInAPostgresConnectionString(): void
    {
        self::assertSame('segredo', ConnectionPasswordCheck::passwordOf('host=h dbname=d password=segredo user=u'));
        self::assertSame('segredo', ConnectionPasswordCheck::passwordOf('PASSWORD = segredo'));
        self::assertSame('com espaço', ConnectionPasswordCheck::passwordOf("host=h password='com espaço' dbname=d"));
        self::assertSame("it's", ConnectionPasswordCheck::passwordOf("password='it\\'s'"));
        self::assertSame('', ConnectionPasswordCheck::passwordOf("host=h password='' dbname=d"));
        self::assertNull(ConnectionPasswordCheck::passwordOf('host=h dbname=d user=u'));
        self::assertNull(ConnectionPasswordCheck::passwordOf('host=h mypassword=x'), 'palavra inteira');
    }
}
