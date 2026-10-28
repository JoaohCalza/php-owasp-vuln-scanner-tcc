<?php

declare(strict_types=1);

namespace Tcc\Ast;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;

/**
 * Leitura dos argumentos e do nome de uma chamada de função, para as regras das categorias 7 e 8.
 */
final class Arguments
{
    /**
     * O argumento de um parâmetro, pelo nome (argumento nomeado, ex.: password: 'x') ou pela posição. Devolve null
     * se ele não foi passado ou se a posição não pode ser conhecida (spread "...$args" antes dele).
     *
     * @param array<array-key, mixed> $args $call->args (Arg ou VariadicPlaceholder)
     * @param list<string> $parameters nomes dos parâmetros da função, em minúsculas e na ordem da assinatura
     */
    public static function find(array $args, array $parameters, string $name): ?Arg
    {
        foreach ($args as $arg) {
            if ($arg instanceof Arg && $arg->name !== null && strtolower($arg->name->toString()) === $name) {
                return $arg;
            }
        }

        $position = array_search($name, $parameters, true);

        if ($position === false) {
            return null;
        }

        $index = 0;

        foreach ($args as $arg) {
            if (!$arg instanceof Arg) {
                return null; // first-class callable: strlen(...)
            }

            if ($arg->name !== null) {
                continue;
            }

            if ($arg->unpack) {
                return null;
            }

            if ($index === $position) {
                return $arg;
            }

            $index++;
        }

        return null;
    }

    /**
     * Os argumentos podem ser lidos por posição e nome? Falso com spread (`f(...$args)`) ou first-class callable
     * (`f(...)`): nesses casos "o argumento não foi passado" e "não sei qual é" são coisas diferentes.
     *
     * @param array<array-key, mixed> $args
     */
    public static function isAnalyzable(array $args): bool
    {
        foreach ($args as $arg) {
            if (!$arg instanceof Arg || $arg->unpack) {
                return false;
            }
        }

        return true;
    }

    /**
     * Nome (em minúsculas) da função chamada, se for uma função global: `md5(...)` ou `\md5(...)`. Funções de
     * namespace (`Foo\md5`) e chamadas dinâmicas (`$f()`) devolvem null.
     */
    public static function functionName(FuncCall $call): ?string
    {
        return $call->name instanceof Name ? self::globalName($call->name) : null;
    }

    /** Nome (em minúsculas) de um Name sem namespace (`md5` ou `\md5`); null se tiver namespace. */
    public static function globalName(Name $name): ?string
    {
        $parts = $name->getParts();

        return count($parts) === 1 && !$name->isRelative() ? strtolower($parts[0]) : null;
    }
}
