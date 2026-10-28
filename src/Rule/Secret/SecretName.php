<?php

declare(strict_types=1);

namespace Tcc\Rule\Secret;

/**
 * REGRA PRÓPRIA: decide se o NOME de uma variável, constante, propriedade ou chave de array indica um segredo
 * (docs/escopo-vulnerabilidades.md, seção 7 e decisão 4 de "Decisões de detecção das categorias 7 e 8").
 *
 * A comparação é por PALAVRA do nome, nunca por substring. O nome é dividido em palavras em '_', '-', '.', espaço e nas
 * fronteiras de camelCase e de letra/dígito, sem diferenciar maiúsculas de minúsculas:
 *
 *   dbPassword -> db, password        DB_PASS -> db, pass        $passo -> passo (não casa com "pass")
 *   APIKey -> api, key                client_secret2 -> client, secret, 2
 *
 * Palavras simples (basta uma palavra do nome ser igual) e sequências (as palavras consecutivas do nome precisam conter
 * a sequência): api_key, private_key, client_secret, chave_api, chave_secreta, chave_privada. "key" e "chave" sozinhas
 * NÃO entram (nomes genéricos demais, ex.: $chave = 'id').
 */
final class SecretName
{
    /** Palavras que indicam SENHA (CWE-259). */
    public const PASSWORD_WORDS = ['password', 'passwd', 'pwd', 'pass', 'senha'];

    /** Outras palavras simples que indicam segredo (CWE-798). */
    public const OTHER_WORDS = ['secret', 'apikey', 'token', 'auth', 'segredo'];

    /** Sequências de palavras que indicam segredo (CWE-798): api_key, private_key, client_secret e as em português. */
    public const OTHER_SEQUENCES = [
        ['api', 'key'],
        ['private', 'key'],
        ['client', 'secret'],
        ['chave', 'api'],
        ['chave', 'secreta'],
        ['chave', 'privada'],
    ];

    /** Classificação do nome, ou null se ele não indica segredo. A senha vence quando o nome tem os dois tipos. */
    public static function classify(string $name): ?SecretKind
    {
        $words = self::words($name);

        if (array_intersect($words, self::PASSWORD_WORDS) !== []) {
            return SecretKind::PASSWORD;
        }

        if (array_intersect($words, self::OTHER_WORDS) !== []) {
            return SecretKind::OTHER;
        }

        foreach (self::OTHER_SEQUENCES as $sequence) {
            if (self::containsSequence($words, $sequence)) {
                return SecretKind::OTHER;
            }
        }

        return null;
    }

    /** O nome tem uma palavra de senha (password, passwd, pwd, pass, senha)? Usado no contexto de hash de senha. */
    public static function isPassword(string $name): bool
    {
        return self::classify($name) === SecretKind::PASSWORD;
    }

    /**
     * Palavras do nome, em minúsculas. Trabalha em bytes (sem /u): os separadores e as fronteiras de camelCase são
     * ASCII, e bytes acima de 0x7F contam como letra. Assim nomes com acento ou com bytes inválidos nunca falham.
     *
     * @return list<string>
     */
    public static function words(string $name): array
    {
        $words = [];

        foreach (preg_split('/[^A-Za-z0-9\x80-\xff]+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            // camelCase (dbPassword), siglas (APIKey -> API Key) e fronteira entre letra e dígito (password2)
            $spaced = (string) preg_replace(
                ['/(?<=[a-z])(?=[A-Z])/', '/(?<=[A-Z])(?=[A-Z][a-z])/', '/(?<=[A-Za-z])(?=[0-9])/', '/(?<=[0-9])(?=[A-Za-z])/'],
                ' ',
                $part,
            );

            foreach (explode(' ', $spaced) as $word) {
                $words[] = strtolower($word);
            }
        }

        return $words;
    }

    /**
     * @param list<string> $words
     * @param list<string> $sequence
     */
    private static function containsSequence(array $words, array $sequence): bool
    {
        $length = count($sequence);

        for ($start = 0; $start + $length <= count($words); $start++) {
            if (array_slice($words, $start, $length) === $sequence) {
                return true;
            }
        }

        return false;
    }
}
