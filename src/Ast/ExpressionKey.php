<?php

declare(strict_types=1);

namespace Tcc\Ast;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;

/**
 * "Nome" de uma expressão que guarda ou lê um valor, para as regras das categorias 7 e 8: o que o nome diz (kind e
 * name, usados na descrição e na regra de nomes de segredo) e uma chave (key) que liga a escrita à leitura.
 *
 *   $dbPassword      variable        name dbPassword   key $dbPassword
 *   $this->password  property        name password     key ->password   (também $obj->password e self::$password)
 *   $cfg['pass']     arrayKey        name pass         key ['pass']
 *   DB_PASS          constant        name DB_PASS      key DB_PASS      (também Classe::DB_PASS e define('DB_PASS'))
 *
 * A chave é só o nome, sem classe nem objeto: serve para ligar o literal de onde um valor veio ao ponto onde ele é
 * usado, dentro do mesmo arquivo (heurística documentada em docs/escopo-vulnerabilidades.md).
 */
final class ExpressionKey
{
    /** @return array{kind: string, name: string, key: string}|null null se a expressão não tem nome fixo */
    public static function of(Node $expr): ?array
    {
        if ($expr instanceof Variable && is_string($expr->name)) {
            return ['kind' => 'variable', 'name' => $expr->name, 'key' => '$' . $expr->name];
        }

        if ($expr instanceof PropertyFetch || $expr instanceof NullsafePropertyFetch || $expr instanceof StaticPropertyFetch) {
            $name = $expr->name instanceof Identifier ? $expr->name->toString() : null;

            return $name === null ? null : [
                'kind' => $expr instanceof StaticPropertyFetch ? 'staticProperty' : 'property',
                'name' => $name,
                'key' => '->' . $name,
            ];
        }

        if ($expr instanceof ArrayDimFetch && $expr->dim instanceof String_) {
            return ['kind' => 'arrayKey', 'name' => $expr->dim->value, 'key' => "['" . $expr->dim->value . "']"];
        }

        if ($expr instanceof ConstFetch) {
            return ['kind' => 'constant', 'name' => $expr->name->getLast(), 'key' => $expr->name->getLast()];
        }

        if ($expr instanceof ClassConstFetch && $expr->name instanceof Identifier) {
            return ['kind' => 'classConstant', 'name' => $expr->name->toString(), 'key' => $expr->name->toString()];
        }

        return null;
    }
}
