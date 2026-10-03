<?php

declare(strict_types=1);

namespace Tcc\Enum;

/**
 * Níveis de severidade de um achado: Crítica > Alta > Média > Baixa.
 * Contém a regra de ajuste "proteção parcial desce 1 nível" (downgrade).
 */
enum Severity: string
{
    case CRITICAL = 'CRITICA';
    case HIGH = 'ALTA';
    case MEDIUM = 'MEDIA';
    case LOW = 'BAIXA';

    /**
     * Regra de ajuste: proteção parcial entre source e sink desce 1 nível.
     */
    public function downgrade(): self
    {
        return match ($this) {
            self::CRITICAL => self::HIGH,
            self::HIGH => self::MEDIUM,
            self::MEDIUM, self::LOW => self::LOW,
        };
    }
}
