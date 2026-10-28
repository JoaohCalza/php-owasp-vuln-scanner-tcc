<?php

declare(strict_types=1);

namespace Tcc\Ast;

use PhpParser\ErrorHandler\Collecting;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\ParentConnectingVisitor;
use PhpParser\ParserFactory;
use PhpParser\PhpVersion;

/**
 * Um arquivo PHP do projeto analisado, lido como AST (nikic/php-parser) pelas regras próprias do pós-processamento.
 * O arquivo só é lido e interpretado como árvore: nunca é executado.
 *
 * Cada nó recebe o atributo "parent" (ParentConnectingVisitor), para subir da expressão do sink até a chamada,
 * o if ou a função que a contém.
 */
final class PhpFile
{
    /** Mesma versão do config/psalm.xml, para as posições baterem com as do Psalm. */
    public const PHP_VERSION = '8.3';

    /** @param list<Node\Stmt> $statements */
    private function __construct(public readonly array $statements)
    {
    }

    public static function load(string $path): ?self
    {
        $code = is_file($path) ? file_get_contents($path) : false;

        return $code === false ? null : self::parse($code);
    }

    /** Lê o código com recuperação de erros: um erro de sintaxe não impede o uso do resto do arquivo. */
    public static function parse(string $code): ?self
    {
        $parser = (new ParserFactory())->createForVersion(PhpVersion::fromString(self::PHP_VERSION));
        $statements = $parser->parse($code, new Collecting());

        if ($statements === null) {
            return null;
        }

        (new NodeTraverser(new ParentConnectingVisitor()))->traverse($statements);

        return new self(array_values($statements));
    }

    /**
     * Nó mais interno que ocupa exatamente os bytes [$start, $end) do arquivo ($end exclusivo, como os campos
     * "from" e "to" dos issues do Psalm).
     */
    public function nodeAt(int $start, int $end): ?Node
    {
        $matches = (new NodeFinder())->find(
            $this->statements,
            fn (Node $node) => $node->getStartFilePos() === $start && $node->getEndFilePos() === $end - 1,
        );

        // O NodeFinder percorre em pré-ordem: o último encontrado é o mais interno
        return $matches === [] ? null : $matches[array_key_last($matches)];
    }

    public static function parent(Node $node): ?Node
    {
        $parent = $node->getAttribute('parent');

        return $parent instanceof Node ? $parent : null;
    }

    /**
     * Lista de comandos que contém $statement (corpo da função, do if, do laço... ou o arquivo), ou null se ele não
     * estiver numa lista de comandos.
     *
     * @return list<Node\Stmt>|null
     */
    public function statementList(Node\Stmt $statement): ?array
    {
        $parent = self::parent($statement);
        $list = $parent === null ? $this->statements : (property_exists($parent, 'stmts') ? $parent->stmts : null);

        if (!is_array($list)) {
            return null;
        }

        foreach ($list as $item) {
            if ($item === $statement) {
                return array_values($list);
            }
        }

        return null;
    }
}
