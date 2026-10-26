<?php

declare(strict_types=1);

namespace Tcc\Enum;

/**
 * Quem detectou o achado: uma ferramenta de apoio (Psalm, PHPStan) ou uma regra própria do algoritmo.
 * Aparece no relatório e no banco, mas NÃO faz parte do JSON de saída (docs/formato-saida.md),
 * que é comum ao algoritmo e à IA.
 */
enum Detector: string
{
    case PSALM = 'PSALM';
    case PHPSTAN = 'PHPSTAN';
    case OWN_RULE = 'REGRA_PROPRIA';
}
