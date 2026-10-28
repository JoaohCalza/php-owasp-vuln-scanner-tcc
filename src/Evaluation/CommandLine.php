<?php

declare(strict_types=1);

namespace Tcc\Evaluation;

use InvalidArgumentException;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Leitura simples dos argumentos dos comandos bin/ dos experimentos: "--opcao valor", "--opcao=valor" e flags.
 */
final class CommandLine
{
    /**
     * @param list<string> $arguments argumentos sem o nome do script
     * @param list<string> $valueOptions opções que recebem valor (sem "--")
     * @param list<string> $flags opções sem valor (sem "--")
     * @return array{0: array<string, string|true>, 1: list<string>} [opções, argumentos posicionais]
     * @throws InvalidArgumentException opção desconhecida, repetida ou sem valor
     */
    public static function parse(array $arguments, array $valueOptions, array $flags = []): array
    {
        $options = [];
        $positional = [];

        for ($i = 0; $i < count($arguments); $i++) {
            $argument = $arguments[$i];

            if (!str_starts_with($argument, '--')) {
                $positional[] = $argument;

                continue;
            }

            [$name, $value] = array_pad(explode('=', substr($argument, 2), 2), 2, null);

            if (isset($options[$name])) {
                throw new InvalidArgumentException("Opção repetida: --$name");
            }

            if (in_array($name, $flags, true) && $value === null) {
                $options[$name] = true;
            } elseif (in_array($name, $valueOptions, true)) {
                $value ??= $arguments[++$i] ?? null;

                if ($value === null || $value === '') {
                    throw new InvalidArgumentException("A opção --$name precisa de um valor");
                }

                $options[$name] = $value;
            } else {
                throw new InvalidArgumentException("Opção desconhecida: $argument");
            }
        }

        return [$options, $positional];
    }

    /**
     * Lista separada por vírgulas (ex.: "--projetos a,b"). null quando a opção não foi usada.
     *
     * @param array<string, string|true> $options
     * @return list<string>|null
     */
    public static function list(array $options, string $name): ?array
    {
        if (!isset($options[$name]) || !is_string($options[$name])) {
            return null;
        }

        return array_values(array_filter(array_map('trim', explode(',', $options[$name])), fn ($v) => $v !== ''));
    }
}
