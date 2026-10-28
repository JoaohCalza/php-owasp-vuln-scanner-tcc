<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tcc\Rule\Config\ConfigEntry;
use Tcc\Rule\Config\EnvParser;
use Tcc\Rule\Config\IniParser;
use Tcc\Rule\Config\JsonParser;
use Tcc\Rule\Config\PhpConfigArray;
use Tcc\Rule\Config\ScalarValue;
use Tcc\Rule\Config\YamlParser;

/**
 * Leitores simples dos arquivos de configuração (.env, .ini, .yml, .json): a linha do VALOR, a chave e o valor sem aspas.
 */
final class ConfigParsersTest extends TestCase
{
    /**
     * @param list<ConfigEntry> $entries
     * @return list<array{int, ?string, string}>
     */
    private static function flat(array $entries): array
    {
        return array_map(static fn (ConfigEntry $e) => [$e->line, $e->key, $e->value], $entries);
    }

    public function testScalarValueUnquotesAndCutsComments(): void
    {
        self::assertSame('abc', ScalarValue::parse('  abc  ', '#'));
        self::assertSame('abc#123', ScalarValue::parse('abc#123', '#'), '# colado no valor não é comentário');
        self::assertSame('abc', ScalarValue::parse('abc # comentário', '#'));
        self::assertSame('abc', ScalarValue::parse('abc ; comentário', ';'));
        self::assertSame('com # dentro', ScalarValue::parse('"com # dentro" # fora', '#'));
        self::assertSame("a\"b\nc", ScalarValue::parse('"a\"b\nc"', '#'));
        self::assertSame("it's", ScalarValue::parse("'it''s'", '#'));
        self::assertSame('sem fechar', ScalarValue::parse('"sem fechar', '#'));
        self::assertSame('', ScalarValue::parse('', '#'));
        self::assertSame('', ScalarValue::parse('   # só comentário', '#'));
    }

    public function testEnvFile(): void
    {
        self::assertSame([
            [1, 'APP_NAME', 'Loja'],
            [2, 'DB_PASSWORD', 'hunter2'],
            [3, 'API_KEY', 'abc123'],
            [4, 'SECRET', 'quoted'],
            [5, 'EMPTY', ''],
            [6, 'URL', 'http://x/?a=b'],
            [8, 'WITH_HASH', 'abc#123'],
        ], self::flat(EnvParser::parse(<<<'ENV'
            APP_NAME=Loja
            DB_PASSWORD=hunter2
            export API_KEY="abc123"
            SECRET='quoted'
            EMPTY=
            URL=http://x/?a=b
            # COMENTADO=x
            WITH_HASH=abc#123
            linha sem igual
            ENV)));
    }

    public function testEnvFileWithWindowsLineEndings(): void
    {
        self::assertSame([[1, 'A', '1'], [2, 'B', '2']], self::flat(EnvParser::parse("A=1\r\nB=2\r\n")));
    }

    public function testIniFile(): void
    {
        self::assertSame([
            [2, 'host', 'localhost'],
            [3, 'password', 'ini-pass'],
            [4, 'senha', 'abc'],
            [5, 'api_key', ''],
            [8, 'smtp_password', 'smtpsecret'],
            [9, 'tokens', 'a'],
        ], self::flat(IniParser::parse(<<<'INI'
            [database]
            host = localhost
            password = "ini-pass"
            senha=abc ; comentário
            api_key =
            ; password = comentado
            [mail]
            smtp_password = smtpsecret
            tokens[] = a
            INI)));
    }

    public function testYamlFile(): void
    {
        self::assertSame([
            [3, 'MYSQL_ROOT_PASSWORD', 'rootpw'],
            [4, 'MYSQL_PASSWORD', 'quoted pw'],
            [5, 'url', 'http://user:pw@host/x'],
            [11, 'DB_PASSWORD', 'compose-list-pw'],
            [12, 'name', 'item'],
            [14, 'password', 'depois-do-bloco'],
            [15, 'single', 'it\'s'],
        ], self::flat(YamlParser::parse(<<<'YAML'
            environment:
              # PASSWORD: comentado
              MYSQL_ROOT_PASSWORD: rootpw
              MYSQL_PASSWORD: "quoted pw"
              url: http://user:pw@host/x
              sem_valor:
              ancora: &ancora
              inline: {password: x}
              script: |
                password: dentro-de-bloco
            - DB_PASSWORD=compose-list-pw
            - name: item
              list: [a, b]
              password: depois-do-bloco
              single: 'it''s'
            YAML)));
    }

    public function testJsonFileKeepsTheLineWhereEachValueStarts(): void
    {
        self::assertSame([
            [3, 'password', 'json-pw'],
            [4, 'host', 'x'],
            [6, 'password', 'objeto-dentro-de-array'],
            [9, 'api_key', 'json-key'],
            [11, 'secret', 'com "aspas" e é'],
            [12, 'depois', 'ok'],
        ], self::flat(JsonParser::parse(<<<'JSON'
            {
              "db": {
                "password": "json-pw",
                "host": "x"
              },
              "tokens": ["a", {"password": "objeto-dentro-de-array"}],
              "auth": {
                "user": 1,
                "api_key": "json-key"
              },
              "escaped": {"secret": "com \"aspas\" e é"},
              "depois": "ok"
            }
            JSON)));
    }

    /** As barras invertidas do JSON são montadas com chr(92), para o teste não depender de como o editor trata escapes. */
    public function testJsonEscapesAreDecodedInTheValue(): void
    {
        $bs = chr(92);
        $json = '{"k": "a' . $bs . 'u00e9b' . $bs . 'u0041c' . $bs . $bs . 'd' . $bs . '"e' . $bs . 'n"}';

        self::assertSame([[1, 'k', "a\u{00e9}bAc" . $bs . "d\"e\n"]], self::flat(JsonParser::parse($json)));
    }

    public function testJsonFileWithAnErrorKeepsWhatWasReadBeforeIt(): void
    {
        $entries = JsonParser::parse('{"a": "b", "c": "sem fechar');

        self::assertSame([[1, 'a', 'b']], self::flat($entries), 'a string que não termina não é um valor');
        self::assertSame([], JsonParser::parse(''));
        self::assertSame([], JsonParser::parse('[1, "texto solto", {}]'));
    }

    public function testPhpConfigFilesAreRecognizedByNameOrFolder(): void
    {
        foreach (['config.php', 'config.local.php', 'Config.php', 'configuration.php', 'app/config.inc.php', 'config/db.php',
            'app/Configs/mail.php', 'x/conf/y/z.php'] as $path) {
            self::assertTrue(PhpConfigArray::looksLikeConfig($path), $path);
        }

        foreach (['settings.php', 'src/Database.php', 'index.php', 'app/configurator/x.php', 'lib/reconfig.php', 'dbconfig.php'] as $path) {
            self::assertFalse(PhpConfigArray::looksLikeConfig($path), $path);
        }
    }
}
