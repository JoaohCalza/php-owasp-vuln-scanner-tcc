<?php

declare(strict_types=1);

namespace Tcc\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Exit_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tcc\Ast\PhpFile;

/**
 * REGRA PRÓPRIA (pós-processamento dos achados de Path Traversal): reconhece o sanitizer completo do escopo
 * "realpath SEGUIDO DE verificação de prefixo (str_starts_with / strpos === 0) do diretório permitido"
 * (docs/escopo-vulnerabilidades.md, seção 6). O Psalm não entende essa guarda, porque ela é uma condição e não uma
 * função que limpa o dado.
 *
 * O achado é descartado quando o argumento do sink é uma variável $v que:
 *   1. recebeu realpath(...) antes do sink, na mesma função (ou no corpo do arquivo); e
 *   2. está protegida por uma das formas:
 *      - o sink fica dentro de if (str_starts_with($v, ...)) ou if (strpos($v, ...) === 0), também combinadas com &&;
 *      - antes do sink, no mesmo bloco ou num bloco externo, há um if com a verificação negada
 *        (!str_starts_with($v, ...), strpos($v, ...) !== 0, também combinadas com ||) que sempre sai do fluxo
 *        (return, exit/die, throw, break ou continue no fim do bloco).
 * Qualquer outra forma (prefixo sem realpath, regex, stripos, substr...) continua sendo reportada.
 * Limite conhecido: não verifica se $v é reatribuída entre a verificação e o sink.
 */
final class RealpathPrefixGuard
{
    /** @param Node $sinkArgument expressão que chega ao sink (o local do issue do Psalm) */
    public static function protects(PhpFile $file, Node $sinkArgument): bool
    {
        if (!$sinkArgument instanceof Variable || !is_string($sinkArgument->name)) {
            return false;
        }

        $name = $sinkArgument->name;

        return self::assignedFromRealpath($file, $sinkArgument, $name)
            && (self::insidePositiveCheck($sinkArgument, $name) || self::afterEarlyExit($file, $sinkArgument, $name));
    }

    /** Existe "$name = realpath(...)" antes do sink, no mesmo escopo (função ou arquivo)? */
    private static function assignedFromRealpath(PhpFile $file, Variable $sink, string $name): bool
    {
        $scope = self::enclosingFunction($sink);
        $statements = $scope === null ? $file->statements : ($scope->getStmts() ?? []);

        $assignments = (new NodeFinder())->find($statements, fn (Node $node) => $node instanceof Assign
            && $node->var instanceof Variable
            && $node->var->name === $name
            && self::isCall($node->expr, 'realpath')
            && $node->getEndFilePos() < $sink->getStartFilePos()
            && self::enclosingFunction($node) === $scope);

        return $assignments !== [];
    }

    /** O sink está no "então" de um if (ou à direita de um &&) cuja condição verifica o prefixo de $name? */
    private static function insidePositiveCheck(Node $sink, string $name): bool
    {
        $child = $sink;

        for ($node = PhpFile::parent($sink); $node !== null; $child = $node, $node = PhpFile::parent($node)) {
            if ($node instanceof FunctionLike) {
                return false;
            }

            $isThenBranch = ($node instanceof Stmt\If_ || $node instanceof Stmt\ElseIf_)
                && in_array($child, $node->stmts, true);
            $isGuardedAnd = ($node instanceof BinaryOp\BooleanAnd || $node instanceof BinaryOp\LogicalAnd)
                && $node->right === $child;
            $condition = match (true) {
                $isThenBranch => $node->cond,
                $isGuardedAnd => $node->left,
                default => null,
            };

            if ($condition !== null && self::isPositiveCheck($condition, $name)) {
                return true;
            }
        }

        return false;
    }

