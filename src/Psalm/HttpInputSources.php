<?php

declare(strict_types=1);

namespace Tcc\Psalm;

use Closure;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\PrettyPrinter\Standard;
use Psalm\CodeLocation;
use Psalm\Internal\Analyzer\StatementsAnalyzer;
use Psalm\Internal\Codebase\TaintFlowGraph;
use Psalm\Internal\DataFlow\TaintSource;
use Psalm\Plugin\EventHandler\AfterExpressionAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterExpressionAnalysisEvent;
use Psalm\Type;
use Psalm\Type\TaintKind;
use Psalm\Type\TaintKindGroup;
use Psalm\Type\Union;

/**
 * REGRA PRÓPRIA executada pelo motor do Psalm: sources HTTP do escopo (docs/escopo-vulnerabilidades.md, "Decisões
 * gerais") que o Psalm 6.20.1 não trata como entrada do usuário. O Psalm já marca $_GET, $_POST, $_COOKIE e
 * $_REQUEST; aqui entram:
 *   - $_SERVER só nas chaves controláveis pelo cliente: HTTP_* (cabeçalhos), REQUEST_URI, QUERY_STRING, PHP_SELF e
 *     PATH_INFO. As demais (DOCUMENT_ROOT, REMOTE_ADDR, SCRIPT_FILENAME...) NÃO são source;
 *   - $_FILES[...]['name'], ['type'] e ['full_path'] (enviados pelo cliente). tmp_name, size e error são gerados pelo
 *     servidor e NÃO são source;
 *   - file_get_contents('php://input') (corpo da requisição);
 *   - getallheaders() e o apelido apache_request_headers();
 *   - filter_input() (decisão 3 de 27/10/2026), como a superglobal que ele lê: INPUT_GET, INPUT_POST e INPUT_COOKIE
 *     sempre; INPUT_SERVER só nas chaves controláveis; INPUT_ENV nunca (como $_ENV). Sem filtro, com FILTER_DEFAULT ou
 *     com FILTER_UNSAFE_RAW o dado é bruto; com outro filtro vale a mesma regra do stub de filter_var
 *     (config/psalm/stubs/protections.phpstub): validação numérica/booleana e FILTER_SANITIZE_NUMBER_* neutralizam
 *     (não há source), os demais FILTER_SANITIZE_* removem só "html" (proteção parcial de XSS).
 *
 * A chave, o tipo de entrada e o filtro precisam ser literais ou constantes (ex.: $_SERVER['HTTP_HOST'],
 * filter_input(INPUT_GET, 'q', FILTER_SANITIZE_SPECIAL_CHARS)). getenv(), $argv e $_ENV continuam fora (escopo). O nó
 * de origem recebe o local da expressão, então a "origem" do achado aponta para a linha onde o dado entra no programa.
 */
final class HttpInputSources implements AfterExpressionAnalysisInterface
{
    /** Chaves de $_SERVER controláveis pelo cliente, além de qualquer HTTP_*. */
    public const SERVER_KEYS = ['REQUEST_URI', 'QUERY_STRING', 'PHP_SELF', 'PATH_INFO'];

    /** Campos de cada arquivo em $_FILES que vêm do cliente. */
    public const FILES_KEYS = ['name', 'type', 'full_path'];

    /** Funções que devolvem os cabeçalhos da requisição. */
    public const HEADER_FUNCTIONS = ['getallheaders', 'apache_request_headers'];

    /**
     * Filtros que neutralizam o dado: FILTER_VALIDATE_INT (257), BOOLEAN (258), FLOAT (259),
     * FILTER_SANITIZE_NUMBER_INT (519) e NUMBER_FLOAT (520). Mesma regra do stub de filter_var.
     */
    public const NEUTRALIZING_FILTERS = [257, 258, 259, 519, 520];

    /**
     * Filtros que só removem "html" (proteção parcial de XSS): FILTER_SANITIZE_STRING/STRIPPED (513), ENCODED (514),
     * SPECIAL_CHARS (515), EMAIL (517), URL (518), FULL_SPECIAL_CHARS (522) e ADD_SLASHES (523).
     */
    public const HTML_ONLY_FILTERS = [513, 514, 515, 517, 518, 522, 523];

