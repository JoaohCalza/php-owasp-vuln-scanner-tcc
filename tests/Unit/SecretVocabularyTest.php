<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tcc\Rule\Secret\Placeholder;
use Tcc\Rule\Secret\SecretFormat;
use Tcc\Rule\Secret\SecretKind;
use Tcc\Rule\Secret\SecretName;

/**
 * Vocabulário das categorias 7 e 8 (docs/escopo-vulnerabilidades.md, seção 7 e "Decisões de detecção das categorias 7 e
 * 8"): nomes de segredo comparados por palavra, marcadores que não são segredo e formatos conhecidos de chave.
 * Os tokens de teste são montados em pedaços para que este arquivo não case com os detectores de segredos do Git.
 */
final class SecretVocabularyTest extends TestCase
{
    /** @return iterable<string, array{string, ?SecretKind}> */
    public static function names(): iterable
    {
        $password = SecretKind::PASSWORD;
        $other = SecretKind::OTHER;

        foreach ([
            'password', 'dbPassword', 'DB_PASS', 'db-pwd', 'passwd', 'senha', 'SENHA_ADMIN', 'senhaDoBanco', 'password2',
            'userPass', 'DbPassword', 'user_password_confirm',
        ] as $name) {
            yield "senha: $name" => [$name, $password];
        }

        foreach ([
            'secret', 'app_secret', 'clientSecret', 'client_secret', 'apikey', 'APIKEY', 'api_key', 'apiKey', 'APIKey', 'API_KEY',
            'stripe_api_key', 'token', 'accessToken', 'api_token', 'auth', 'basic_auth', 'private_key', 'privateKey',
            'segredo', 'chave_api', 'chaveApi', 'chave_secreta', 'chaveSecreta', 'chave_privada', 'chavePrivada', 'secretKey',
        ] as $name) {
            yield "outro segredo: $name" => [$name, $other];
        }

        foreach ([
            'passo', 'bypass', 'compass', 'passport', 'author', 'authority', 'authorization', 'authenticate',
            'key', 'chave', 'api', 'private', 'client', 'tokens', 'secrets', 'username', 'host', 'name', 'id', 'x', '',
            'privatekey', 'DBPASSWORD', 'senhas',
        ] as $name) {
            yield "não é segredo: '$name'" => [$name, null];
        }

        yield 'senha vence quando o nome tem os dois tipos' => ['password_token', $password];
        yield 'nome com acento' => ['senhaAdministração', $password];
        yield 'nome com byte inválido em UTF-8' => ["caf\xe9_senha", $password];
    }

    #[DataProvider('names')]
    public function testSecretNamesAreMatchedByWholeWord(string $name, ?SecretKind $expected): void
    {
        self::assertSame($expected, SecretName::classify($name), $name);
        self::assertSame($expected === SecretKind::PASSWORD, SecretName::isPassword($name), $name);
    }

