<?php

declare(strict_types=1);

namespace Tcc\Rule\Secret;

/**
 * REGRA PRÓPRIA: valores que NÃO são segredo de verdade, só marcadores de "preencha aqui" ou referências a variáveis
 * de ambiente (docs/escopo-vulnerabilidades.md, seção 7, "Descartar"). É o ÚNICO lugar com essa lista: vale para os
 * literais em código .php (regras do PHPStan) e para os arquivos de configuração (.env, .ini, .yml, .json).
 *
 * O valor inteiro é que precisa ser um marcador. 'secret', 'password' e 'admin' NÃO estão aqui: são credenciais fracas
 * de verdade, e continuam sendo reportadas.
 *
 * Também diz se o valor é uma frase (isSentence). Isso só vale para a heurística por NOME: um literal com espaço em
 * branco no meio ("Informe a senha") é mensagem ou rótulo, não segredo, e não é reportado só porque o nome da variável
 * ou da chave tem uma palavra de segredo. Os formatos conhecidos, a senha literal de uma conexão de banco e a chave
 * literal de openssl_encrypt continuam sendo reportados com espaço (decidido em 27/10/2026).
 */
final class Placeholder
{
    /** Valores (comparados em minúsculas, sem espaços nas pontas) que são marcadores. */
    public const TOKENS = [
        'changeme', 'change_me', 'change-me', 'changeit', 'change_it', 'change-it',
        'replace_me', 'replace-me', 'replaceme',
        'todo', 'tbd', 'fixme', 'none', 'null', 'nil', 'undefined', 'n/a', 'redacted', '[redacted]',
        'yourpassword', 'yoursecret', 'yourtoken', 'yourapikey', 'yourkey',
        'minhasenha', 'suasenha', 'trocar', 'alterar', 'preencher',
    ];

    /** Formas de marcador (expressões PCRE, sobre o valor inteiro). */
    public const PATTERNS = [
        '/^[x*#.\-_?]+$/i',                                                  // xxx, XXXXXXXX, ***, ..., ----
        '/^<[^<>]*>$/',                                                      // <password>, <sua-senha>
        '/^\{\{.*\}\}$/s',                                                   // {{ secret }}
        '/^\$\{[^}]*\}$/',                                                   // ${DB_PASSWORD}
        '/^\$[A-Za-z_][A-Za-z0-9_]*$/',                                      // $DB_PASSWORD
        '/^%[^%\s]+%$/',                                                     // %env(DB_PASSWORD)%, %DB_PASS%
        '/^(?:your|sua|seu|insert|put|enter|coloque|insira|digite)[ _\-].+$/i', // your_password, sua-senha
        '/^.+[ _\-](?:here|aqui)$/i',                                        // password_here, senha-aqui
    ];

    /** O valor é vazio (só espaços conta como vazio) ou um marcador? */
    public static function is(string $value): bool
    {
        $value = trim($value);

        if ($value === '') {
            return true;
        }

        if (in_array(strtolower($value), self::TOKENS, true)) {
            return true;
        }

        foreach (self::PATTERNS as $pattern) {
            if (preg_match($pattern, $value) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * O valor é uma frase: depois de tirar os espaços das pontas, ainda tem espaço em branco (espaço, tabela ou quebra de
     * linha) no meio. Usado só na heurística por nome, junto com is(); não vale para formato conhecido, senha de conexão
     * nem chave de cifra.
     */
    public static function isSentence(string $value): bool
    {
        return preg_match('/\s/', trim($value)) === 1;
    }

    /**
     * Texto mascarado: um único caractere repetido (xxxxxxxx, 00000000). Usado para não tratar como segredo real o
     * miolo de uma chave de formato conhecido que é só máscara (ex.: ghp_ seguido de 36 'x').
     */
    public static function isMasked(string $text): bool
    {
        return $text !== '' && preg_match('/^(.)\1*$/s', $text) === 1;
    }
}