    /** Tipos de entrada de filter_input() que equivalem a $_GET, $_POST e $_COOKIE. */
    private const HTTP_INPUT_TYPES = [0, 1, 2];

    private const INPUT_SERVER = 5;

    /**
     * Valores das constantes usadas em filter_input(), para quando o Psalm não informar o valor. A tabela fixa evita
     * chamar constant() (FILTER_SANITIZE_STRING é obsoleta e emitiria aviso); os valores são os do PHP.
     */
    public const CONSTANTS = [
        'INPUT_POST' => 0,
        'INPUT_GET' => 1,
        'INPUT_COOKIE' => 2,
        'INPUT_ENV' => 4,
        'INPUT_SERVER' => 5,
        'FILTER_VALIDATE_INT' => 257,
        'FILTER_VALIDATE_BOOL' => 258,
        'FILTER_VALIDATE_BOOLEAN' => 258,
        'FILTER_VALIDATE_FLOAT' => 259,
        'FILTER_SANITIZE_STRING' => 513,
        'FILTER_SANITIZE_STRIPPED' => 513,
        'FILTER_SANITIZE_ENCODED' => 514,
        'FILTER_SANITIZE_SPECIAL_CHARS' => 515,
        'FILTER_DEFAULT' => 516,
        'FILTER_UNSAFE_RAW' => 516,
        'FILTER_SANITIZE_EMAIL' => 517,
        'FILTER_SANITIZE_URL' => 518,
        'FILTER_SANITIZE_NUMBER_INT' => 519,
        'FILTER_SANITIZE_NUMBER_FLOAT' => 520,
        'FILTER_SANITIZE_FULL_SPECIAL_CHARS' => 522,
        'FILTER_SANITIZE_ADD_SLASHES' => 523,
    ];

    public static function afterExpressionAnalysis(AfterExpressionAnalysisEvent $event): ?bool
    {
        $expr = $event->getExpr();
        $statements = $event->getStatementsSource();

        if (!$statements instanceof StatementsAnalyzer || !$statements->data_flow_graph instanceof TaintFlowGraph) {
            return null;
        }

        $types = $statements->getNodeTypeProvider();
        $taints = self::taints($expr, fn (Expr $e): ?Union => $types->getType($e));

        if ($taints === null) {
            return null;
        }

        $location = new CodeLocation($statements, $expr);
        $label = (new Standard())->prettyPrintExpr($expr);

        // Mesmo formato de id dos sources do próprio Psalm: o local entra no id para cada acesso ser um nó separado.
        $source = new TaintSource(
            $label . ':' . $location->file_name . ':' . $location->raw_file_start,
            $label,
            $location,
            null,
            $taints,
        );
        $statements->data_flow_graph->addSource($source);

        $type = $types->getType($expr) ?? Type::getMixed();
        $types->setType($expr, $type->addParentNodes([$source->id => $source]));

        return null;
    }

    /** A expressão lê uma entrada HTTP do escopo (e o dado chega sujo)? */
    public static function isHttpInput(Expr $expr): bool
    {
        return self::taints($expr) !== null;
    }

    /**
     * Tipos de taint do dado lido pela expressão, ou null se ela não for source do escopo (ou se o filtro do
     * filter_input neutralizar o dado).
     *
     * @param (Closure(Expr): ?Union)|null $typeOf tipo inferido pelo Psalm (resolve constantes como INPUT_GET)
     * @return list<string>|null
     */
    public static function taints(Expr $expr, ?Closure $typeOf = null): ?array
    {
        if ($expr instanceof ArrayDimFetch) {
            return self::isControllableServerKey($expr) || self::isClientFileField($expr) ? TaintKindGroup::ALL_INPUT : null;
        }

        if (!$expr instanceof FuncCall || !$expr->name instanceof Name || $expr->isFirstClassCallable()) {
            return null;
        }

        $function = strtolower($expr->name->toString());
        $args = $expr->getArgs();

        if (in_array($function, self::HEADER_FUNCTIONS, true)) {
            return TaintKindGroup::ALL_INPUT;
        }

        if ($function === 'filter_input') {
            return self::filterInputTaints($args, $typeOf);
        }

        $firstArg = self::argument($args, 0, 'filename');

        return $function === 'file_get_contents'
            && $firstArg instanceof String_
            && strtolower($firstArg->value) === 'php://input'
            ? TaintKindGroup::ALL_INPUT
            : null;
    }