    /** Antes do sink há um "if (prefixo inválido) { ...; sai }" no mesmo bloco ou num bloco que o contém? */
    private static function afterEarlyExit(PhpFile $file, Node $sink, string $name): bool
    {
        for ($node = $sink; $node !== null; $node = PhpFile::parent($node)) {
            if ($node instanceof FunctionLike) {
                return false;
            }

            if (!$node instanceof Stmt || ($list = $file->statementList($node)) === null) {
                continue;
            }

            foreach ($list as $previous) {
                if ($previous === $node) {
                    break;
                }

                if ($previous instanceof Stmt\If_
                    && $previous->elseifs === []
                    && $previous->else === null
                    && self::isNegativeCheck($previous->cond, $name)
                    && self::alwaysLeaves($previous->stmts)
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    /** str_starts_with($v, ...) | strpos($v, ...) === 0 | ... === true | combinações com && */
    private static function isPositiveCheck(Expr $expr, string $name): bool
    {
        if ($expr instanceof BinaryOp\BooleanAnd || $expr instanceof BinaryOp\LogicalAnd) {
            return self::isPositiveCheck($expr->left, $name) || self::isPositiveCheck($expr->right, $name);
        }

        if ($expr instanceof BinaryOp\Identical) {
            return self::comparesPrefix($expr->left, $expr->right, $name, true)
                || self::comparesPrefix($expr->right, $expr->left, $name, true);
        }

        return self::isCall($expr, 'str_starts_with') && self::firstArgumentIs($expr, $name);
    }

    /** !str_starts_with($v, ...) | strpos($v, ...) !== 0 | ... === false | combinações com || */
    private static function isNegativeCheck(Expr $expr, string $name): bool
    {
        if ($expr instanceof BinaryOp\BooleanOr || $expr instanceof BinaryOp\LogicalOr) {
            return self::isNegativeCheck($expr->left, $name) || self::isNegativeCheck($expr->right, $name);
        }

        if ($expr instanceof BooleanNot) {
            return self::isPositiveCheck($expr->expr, $name);
        }

        if ($expr instanceof BinaryOp\NotIdentical) {
            return self::comparesPrefix($expr->left, $expr->right, $name, true)
                || self::comparesPrefix($expr->right, $expr->left, $name, true);
        }

        if ($expr instanceof BinaryOp\Identical) {
            return self::comparesPrefix($expr->left, $expr->right, $name, false)
                || self::comparesPrefix($expr->right, $expr->left, $name, false);
        }

        return false;
    }

    /**
     * "$call === $value" é uma verificação de prefixo de $name com o resultado $expected?
     * strpos($v, ...) comparado com 0, ou str_starts_with($v, ...) comparado com true/false.
     */
    private static function comparesPrefix(Expr $call, Expr $value, string $name, bool $expected): bool
    {
        if (self::isCall($call, 'strpos') && self::firstArgumentIs($call, $name)) {
            return $expected && $value instanceof Int_ && $value->value === 0;
        }

        if (self::isCall($call, 'str_starts_with') && self::firstArgumentIs($call, $name)) {
            return $value instanceof ConstFetch && strtolower($value->name->toString()) === ($expected ? 'true' : 'false');
        }

        return false;
    }

    /** @param array<Stmt> $statements o bloco termina em return, exit/die, throw, break ou continue? */
    private static function alwaysLeaves(array $statements): bool
    {
        $last = $statements === [] ? null : $statements[array_key_last($statements)];

        return $last instanceof Stmt\Return_
            || $last instanceof Stmt\Break_
            || $last instanceof Stmt\Continue_
            || ($last instanceof Stmt\Expression && ($last->expr instanceof Exit_ || $last->expr instanceof Throw_));
    }

    private static function isCall(Node $node, string $function): bool
    {
        return $node instanceof FuncCall
            && $node->name instanceof Name
            && strtolower($node->name->toString()) === $function;
    }

    private static function firstArgumentIs(Expr $call, string $name): bool
    {
        if (!$call instanceof FuncCall || $call->isFirstClassCallable()) {
            return false;
        }

        $first = $call->getArgs()[0]->value ?? null;

        return $first instanceof Variable && $first->name === $name;
    }

    private static function enclosingFunction(Node $node): ?FunctionLike
    {
        for ($parent = PhpFile::parent($node); $parent !== null; $parent = PhpFile::parent($parent)) {
            if ($parent instanceof FunctionLike) {
                return $parent;
            }
        }

        return null;
    }
}
