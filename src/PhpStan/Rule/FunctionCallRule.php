<?php

declare(strict_types=1);

namespace Tcc\PhpStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use Tcc\Ast\Arguments;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\CryptoSubgroup;
use Tcc\Enum\Severity;
use Tcc\PhpStan\Check\ConnectionPasswordCheck;
use Tcc\PhpStan\Check\OpenSslCheck;
use Tcc\PhpStan\Check\PasswordHashCheck;
use Tcc\PhpStan\Evidence;
use Tcc\PhpStan\FileFactsProvider;
use Tcc\PhpStan\Occurrence;

/**
 * REGRA PRÓPRIA do TCC, executada pelo motor do PHPStan (PHPStan\Rules\Rule): chamadas de função das categorias 7 e 8
 * (docs/escopo-vulnerabilidades.md, seções 7 e 8). Usa o tipo que o PHPStan infere para os argumentos (a cifra, o IV, a
 * senha de conexão) mesmo quando eles passam por variáveis e constantes. Despacha pelo nome da função:
 *
 *  - md5, sha1, hash, crypt           -> hash fraco de senha (PasswordHashCheck)
 *  - openssl_encrypt/decrypt/public_encrypt -> cifra fraca, IV fixo, RSA sem OAEP, chave literal (OpenSslCheck)
 *  - mcrypt_*                         -> algoritmo fraco: a extensão mcrypt foi abandonada e removida do PHP 7.2
 *  - mysqli_connect, mysqli_real_connect, pg_connect, pg_pconnect -> senha de conexão literal (ConnectionPasswordCheck;
 *    mysql_connect fica fora, porque não existe no PHP 7.4+; o método mysqli::real_connect é da MethodCallRule)
 *
 * @implements Rule<FuncCall>
 */
final class FunctionCallRule implements Rule
{
    use ReportsOccurrences;

    /**
     * Funções de conexão com o banco: nome => [parâmetros, o argumento é a string de conexão do PostgreSQL (true) ou
     * a própria senha (false)]. A senha de mysqli_real_connect é o 4º parâmetro (o 1º é a conexão).
     */
    private const CONNECTIONS = [
        'mysqli_connect' => [['hostname', 'username', 'password', 'database', 'port', 'socket'], false],
        'mysqli_real_connect' => [['mysql', 'hostname', 'username', 'password', 'database', 'port', 'socket', 'flags'], false],
        'pg_connect' => [['connection_string', 'flags'], true],
        'pg_pconnect' => [['connection_string', 'flags'], true],
    ];

    public function __construct(private readonly FileFactsProvider $facts)
    {
    }

    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $function = Arguments::functionName($node);

        if ($function === null) {
            return [];
        }

        $isRelevant = in_array($function, ['md5', 'sha1', 'hash', 'crypt'], true) || isset(self::CONNECTIONS[$function])
            || str_starts_with($function, 'openssl_') || str_starts_with($function, 'mcrypt_');

        if (!$isRelevant) {
            return [];
        }

        $facts = $this->facts->forFile($scope->getFile());

        if (isset(self::CONNECTIONS[$function])) {
            [$parameters, $connectionString] = self::CONNECTIONS[$function];

            return $this->errors(ConnectionPasswordCheck::inspect(
                $function,
                Arguments::find($node->args, $parameters, $connectionString ? 'connection_string' : 'password'),
                $connectionString,
                $node->getStartLine(),
                $scope,
                $facts,
            ));
        }

        return $this->errors(match (true) {
            in_array($function, ['md5', 'sha1', 'hash', 'crypt'], true) => PasswordHashCheck::inspect($node, $function, $scope, $facts),
            str_starts_with($function, 'openssl_') => OpenSslCheck::inspect($node, $function, $scope, $facts),
            default => [self::mcrypt($node, $function)],
        });
    }

    private static function mcrypt(FuncCall $call, string $function): Occurrence
    {
        return new Occurrence($call->getStartLine(), new Evidence(
            Evidence::WEAK_CIPHER,
            Category::INSECURE_CRYPTO,
            327,
            Severity::MEDIUM,
            Confidence::HIGH,
            CryptoSubgroup::WEAK_ALGORITHM,
            ['function' => $function, 'cipher' => null, 'reason' => 'mcrypt'],
        ));
    }
}