    /**
     * filter_input(tipo, nome, filtro): source como a superglobal que ele lê, com a regra do filtro.
     *
     * @param list<Arg> $args
     * @param (Closure(Expr): ?Union)|null $typeOf
     * @return list<string>|null
     */
    private static function filterInputTaints(array $args, ?Closure $typeOf): ?array
    {
        $typeArg = self::argument($args, 0, 'type');
        $nameArg = self::argument($args, 1, 'var_name');
        $filterArg = self::argument($args, 2, 'filter');
        $inputType = $typeArg === null ? null : self::intValue($typeArg, $typeOf);

        $readsHttpInput = in_array($inputType, self::HTTP_INPUT_TYPES, true)
            || ($inputType === self::INPUT_SERVER
                && $nameArg instanceof String_
                && self::isControllableServerKeyName($nameArg->value));

        if (!$readsHttpInput) {
            return null; // INPUT_ENV (como $_ENV e getenv), chave de $_SERVER não controlável ou tipo desconhecido
        }

        $filter = $filterArg === null ? null : self::intValue($filterArg, $typeOf);

        if ($filter !== null && in_array($filter, self::NEUTRALIZING_FILTERS, true)) {
            return null;
        }

        if ($filter !== null && in_array($filter, self::HTML_ONLY_FILTERS, true)) {
            return array_values(array_diff(TaintKindGroup::ALL_INPUT, [TaintKind::INPUT_HTML]));
        }

        // Sem filtro, FILTER_DEFAULT/UNSAFE_RAW, filtro que não limpa (ex.: FILTER_VALIDATE_EMAIL) ou desconhecido
        return TaintKindGroup::ALL_INPUT;
    }

    /** $_SERVER['HTTP_*'], $_SERVER['REQUEST_URI'] etc. */
    private static function isControllableServerKey(ArrayDimFetch $expr): bool
    {
        return self::isSuperglobal($expr->var, '_SERVER')
            && $expr->dim instanceof String_
            && self::isControllableServerKeyName($expr->dim->value);
    }

    private static function isControllableServerKeyName(string $key): bool
    {
        return str_starts_with($key, 'HTTP_') || in_array($key, self::SERVER_KEYS, true);
    }

    /** $_FILES[<qualquer>]['name' | 'type' | 'full_path']. */
    private static function isClientFileField(ArrayDimFetch $expr): bool
    {
        return $expr->dim instanceof String_
            && in_array($expr->dim->value, self::FILES_KEYS, true)
            && $expr->var instanceof ArrayDimFetch
            && self::isSuperglobal($expr->var->var, '_FILES');
    }

    private static function isSuperglobal(Expr $expr, string $name): bool
    {
        return $expr instanceof Variable && $expr->name === $name;
    }

    /**
     * Argumento pela posição ou pelo nome (argumentos nomeados do PHP 8).
     *
     * @param list<Arg> $args
     */
    private static function argument(array $args, int $position, string $name): ?Expr
    {
        foreach ($args as $index => $arg) {
            if ($arg->name !== null ? $arg->name->toString() === $name : $index === $position) {
                return $arg->value;
            }
        }

        return null;
    }

    /**
     * Valor inteiro de um argumento: o literal que o Psalm inferiu ou, sem ele, um número ou uma constante conhecida.
     *
     * @param (Closure(Expr): ?Union)|null $typeOf
     */
    private static function intValue(Expr $expr, ?Closure $typeOf): ?int
    {
        $type = $typeOf === null ? null : $typeOf($expr);

        if ($type instanceof Union && $type->isSingleIntLiteral()) {
            return $type->getSingleIntLiteral()->value;
        }

        if ($expr instanceof Int_) {
            return $expr->value;
        }

        return $expr instanceof ConstFetch ? (self::CONSTANTS[$expr->name->toString()] ?? null) : null;
    }
}
