<?php

declare(strict_types=1);

namespace Tcc\PhpStan\Check;

use PhpParser\Node\Arg;
use PHPStan\Analyser\Scope;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\PhpStan\Evidence;
use Tcc\PhpStan\FileFacts;
use Tcc\PhpStan\LiteralLocator;
use Tcc\PhpStan\Occurrence;
use Tcc\Rule\Secret\Placeholder;

/**
 * REGRA PRÓPRIA (categoria 7): a senha de uma conexão de banco é um literal (new PDO, new mysqli, mysqli_connect,
 * pg_connect). O PHPStan resolve o valor do argumento mesmo que ele passe por variáveis e constantes; o achado fica na
 * linha do LITERAL (docs/metodologia-avaliacao.md, seção 1), e a chamada só dá a confiança ALTA e o CWE-259.
 *
 * Senha vazia ('' no XAMPP, por exemplo) e marcadores (changeme...) não são reportados, nem valores que vêm de
 * getenv()/$_ENV (não são constantes). Em pg_connect a senha é a parte `password=...` da string de conexão.
 */
final class ConnectionPasswordCheck
{
    /**
     * @param string $call como a chamada aparece na descrição ("mysqli_connect", "new PDO"...)
     * @param bool $connectionString o argumento é a string de conexão do PostgreSQL ("host=... password=..."), e não a senha
     * @return list<Occurrence>
     */
    public static function inspect(string $call, ?Arg $argument, bool $connectionString, int $callLine, Scope $scope, FileFacts $facts): array
    {
        if ($argument === null) {
            return [];
        }

        $occurrences = [];

        foreach (LiteralLocator::values($argument, $scope) as $value) {
            $password = $connectionString ? self::passwordOf($value) : $value;

            if ($password === null || Placeholder::is($password)) {
                continue;
            }

            foreach (LiteralLocator::locate($argument, $value, $facts) as $location) {
                $occurrences[] = new Occurrence($location['line'], new Evidence(
                    Evidence::CONNECTION_PASSWORD,
                    Category::HARDCODED_CREDENTIAL,
                    259,
                    Category::HARDCODED_CREDENTIAL->baseSeverity(),
                    Confidence::HIGH,
                    null,
                    ['call' => $call, 'callLine' => $callLine, 'origin' => $location['origin'], 'via' => $location['via']],
                ));
            }
        }

        return $occurrences;
    }

    /** A senha dentro de uma string de conexão do libpq: `password=segredo` ou `password='com espaço'`. */
    public static function passwordOf(string $connectionString): ?string
    {
        if (preg_match("/(?:^|\\s)password\\s*=\\s*(?:'((?:[^'\\\\]|\\\\.)*)'|(\\S+))/i", $connectionString, $match) !== 1) {
            return null;
        }

        // Entre aspas simples, só \' e \\ são escapes
        return ($match[2] ?? '') !== '' ? $match[2] : (string) preg_replace('/\\\\(.)/s', '$1', $match[1]);
    }
}
