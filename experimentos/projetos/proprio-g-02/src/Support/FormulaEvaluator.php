<?php

declare(strict_types=1);

namespace Clinica\Support;

use ParseError;
use RuntimeException;

final class FormulaEvaluator
{
    private array $variables = [];

    public function with(array $variables): self
    {
        $clone = clone $this;
        foreach ($variables as $name => $value) {
            $clone->variables[(string) $name] = (float) $value;
        }

        return $clone;
    }

    public function evaluate(string $expression): float
    {
        $prepared = $this->substitute($expression);

        try {
            $result = eval('return ' . $prepared . ';');
        } catch (ParseError $error) {
            throw new RuntimeException('Fórmula inválida: ' . $error->getMessage());
        }

        if (!is_numeric($result)) {
            throw new RuntimeException('A fórmula não produziu um valor numérico.');
        }

        return round((float) $result, 2);
    }

    public function variablesIn(string $expression): array
    {
        preg_match_all('/\{([a-z_]+)\}/', $expression, $matches);

        return array_values(array_unique($matches[1]));
    }

    private function substitute(string $expression): string
    {
        return (string) preg_replace_callback('/\{([a-z_]+)\}/', function (array $match): string {
            if (!array_key_exists($match[1], $this->variables)) {
                throw new RuntimeException('Variável desconhecida na fórmula: ' . $match[1]);
            }

            return (string) $this->variables[$match[1]];
        }, $expression);
    }
}
