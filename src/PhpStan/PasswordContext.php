<?php

declare(strict_types=1);

namespace Tcc\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\Equal;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotEqual;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tcc\Ast\ExpressionKey;
use Tcc\Ast\PhpFile;
use Tcc\Rule\Secret\SecretName;

/**
 * REGRA PRÓPRIA: decide se um hash (md5, sha1, hash, crypt) é aplicado a uma SENHA, que é o que o escopo pede para
 * reportar (docs/escopo-vulnerabilidades.md, seção 8): "variável, propriedade, chave de array ou campo com nome de
 * senha, ou resultado gravado ou comparado como senha". md5/sha1 de um checksum, de um ETag ou de uma chave de cache
 * NÃO são reportados.
 *
 * Só conta nome de SENHA (password, passwd, pwd, pass, senha). token, secret e api_key não: md5($token) não é hash de
 * senha. Dois contextos, nesta ordem:
 *
 *  - argumento: o dado que vai para o hash tem, em algum ponto, um nome de senha: md5($senha), md5($_POST['password']),
 *    md5($salt . $this->pwd), md5(trim($user->getPassword())), md5($req->get('senha'));
 *  - resultado: a chamada (ou uma expressão que a contém) é gravada ou comparada como senha: $senha = md5($x),
 *    ['password' => md5($x)], if (md5($x) === $row['senha']), $user->setPassword(md5($x)).
 *
 * Os nomes de funções (hashPassword($raw)) NÃO contam: é um limite documentado, não uma regra implícita.
 * Precisa dos pais dos nós (PhpFile::parse liga cada nó ao pai).
 */
final class PasswordContext
{
    public const ARGUMENT = 'argument';
    public const ASSIGNMENT = 'assignment';
    public const ARRAY_ITEM = 'arrayItem';
    public const COMPARISON = 'comparison';
    public const CALL = 'call';

    /** @return array{context: string, name: string}|null */
    public static function of(FuncCall $call, ?Node $hashedData): ?array
    {
        $name = $hashedData === null ? null : self::passwordLeaf($hashedData);

        if ($name !== null) {
            return ['context' => self::ARGUMENT, 'name' => $name];
        }

        return self::resultContext($call);
    }

    /** Primeiro nome de senha encontrado na expressão (ou nas suas partes), ou null. */
    public static function passwordLeaf(Node $expression): ?string
    {
        $found = (new NodeFinder())->findFirst($expression, static fn (Node $node) => self::leafName($node) !== null);

        return $found === null ? null : self::leafName($found);
    }

    /** Nome de senha que este nó expressa, ou null. */
    private static function leafName(Node $node): ?string
    {
        $name = match (true) {
            $node instanceof Variable => is_string($node->name) ? $node->name : null,
            $node instanceof PropertyFetch, $node instanceof NullsafePropertyFetch, $node instanceof StaticPropertyFetch,
            $node instanceof ConstFetch, $node instanceof ClassConstFetch => ExpressionKey::of($node)['name'] ?? null,
            $node instanceof ArrayDimFetch => $node->dim instanceof String_ ? $node->dim->value : null,
            $node instanceof MethodCall, $node instanceof NullsafeMethodCall, $node instanceof StaticCall
                => $node->name instanceof Identifier ? $node->name->toString() : null,
            // $req->get('senha'), filter_input(INPUT_POST, 'password'): a chave literal passada a uma chamada
            $node instanceof String_ => self::isCallArgument($node) ? $node->value : null,
            default => null,
        };

        return $name !== null && strlen($name) <= 60 && SecretName::isPassword($name) ? $name : null;
    }

    private static function isCallArgument(Node $string): bool
    {
        $arg = PhpFile::parent($string);
        $call = $arg instanceof Arg ? PhpFile::parent($arg) : null;

        return $call instanceof FuncCall || $call instanceof MethodCall || $call instanceof NullsafeMethodCall
            || $call instanceof StaticCall;
    }

    /**
     * Sobe da chamada até o fim da expressão: se ela é o valor atribuído a um nome de senha, o valor de uma chave de
     * senha num array, um lado de uma comparação com algo de senha ou o argumento de uma função de nome de senha.
     *
     * @return array{context: string, name: string}|null
     */
    private static function resultContext(Node $call): ?array
    {
        $child = $call;

        for ($parent = PhpFile::parent($child); $parent !== null; $child = $parent, $parent = PhpFile::parent($child)) {
            if ($parent instanceof Stmt || $parent instanceof Closure || $parent instanceof ArrowFunction) {
                return null;
            }

            if ($parent instanceof Assign && $parent->expr === $child) {
                $name = self::targetName($parent->var);

                if ($name !== null) {
                    return ['context' => self::ASSIGNMENT, 'name' => $name];
                }
            }

            if ($parent instanceof ArrayItem && $parent->value === $child && $parent->key instanceof String_
                && SecretName::isPassword($parent->key->value) && strlen($parent->key->value) <= 60
            ) {
                return ['context' => self::ARRAY_ITEM, 'name' => $parent->key->value];
            }

            if ($parent instanceof Equal || $parent instanceof NotEqual || $parent instanceof Identical
                || $parent instanceof NotIdentical
            ) {
                $other = $parent->left === $child ? $parent->right : $parent->left;
                $name = self::passwordLeaf($other);

                if ($name !== null) {
                    return ['context' => self::COMPARISON, 'name' => $name];
                }
            }

            if ($child instanceof Arg) {
                $name = self::calledName($parent);

                if ($name !== null && SecretName::isPassword($name) && strlen($name) <= 60) {
                    return ['context' => self::CALL, 'name' => $name];
                }
            }
        }

        return null;
    }

    /** Nome de senha do alvo de uma atribuição ($senha, $this->password, $user['pwd']), ou null. */
    private static function targetName(Node $target): ?string
    {
        $name = ExpressionKey::of($target)['name'] ?? null;

        return $name !== null && strlen($name) <= 60 && SecretName::isPassword($name) ? $name : null;
    }

    /** Nome da função ou método chamado, se $call for uma chamada. */
    private static function calledName(Node $call): ?string
    {
        if ($call instanceof FuncCall && $call->name instanceof Name) {
            return $call->name->getLast();
        }

        if (($call instanceof MethodCall || $call instanceof NullsafeMethodCall || $call instanceof StaticCall)
            && $call->name instanceof Identifier
        ) {
            return $call->name->toString();
        }

        if ($call instanceof New_ && $call->class instanceof Name) {
            return $call->class->getLast();
        }

        return null;
    }
}
