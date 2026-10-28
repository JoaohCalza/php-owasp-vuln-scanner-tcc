<?php

declare(strict_types=1);

namespace Tcc\Psalm;

use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use Psalm\CodeLocation;
use Psalm\Codebase;
use Psalm\Internal\Analyzer\StatementsAnalyzer;
use Psalm\Internal\Codebase\TaintFlowGraph;
use Psalm\Internal\DataFlow\DataFlowNode;
use Psalm\Plugin\EventHandler\AfterExpressionAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterExpressionAnalysisEvent;
use Psalm\Type;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Union;

/**
 * REGRA PRÓPRIA executada pelo motor do Psalm: proteção parcial de SQL Injection em $mysqli->real_escape_string() e
 * $mysqli->escape_string() (forma orientada a objetos de mysqli_real_escape_string, tratada no stub
 * config/psalm/stubs/protections.phpstub).
 *
 * O stub do próprio Psalm trata esses métodos como sanitizer completo de SQL, e isso não dá para desfazer por stub
 * (métodos redeclarados acumulam os escapes anteriores). Então este plugin cria um caminho paralelo no grafo: o dado
 * que entra no método segue até o retorno, com o marcador TaintPlugin::PARTIAL_PROTECTION_TAINT, por um nó com o
 * rótulo "mysqli::real_escape_string". O PsalmIssueMapper reconhece esse rótulo no taint_trace e desce a severidade.
 * Para os outros tipos (html, shell...) o caminho do Psalm já deixava o dado passar, como deve ser.
 *
 * Só vale quando o Psalm sabe que o objeto é mysqli. Com tipo desconhecido, o Psalm também não vê o sink
 * ($db->query(...)), e o fluxo inteiro fica como limitação (docs/arquitetura.md).
 */
final class MysqliEscapeFlows implements AfterExpressionAnalysisInterface
{
    public const METHODS = ['real_escape_string', 'escape_string'];

    public static function afterExpressionAnalysis(AfterExpressionAnalysisEvent $event): ?bool
    {
        $expr = $event->getExpr();
        $statements = $event->getStatementsSource();

        if (!$expr instanceof MethodCall
            || !$expr->name instanceof Identifier
            || !in_array(strtolower($expr->name->name), self::METHODS, true)
            || $expr->isFirstClassCallable()
            || !$statements instanceof StatementsAnalyzer
            || !$statements->data_flow_graph instanceof TaintFlowGraph
        ) {
            return null;
        }

        $types = $statements->getNodeTypeProvider();
        $objectType = $types->getType($expr->var);
        $argument = $expr->getArgs()[0]->value ?? null;
        $argumentType = $argument === null ? null : $types->getType($argument);

        if ($objectType === null
            || !self::isMysqli($objectType, $event->getCodebase())
            || $argumentType === null
            || $argumentType->parent_nodes === []
        ) {
            return null;
        }

        $graph = $statements->data_flow_graph;
        $node = DataFlowNode::getForAssignment(
            'mysqli::' . strtolower($expr->name->name),
            new CodeLocation($statements, $expr),
        );
        $graph->addNode($node);

        foreach ($argumentType->parent_nodes as $parent) {
            $graph->addPath($parent, $node, 'tcc-protecao-parcial', [TaintPlugin::PARTIAL_PROTECTION_TAINT], []);
        }

        $callType = $types->getType($expr) ?? Type::getString();
        $types->setType($expr, $callType->addParentNodes([$node->id => $node]));

        return null;
    }

    private static function isMysqli(Union $type, Codebase $codebase): bool
    {
        foreach ($type->getAtomicTypes() as $atomic) {
            if (!$atomic instanceof TNamedObject) {
                continue;
            }

            if (strtolower($atomic->value) === 'mysqli'
                || ($codebase->classOrInterfaceExists($atomic->value)
                    && $codebase->classExtendsOrImplements($atomic->value, 'mysqli'))
            ) {
                return true;
            }
        }

        return false;
    }
}
