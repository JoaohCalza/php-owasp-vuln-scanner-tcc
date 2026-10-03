<?php

declare(strict_types=1);

namespace Tcc\Rule;

use Tcc\Finding;

/**
 * Contrato das regras PRÓPRIAS de detecção do algoritmo (não vêm do Psalm nem do PHPStan).
 * Cada regra analisa o projeto e devolve achados. Ex.: credenciais hardcoded, criptografia insegura.
 */
interface RuleInterface
{
    /**
     * @param string $projectDir raiz do projeto analisado
     * @return list<Finding>
     */
    public function apply(string $projectDir): array;
}
