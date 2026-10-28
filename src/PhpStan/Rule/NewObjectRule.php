<?php

declare(strict_types=1);

namespace Tcc\PhpStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use Tcc\Ast\Arguments;
use Tcc\PhpStan\Check\ConnectionPasswordCheck;
use Tcc\PhpStan\FileFactsProvider;

/**
 * REGRA PRÓPRIA do TCC, executada pelo motor do PHPStan (PHPStan\Rules\Rule): `new PDO(...)` e `new mysqli(...)` com a
 * senha literal (categoria 7, docs/escopo-vulnerabilidades.md, seção 7). O valor do argumento é resolvido pelo tipo do
 * PHPStan e o achado vai para a linha do literal (veja ConnectionPasswordCheck).
 *
 * @implements Rule<New_>
 */
final class NewObjectRule implements Rule
{
    use ReportsOccurrences;

    private const PARAMETERS = [
        'pdo' => ['dsn', 'username', 'password', 'options'],
        'mysqli' => ['hostname', 'username', 'password', 'database', 'port', 'socket'],
    ];

    public function __construct(private readonly FileFactsProvider $facts)
    {
    }

    public function getNodeType(): string
    {
        return New_::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->class instanceof Name) {
            return [];
        }

        $class = strtolower($node->class->toString());

        if (!isset(self::PARAMETERS[$class])) {
            return [];
        }

        return $this->errors(ConnectionPasswordCheck::inspect(
            $class === 'pdo' ? 'new PDO' : 'new mysqli',
            Arguments::find($node->args, self::PARAMETERS[$class], 'password'),
            false,
            $node->getStartLine(),
            $scope,
            $this->facts->forFile($scope->getFile()),
        ));
    }
}
