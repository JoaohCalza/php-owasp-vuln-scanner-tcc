<?php

declare(strict_types=1);

namespace Tcc\Tool;

/**
 * Contrato comum das ferramentas externas de APOIO (Psalm, PHPStan): executar sobre um projeto e
 * devolver a saída bruta. A interpretação e a classificação dos achados NÃO ficam aqui, e sim no algoritmo próprio.
 */
interface ToolInterface
{
    public function name(): string;

    public function version(): string;

    /**
     * Executa a ferramenta sobre o projeto e devolve os problemas reportados, já decodificados do JSON.
     *
     * @return list<array<string, mixed>>
     */
    public function run(string $projectDir): array;
}