    public function testWordsSplitOnSeparatorsCamelCaseAndDigits(): void
    {
        self::assertSame(['db', 'password'], SecretName::words('dbPassword'));
        self::assertSame(['db', 'pass'], SecretName::words('DB_PASS'));
        self::assertSame(['api', 'key'], SecretName::words('APIKey'));
        self::assertSame(['client', 'secret', '2'], SecretName::words('client-secret2'));
        self::assertSame(['senha', 'do', 'banco'], SecretName::words('$senha.do banco'));
        self::assertSame([], SecretName::words('__'));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function placeholders(): iterable
    {
        foreach ([
            '', '   ', 'changeme', 'ChangeMe', 'change_me', 'change-it', 'replace_me', 'todo', 'null', 'none', 'N/A', '[redacted]',
            'xxx', 'XXXXXXXX', '***', '********', '...', '----', '<password>', '<sua-senha>', '{{ secret }}', '${DB_PASSWORD}',
            '$DB_PASSWORD', '%env(DB_PASSWORD)%', '%DB_PASS%', 'your_password_here', 'your-api-key', 'sua_senha', 'password_here',
            'token-here', 'senha_aqui', 'yourpassword', 'insert_key_here',
        ] as $value) {
            yield "marcador: '$value'" => [$value, true];
        }

        foreach (['secret', 'password', 'admin', '123456', 'S3nh@Forte2026', 'hunter2', 'abc123', 'changeme2', 'xxxy', 'a'] as $value) {
            yield "credencial de verdade: '$value'" => [$value, false];
        }
    }

    #[DataProvider('placeholders')]
    public function testPlaceholdersAreRecognized(string $value, bool $expected): void
    {
        self::assertSame($expected, Placeholder::is($value), $value);
    }

    /** @return iterable<string, array{string, bool}> */
    public static function sentences(): iterable
    {
        foreach (['Informe a senha', 'duas palavras', "tabela\tno meio", "quebra\nde linha", 'a  b', ' com pontas e meio '] as $value) {
            yield "frase: '" . addcslashes($value, "\n\t") . "'" => [$value, true];
        }

        foreach (['', '   ', 'segredo', '  segredo  ', "segredo\n", 'S3nh@Forte2026', 'csrf_token', 'required|min:8', 'a-b_c.d'] as $value) {
            yield "não é frase: '" . addcslashes($value, "\n\t") . "'" => [$value, false];
        }
    }

    /** Heurística por nome: um literal com espaço no meio é mensagem ou rótulo, não segredo (decisão de 27/10/2026). */
    #[DataProvider('sentences')]
    public function testSentencesAreRecognizedWhenWhitespaceIsInTheMiddle(string $value, bool $expected): void
    {
        self::assertSame($expected, Placeholder::isSentence($value));
    }

    public function testSentenceFilterDoesNotChangeWhatIsAPlaceholder(): void
    {
        // is() e isSentence() são independentes: a senha de conexão e a chave de cifra usam só is()
        self::assertFalse(Placeholder::is('senha com espaços'));
        self::assertTrue(Placeholder::isSentence('senha com espaços'));
        self::assertTrue(Placeholder::is('changeme'));
        self::assertFalse(Placeholder::isSentence('changeme'));
    }

    public function testMaskedTextIsASingleRepeatedCharacter(): void
    {
        self::assertTrue(Placeholder::isMasked('xxxxxxxx'));
        self::assertTrue(Placeholder::isMasked('00000000'));
        self::assertFalse(Placeholder::isMasked('xxxxxxxy'));
        self::assertFalse(Placeholder::isMasked(''));
    }

    /** @return array<string, string> identificador do formato => exemplo (montado em pedaços) */
    private static function tokens(): array
    {
        return [
            'aws-access-key' => 'AKIA' . 'IOSFODNN7EXAMPLE',
            'private-key' => '-----BEGIN ' . 'RSA PRIVATE KEY-----',
            'github-token' => 'gh' . 'p_' . 'a1B2c3D4e5F6g7H8i9J0k1L2m3N4o5P6q7R8',
            'stripe-key' => 'sk' . '_live_' . 'abcdefghij0123456789ABCD',
            'slack-token' => 'xo' . 'xb-' . '1234567890-abcdefghij',
            'google-api-key' => 'AI' . 'za' . 'SyA1234567890abcdefghijklmnopqrstuv',
        ];
    }

    public function testEveryKnownFormatIsDetectedInsideAnyText(): void
    {
        self::assertSame(array_keys(self::tokens()), SecretFormat::ids());

        foreach (self::tokens() as $id => $token) {
            self::assertSame($id, SecretFormat::detect($token), $id);
            self::assertSame($id, SecretFormat::detect("Authorization: Bearer $token; fim"), "$id dentro de um texto");
            self::assertNotSame($id, SecretFormat::label($id), "$id tem rótulo em português");
        }

        $variants = [
            'AS' . 'IA' . 'IOSFODNN7EXAMPLE' => 'aws-access-key',
            '-----BEGIN ' . 'PRIVATE KEY-----' => 'private-key',
            '-----BEGIN ' . 'EC PRIVATE KEY-----' => 'private-key',
            '-----BEGIN ' . 'OPENSSH PRIVATE KEY-----' => 'private-key',
            'github' . '_pat_' . '11ABCDEFG0abcdefghijkl_mnopqrstuvwxyz' => 'github-token',
            'gh' . 'o_' . 'a1B2c3D4e5F6g7H8i9J0k1L2m3N4o5P6q7R8' => 'github-token',
            'rk' . '_live_' . 'abcdefghij0123456789ABCD' => 'stripe-key',
            'xo' . 'xp-' . '1234567890-abcdefghij' => 'slack-token',
        ];

        foreach ($variants as $token => $id) {
            self::assertSame($id, SecretFormat::detect($token), $token);
        }
    }

    public function testFormatLookalikesAndMaskedKeysAreNotSecrets(): void
    {
        foreach ([
            'gh' . 'p_',                                                   // só o prefixo
            'gh' . 'p_' . str_repeat('x', 36),                             // miolo é só máscara
            'AKIA' . str_repeat('X', 16),                                  // idem
            'AKIA' . 'IOSFODNN7EXAMPL',                                    // curta demais
            'sk' . '_live_',                                               // só o prefixo
            'sk' . '_test_' . 'abcdefghij0123456789ABCD',                  // chave de teste do Stripe
            'xo' . 'xb-',                                                  // só o prefixo
            'BEGIN RSA PRIVATE KEY',                                       // sem os traços
            'skip_live_value',
            'a senha do usuário',
        ] as $text) {
            self::assertNull(SecretFormat::detect($text), $text);
        }
    }
}
