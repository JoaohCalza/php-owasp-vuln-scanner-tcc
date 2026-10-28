<?php

declare(strict_types=1);

namespace Tcc\PhpStan\Rule;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use Tcc\PhpStan\FileFactsProvider;

/**
 * REGRA PRÓPRIA do TCC, executada pelo motor do PHPStan (PHPStan\Rules\Rule): credenciais hardcoded em arquivos .php,
 * na parte que não depende de tipos (categoria 7, docs/escopo-vulnerabilidades.md): literal com nome de segredo e
 * literal em formato conhecido. O PHPStan entrega o arquivo inteiro de uma vez (FileNode, antes de qualquer outro nó);
 * a leitura em si é do SourceScanner.
 *
 * @implements Rule<FileNode>
 */
final class HardcodedLiteralRule implements Rule
{
    use ReportsOccurrences;

    public function __construct(private readonly FileFactsProvider $facts)
    {
    }

    public function getNodeType(): string
    {
        return FileNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        return $this->errors($this->facts->forFile($scope->getFile())->occurrences);
    }
}
