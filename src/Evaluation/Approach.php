<?php

declare(strict_types=1);

namespace Tcc\Evaluation;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Uma abordagem avaliada: o algoritmo (uma execução, determinístico) ou a IA com um modelo (várias execuções).
 */
final readonly class Approach
{
    public const ALGORITHM = 'ALGORITMO';
    public const AI = 'IA';

    private function __construct(
        public string $name,
        public ?string $model,
    ) {
    }

    public static function algorithm(): self
    {
        return new self(self::ALGORITHM, null);
    }

    public static function ai(string $model): self
    {
        return new self(self::AI, $model);
    }

    public function isAi(): bool
    {
        return $this->name === self::AI;
    }

    /** Identificador único (ex.: "ALGORITMO", "IA:claude-opus-5-5"). */
    public function key(): string
    {
        return $this->model === null ? $this->name : "$this->name:$this->model";
    }

    /** Nome para as tabelas do resumo (ex.: "Algoritmo", "IA (claude-opus-5-5)"). */
    public function label(): string
    {
        return $this->model === null ? 'Algoritmo' : "IA ($this->model)";
    }
}
