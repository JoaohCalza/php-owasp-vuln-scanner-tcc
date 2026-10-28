<?php

declare(strict_types=1);

namespace Tcc\PhpStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\UnionType;
use Tcc\Ast\Arguments;
use Tcc\PhpStan\Check\ConnectionPasswordCheck;
use Tcc\PhpStan\FileFactsProvider;

/**
 * REGRA PRÓPRIA do TCC, executada pelo motor do PHPStan (PHPStan\Rules\Rule): `$mysqli->real_connect(...)` com a senha
 * literal (categoria 7, docs/escopo-vulnerabilidades.md, seção 7). É a forma orientada a objetos de mysqli_real_connect,
 * incluída em 27/10/2026 junto com ela. Só vale quando o objeto é um mysqli (ou uma subclasse dele): o PHPStan diz o tipo
 * do objeto, e `$qualquer->real_connect(...)` de outra classe não é reportado.
 *
 * @implements Rule<MethodCall>
 */
final class MethodCallRule implements Rule
{
    use ReportsOccurrences;

    private const REAL_CONNECT_PARAMETERS = ['hostname', 'username', 'password', 'database', 'port', 'socket', 'flags'];

    public function __construct(private readonly FileFactsProvider $facts)
    {
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier || strtolower($node->name->toString()) !== 'real_connect'
            || !self::isMysqli($scope->getType($node->var))
        ) {
            return [];
        }

        return $this->errors(ConnectionPasswordCheck::inspect(
            'mysqli::real_connect',
            Arguments::find($node->args, self::REAL_CONNECT_PARAMETERS, 'password'),
            false,
            $node->getStartLine(),
            $scope,
            $this->facts->forFile($scope->getFile()),
        ));
    }

    /**
     * O tipo tem algum mysqli (ou subclasse)? `mysqli|false`, o que mysqli_init() devolve, também conta: o
     * getObjectClassNames() de uma união só responde quando todos os membros são objetos, por isso os membros são
     * olhados um a um.
     */
    private static function isMysqli(Type $type): bool
    {
        foreach ($type instanceof UnionType ? $type->getTypes() : [$type] as $member) {
            foreach ($member->getObjectClassNames() as $className) {
                if ((new ObjectType($className))->isInstanceOf('mysqli')->yes()) {
                    return true;
                }
            }
        }

        return false;
    }
}
