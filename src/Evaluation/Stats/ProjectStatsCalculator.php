<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Stats;

use PhpParser\ErrorHandler\Collecting;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\NodeFinder;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use stdClass;
use Tcc\Evaluation\SizeBand;
use Tcc\ProjectFiles;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Calcula as métricas do projeto para o gabarito (bin/project-stats), sobre o MESMO conjunto de arquivos que o
 * algoritmo e a IA recebem (Tcc\ProjectFiles):
 * - arquivos: arquivos PHP (.php, .phtml, .inc);
 * - linhas: linhas desses arquivos (regra de ProjectFiles::countLines);
 * - profundidade_include: ver IncludeGraph, só com includes resolvíveis estaticamente;
 * - fluxos_entre_arquivos: itens do gabarito com "entre_arquivos": true;
 * - faixa: P/M/G pelas linhas (SizeBand).
 *
 * Um include é resolvível quando a expressão só usa literais, __DIR__, __FILE__, DIRECTORY_SEPARATOR, dirname() desses
 * valores e concatenação. Caminho relativo é procurado primeiro na pasta do arquivo que inclui e depois na raiz do
 * projeto; o destino precisa ser um arquivo PHP do conjunto analisado. O código só é lido pelo parser, nunca executado.
 */
final class ProjectStatsCalculator
{
    private readonly Parser $parser;

    public function __construct()
    {
        $this->parser = (new ParserFactory())->createForNewestSupportedVersion();
    }

    public function calculate(string $projectDir, ?int $crossFileFlows = null): ProjectStats
    {
        $root = rtrim(str_replace('\\', '/', $projectDir), '/');
        $files = ProjectFiles::list($root);
        $phpFiles = array_values(array_filter($files, ProjectFiles::isPhp(...)));
        $phpSet = array_fill_keys($phpFiles, true);
        $finder = new NodeFinder();
        $lines = 0;
        $edges = [];
        $resolved = [];
        $unresolved = [];
        $parseErrors = [];

        foreach ($phpFiles as $file) {
            $code = (string) file_get_contents("$root/$file");
            $lines += ProjectFiles::countLines($code);
            $edges[$file] = [];
            $errorHandler = new Collecting();
            $ast = $this->parser->parse($code, $errorHandler) ?? [];

            foreach ($errorHandler->getErrors() as $error) {
                $parseErrors[] = "$file: {$error->getMessage()}";
            }

            /** @var Expr\Include_ $include */
            foreach ($finder->findInstanceOf($ast, Expr\Include_::class) as $include) {
                $path = $this->evaluate($include->expr, $file);
                $target = $path === null ? null : $this->resolve($path, $file, $phpSet);

                if ($target === null) {
                    $unresolved[] = ['arquivo' => $file, 'linha' => $include->getStartLine()];

                    continue;
                }

                $resolved[] = ['arquivo' => $file, 'linha' => $include->getStartLine(), 'destino' => $target];
                $edges[$file][] = $target;
            }
        }

        return new ProjectStats(
            count($phpFiles),
            $lines,
            $crossFileFlows,
            IncludeGraph::maxDepth($edges),
            SizeBand::fromLines($lines),
            count($files) - count($phpFiles),
            $resolved,
            $unresolved,
            $parseErrors,
        );
    }

    /** Nº de itens com "entre_arquivos": true num gabarito decodificado com json_decode(..., false). */
    public static function countCrossFileFlows(stdClass $groundTruth): int
    {
        $items = $groundTruth->vulnerabilidades ?? [];

        if (!is_array($items)) {
            return 0;
        }

        return count(array_filter(
            $items,
            fn (mixed $item) => $item instanceof stdClass && ($item->entre_arquivos ?? null) === true,
        ));
    }

    /** Valor do caminho incluído, ou null se não for resolvível estaticamente. "/..." = relativo à raiz do projeto. */
    private function evaluate(Expr $expr, string $file): ?string
    {
        if ($expr instanceof Scalar\String_) {
            return $expr->value;
        }

        if ($expr instanceof Scalar\MagicConst\Dir) {
            return '/' . self::directoryOf($file);
        }

        if ($expr instanceof Scalar\MagicConst\File) {
            return '/' . $file;
        }

        if ($expr instanceof Expr\ConstFetch && strtoupper($expr->name->toString()) === 'DIRECTORY_SEPARATOR') {
            return '/';
        }

        if ($expr instanceof Expr\BinaryOp\Concat) {
            $left = $this->evaluate($expr->left, $file);
            $right = $left === null ? null : $this->evaluate($expr->right, $file);

            return $right === null ? null : $left . $right;
        }

        if ($expr instanceof Expr\FuncCall && $expr->name instanceof Name
            && strtolower($expr->name->toString()) === 'dirname') {
            return $this->evaluateDirname($expr, $file);
        }

        return null;
    }

    private function evaluateDirname(Expr\FuncCall $call, string $file): ?string
    {
        if ($call->isFirstClassCallable()) {
            return null;
        }

        $args = $call->getArgs();

        if ($args === [] || count($args) > 2) {
            return null;
        }

        foreach ($args as $arg) {
            if ($arg->unpack || $arg->name !== null) {
                return null;
            }
        }

        $path = $this->evaluate($args[0]->value, $file);
        $levels = 1;

        if (isset($args[1])) {
            if (!$args[1]->value instanceof Scalar\Int_) {
                return null;
            }

            $levels = $args[1]->value->value;
        }

        if ($path === null || $levels < 1) {
            return null;
        }

        for ($i = 0; $i < $levels; $i++) {
            $path = self::parentOf($path);
        }

        return $path;
    }

    /** @param array<string, true> $phpFiles */
    private function resolve(string $path, string $from, array $phpFiles): ?string
    {
        $path = str_replace('\\', '/', $path);

        if (str_starts_with($path, '/')) {
            return self::lookup($path, '', $phpFiles);
        }

        return self::lookup($path, self::directoryOf($from), $phpFiles) ?? self::lookup($path, '', $phpFiles);
    }

    /** @param array<string, true> $phpFiles */
    private static function lookup(string $path, string $base, array $phpFiles): ?string
    {
        $segments = [];

        foreach (explode('/', "$base/$path") as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                if ($segments === []) {
                    return null; // sairia da raiz do projeto
                }

                array_pop($segments);

                continue;
            }

            $segments[] = $segment;
        }

        $candidate = implode('/', $segments);

        return isset($phpFiles[$candidate]) ? $candidate : null;
    }

    private static function directoryOf(string $file): string
    {
        $position = strrpos($file, '/');

        return $position === false ? '' : substr($file, 0, $position);
    }

    /** dirname() sobre os caminhos virtuais ("/" = raiz do projeto). */
    private static function parentOf(string $path): string
    {
        $trimmed = rtrim($path, '/');

        if ($trimmed === '') {
            return '/';
        }

        $position = strrpos($trimmed, '/');

        return match (true) {
            $position === false => '.',
            $position === 0 => '/',
            default => substr($trimmed, 0, $position),
        };
    }
}
