<?php

declare(strict_types=1);

namespace Tcc\Tool;

use Tcc\DebugLog;
use Tcc\Finding;

/**
 * Contrato dos mapeadores: parte do ALGORITMO PRÓPRIO que interpreta a saída bruta de uma ferramenta de apoio e a
 * converte em achados (categoria, CWE, sink, origem, severidade, confiança, descrição e recomendação).
 * Cada ferramenta tem o seu mapeador (PsalmIssueMapper; o do PHPStan entra na tarefa 02).
 */
interface IssueMapperInterface
{
    /**
     * @param list<array<string, mixed>> $issues saída bruta da ferramenta (ToolInterface::run)
     * @param string $projectDir raiz do projeto analisado (caminho absoluto)
     * @param DebugLog $log onde registrar o que foi descartado e por quê
     * @return list<Finding>
     */
    public function map(array $issues, string $projectDir, DebugLog $log): array;
}
