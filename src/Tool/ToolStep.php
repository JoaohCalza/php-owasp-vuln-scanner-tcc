<?php

declare(strict_types=1);

namespace Tcc\Tool;

/**
 * Uma etapa do pipeline do Analyzer: a ferramenta de apoio (só executa e devolve a saída bruta) e o mapeador
 * próprio que interpreta essa saída.
 */
final readonly class ToolStep
{
    public function __construct(
        public ToolInterface $tool,
        public IssueMapperInterface $mapper,
    ) {
    }
}
