<?php

declare(strict_types=1);

namespace Tcc\Ast;

use PhpParser\Node;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Scalar\String_;

/**
 * Valor de uma expressão que é um literal de string: 'abc', "abc" sem variáveis, heredoc/nowdoc sem variáveis e
 * concatenação só de literais ('ab' . 'cd'). Qualquer outra expressão (variável, chamada, constante, interpolação com
 * variável...) NÃO é literal. Usado pelas regras das categorias 7 e 8 (docs/escopo-vulnerabilidades.md, seção 7).
 */
final class LiteralString
{
    /** O valor do literal, ou null se a expressão não for um literal de string. */
    public static function of(Node $expr): ?string
    {
        if ($expr instanceof String_) {
            return $expr->value;
        }

        if ($expr instanceof Concat) {
            $left = self::of($expr->left);
            $right = $left === null ? null : self::of($expr->right);

            return $right === null ? null : $left . $right;
        }

        return null;
    }
}
