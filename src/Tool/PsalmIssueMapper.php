<?php

declare(strict_types=1);

namespace Tcc\Tool;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Eval_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Include_;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\ShellExec;
use PhpParser\Node\Name;
use Tcc\Ast\PhpFile;
use Tcc\DebugLog;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\Detector;
use Tcc\Finding;
use Tcc\Location;
use Tcc\Recommendation;
use Tcc\Rule\RealpathPrefixGuard;

/**
 * ALGORITMO PRÓPRIO: converte os issues de taint do Psalm (saída bruta do PsalmRunner) em achados no formato de
 * docs/formato-saida.md, aplicando as regras do escopo (docs/escopo-vulnerabilidades.md):
 *
 * 1. Classificação: tipo do issue -> categoria e CWE (ISSUE_TYPES). Tipos fora do escopo (TaintedHeader,
 *    TaintedSSRF, TaintedUnserialize...) são descartados e contados no log de depuração.
 * 2. Sinks fora do escopo que o Psalm conhece (links simbólicos, reflexão e instanciação de classe pelo nome,
 *    print_r/var_export com $return = true, que não imprimem) são descartados.
 * 3. Sanitizer que o Psalm não entende: realpath + verificação de prefixo em Path Traversal (RealpathPrefixGuard).
 * 4. Um achado por sink (categoria + arquivo + linha). Os issues do mesmo sink são agrupados: TaintedHtml e
 *    TaintedTextWithQuotes viram um único XSS, e vários caminhos até o mesmo sink viram um achado só.
 * 5. Severidade: a base da categoria, descendo 1 nível se TODOS os caminhos até o sink passam por uma proteção
 *    parcial (PARTIAL_PROTECTIONS; no XSS, quando só sobra TaintedTextWithQuotes, ver protections.phpstub).
 *    Confiança ALTA (taint confirmado). Fluxo entre arquivos não muda a severidade.
 * 6. include com dado sujo é sempre File Inclusion: um Path Traversal na mesma linha de um File Inclusion some.
 * 7. Sink, origem e descrição: o sink é o local do issue; a origem é o primeiro nó do taint_trace dentro do projeto;
 *    a descrição é gerada aqui, em português (não é a mensagem do Psalm).
 */
final class PsalmIssueMapper implements IssueMapperInterface
{
    /** Tipos de issue do Psalm dentro do escopo => [categoria, CWE]. */
    public const ISSUE_TYPES = [
        'TaintedSql' => [Category::SQL_INJECTION, 89],
        'TaintedHtml' => [Category::XSS, 79],
        'TaintedTextWithQuotes' => [Category::XSS, 79],
        'TaintedShell' => [Category::COMMAND_INJECTION, 78],
        'TaintedEval' => [Category::CODE_INJECTION, 95],
        'TaintedCallable' => [Category::CODE_INJECTION, 94],
        'TaintedInclude' => [Category::FILE_INCLUSION, 98],
        'TaintedFile' => [Category::PATH_TRAVERSAL, 22],
    ];

    /**
     * Proteções parciais do escopo, pelo nome que aparece no taint_trace (em minúsculas). Os stubs e o plugin do
     * Psalm deixam o dado passar por elas para que o achado seja reportado com severidade -1.
     */
    public const PARTIAL_PROTECTIONS = [
        'SQL_INJECTION' => [
            'mysqli_real_escape_string',
            'mysqli_escape_string',
            'mysqli::real_escape_string',
            'mysqli::escape_string',
            'pdo::quote',
            'addslashes',
        ],
        'XSS' => ['strip_tags', 'filter_var'],
        'COMMAND_INJECTION' => ['escapeshellcmd'],
        'FILE_INCLUSION' => ['basename'],
    ];

    /** Sinks do Psalm cujo uso fica fora do escopo => motivo (vai para o log de depuração). */
    public const OUT_OF_SCOPE_SINKS = [
        'link' => 'link simbólico (CWE-59/61, fora do escopo)',
        'symlink' => 'link simbólico (CWE-59/61, fora do escopo)',
        'reflectionclass::__construct' => 'reflexão insegura (CWE-470, fora do escopo)',
        'reflectionfunction::__construct' => 'reflexão insegura (CWE-470, fora do escopo)',
        'pdostatement::fetchobject' => 'instanciação de classe pelo nome (CWE-470, fora do escopo)',
        'mysqli_result::fetch_object' => 'instanciação de classe pelo nome (CWE-470, fora do escopo)',
        'mysqli_fetch_object' => 'instanciação de classe pelo nome (CWE-470, fora do escopo)',
    ];

    /** Funções de saída que, com o 2º argumento true, devolvem o texto em vez de imprimi-lo. */
    private const RETURN_MODE_OUTPUT = ['print_r', 'var_export'];

    /** Destino na descrição ("... chega <destino>") quando nem o taint_trace nem a AST dizem qual é o sink. */
    private const DEFAULT_SINK_PHRASES = [
        'TaintedSql' => 'a uma consulta SQL',
        'TaintedHtml' => 'à saída HTML',
        'TaintedTextWithQuotes' => 'à saída HTML',
        'TaintedShell' => 'a um comando do sistema',
        'TaintedEval' => 'a eval',
        'TaintedCallable' => 'a uma chamada dinâmica de função',
        'TaintedInclude' => 'a include',
        'TaintedFile' => 'a uma função de arquivo',
    ];

    private const BACKTICK = 'ao operador crase';
    private const DYNAMIC_CALL = 'a uma chamada dinâmica de função';

    /** @var array<string, PhpFile|null> arquivos já lidos nesta execução */
    private array $files = [];

    public function map(array $issues, string $projectDir, DebugLog $log): array
    {
        $root = rtrim(str_replace('\\', '/', realpath($projectDir) ?: $projectDir), '/');
        $this->files = [];
        $groups = [];
        $outOfScopeTypes = [];

        foreach ($issues as $issue) {
            $type = is_string($issue['type'] ?? null) ? $issue['type'] : '?';

            if (!isset(self::ISSUE_TYPES[$type])) {
                $outOfScopeTypes[$type] = ($outOfScopeTypes[$type] ?? 0) + 1;
                continue;
            }

            $candidate = $this->candidate($issue, $type, $root, $log);

            if ($candidate !== null) {
                $groups[$candidate['category']->value . '|' . $candidate['file'] . '|' . $candidate['line']][] = $candidate;
            }
        }

        ksort($outOfScopeTypes);

        foreach ($outOfScopeTypes as $type => $count) {
            $log->add("Psalm: $count issue(s) $type descartado(s): tipo fora do escopo.");
        }

        ksort($groups);
        $findings = array_map(fn (array $group) => $this->finding($group), array_values($groups));

        return $this->dropPathTraversalOnInclude($findings, $log);
    }

    /**
     * Dados de um issue que interessam ao algoritmo, ou null se ele for descartado.
     *
     * @param array<string, mixed> $issue
     * @return array{type: string, category: Category, cwe: int, file: string, line: int, origin: Location,
     *     originLabel: string, sinkPhrase: string, protection: ?string}|null
     */
    private function candidate(array $issue, string $type, string $root, DebugLog $log): ?array
    {
        [$category, $cwe] = self::ISSUE_TYPES[$type];
        $path = str_replace('\\', '/', (string) ($issue['file_path'] ?? ''));
        $file = self::relative($path, $root);
        $line = (int) ($issue['line_from'] ?? 0);
        $where = ($file ?? $path) . ":$line";

        if ($file === null || $line < 1) {
            $log->add("Psalm: $type em $where descartado: sink fora da pasta do projeto.");

            return null;
        }

        $trace = array_values(array_filter(
            is_array($issue['taint_trace'] ?? null) ? $issue['taint_trace'] : [],
            'is_array',
        ));
        $sinkCall = self::sinkCall($trace);
        $node = $this->nodeAt($path, $issue);

        if ($sinkCall !== null && isset(self::OUT_OF_SCOPE_SINKS[strtolower($sinkCall)])) {
            $log->add("Psalm: $type em $where descartado: $sinkCall é " . self::OUT_OF_SCOPE_SINKS[strtolower($sinkCall)] . '.');

            return null;
        }

        if ($type === 'TaintedCallable' && $node !== null && self::isDynamicNew($node)) {
            $log->add("Psalm: $type em $where descartado: new com nome de classe dinâmico é instanciação de classe pelo nome (CWE-470, fora do escopo).");

            return null;
        }

        if ($category === Category::XSS && $node !== null && self::returnsInsteadOfPrinting($node)) {
            $log->add("Psalm: $type em $where descartado: print_r/var_export com \$return = true não imprime nada.");

            return null;
        }

        if ($category === Category::PATH_TRAVERSAL && $node !== null && ($php = $this->file($path)) !== null
            && RealpathPrefixGuard::protects($php, $node)
        ) {
            $log->add("Psalm: $type em $where descartado: sanitizado por realpath + verificação de prefixo.");

            return null;
        }

        [$origin, $originLabel] = self::origin($trace, $root) ?? [new Location($file, $line), 'dado da requisição'];
        $construct = $node !== null ? self::sinkConstruct($node) : null;

        // O Psalm trata a crase como shell_exec; na descrição vale o que está escrito no código.
        $sinkPhrase = match (true) {
            $construct === self::BACKTICK => $construct,
            $sinkCall !== null => "a $sinkCall",
            $construct !== null => $construct,
            default => self::DEFAULT_SINK_PHRASES[$type],
        };

        return [
            'type' => $type,
            'category' => $category,
            'cwe' => $cwe,
            'file' => $file,
            'line' => $line,
            'origin' => $origin,
            'originLabel' => $originLabel,
            'sinkPhrase' => $sinkPhrase,
            'protection' => self::partialProtection($trace, $category),
        ];
    }

    /**
     * Um achado a partir de todos os issues do mesmo sink (mesma categoria, arquivo e linha).
     *
     * @param non-empty-list<array{type: string, category: Category, cwe: int, file: string, line: int,
     *     origin: Location, originLabel: string, sinkPhrase: string, protection: ?string}> $group
     */
    private function finding(array $group): Finding
    {
        $category = $group[0]['category'];

        // Caminhos SEM proteção parcial até o sink. No XSS, a proteção parcial (strip_tags, FILTER_SANITIZE_*) tira o
        // tipo "html" e deixa só "has_quotes": todo TaintedHtml é um caminho sem proteção parcial.
        $unprotected = array_values(array_filter($group, fn (array $c) => $category === Category::XSS
            ? $c['type'] === 'TaintedHtml'
            : $c['protection'] === null));
        $partial = $unprotected === [];

        $candidates = $partial ? $group : $unprotected;
        usort($candidates, fn (array $a, array $b) => [$a['origin']->file, $a['origin']->line, $a['type'], $a['originLabel']]
            <=> [$b['origin']->file, $b['origin']->line, $b['type'], $b['originLabel']]);
        $chosen = $candidates[0];

        $severity = $category->baseSeverity();
        $source = sprintf('%s (%s:%d) chega %s', $chosen['originLabel'], $chosen['origin']->file, $chosen['origin']->line, $chosen['sinkPhrase']);

        if ($partial) {
            $severity = $severity->downgrade();
            $description = $source . ' só com proteção parcial (' . ($chosen['protection'] ?? 'filtro que não cobre todos os contextos') . ').';
        } else {
            $description = $source . ' sem sanitização adequada.';
        }

        return new Finding(
            $category,
            $chosen['cwe'],
            new Location($chosen['file'], $chosen['line']),
            $severity,
            Confidence::HIGH,
            $description,
            Recommendation::forCategory($category),
            Detector::PSALM,
            $chosen['origin'],
        );
    }

    /**
     * include com dado sujo é sempre File Inclusion (escopo, seção 6): o Path Traversal na mesma linha não conta.
     *
     * @param list<Finding> $findings
     * @return list<Finding>
     */
    private function dropPathTraversalOnInclude(array $findings, DebugLog $log): array
    {
        $includes = [];

        foreach ($findings as $finding) {
            if ($finding->category === Category::FILE_INCLUSION) {
                $includes["{$finding->sink->file}:{$finding->sink->line}"] = true;
            }
        }

        $kept = [];

        foreach ($findings as $finding) {
            $where = "{$finding->sink->file}:{$finding->sink->line}";

            if ($finding->category === Category::PATH_TRAVERSAL && isset($includes[$where])) {
                $log->add("Psalm: PATH_TRAVERSAL em $where descartado: a mesma linha já é FILE_INCLUSION.");
                continue;
            }

            $kept[] = $finding;
        }

        return $kept;
    }

    /**
     * Origem: o primeiro nó do taint_trace com arquivo dentro do projeto (o nó 0 do Psalm é abstrato, ex.: "$_GET").
     * Devolve o local e o rótulo da expressão de entrada (ex.: $_GET['id']).
     *
     * @param list<array<string, mixed>> $trace
     * @return array{Location, string}|null
     */
    private static function origin(array $trace, string $root): ?array
    {
        foreach ($trace as $index => $node) {
            $file = self::relative(str_replace('\\', '/', (string) ($node['file_path'] ?? '')), $root);
            $line = (int) ($node['line_from'] ?? 0);

            if ($file === null || $line < 1) {
                continue;
            }

            $label = (string) ($node['label'] ?? '');
            $abstract = $index > 0 ? (string) ($trace[0]['label'] ?? '') : '';

            // "$_GET" + "$_GET['id']" -> $_GET['id']. Se o primeiro nó concreto já não é o acesso à superglobal
            // (ex.: print_r($_POST)), o rótulo é o da superglobal.
            if (str_starts_with($abstract, '$_') && !str_starts_with($label, $abstract)) {
                $label = $abstract;
            }

            return [new Location($file, $line), $label];
        }

        return null;
    }

    /**
     * Nome da função ou método do sink, quando o último nó do taint_trace é a chamada (ex.: "call to mysqli_query").
     *
     * @param list<array<string, mixed>> $trace
     */
    private static function sinkCall(array $trace): ?string
    {
        $last = $trace === [] ? '' : (string) ($trace[array_key_last($trace)]['label'] ?? '');

        return str_starts_with($last, 'call to ') ? substr($last, strlen('call to ')) : null;
    }

    /**
     * Proteção parcial da categoria no caminho (nome como aparece no código), ou null se não houver.
     *
     * @param list<array<string, mixed>> $trace
     */
    private static function partialProtection(array $trace, Category $category): ?string
    {
        $functions = self::PARTIAL_PROTECTIONS[$category->value] ?? [];

        foreach ($trace as $node) {
            $name = (string) preg_replace(['/^call to /', '/#\d+$/'], '', (string) ($node['label'] ?? ''));

            if (in_array(strtolower($name), $functions, true)) {
                return $name;
            }
        }

        // filter_input(..., FILTER_SANITIZE_*) já nasce sem "html" (HttpInputSources): a proteção é o próprio filtro
        foreach ($trace as $node) {
            if ($category === Category::XSS && str_starts_with((string) ($node['label'] ?? ''), 'filter_input(')) {
                return 'filtro FILTER_SANITIZE_* do filter_input';
            }
        }

        return null;
    }

    /**
     * Destino na descrição a partir da AST no local do issue: include/require, eval, crase, chamada dinâmica ou a
     * função que recebe o dado (ex.: call_user_func), já com a preposição ("a include", "ao operador crase").
     */
    private static function sinkConstruct(Node $node): ?string
    {
        for ($current = $node; $current !== null; $current = PhpFile::parent($current)) {
            $parent = PhpFile::parent($current);

            if ($current instanceof Include_) {
                return match ($current->type) {
                    Include_::TYPE_INCLUDE_ONCE => 'a include_once',
                    Include_::TYPE_REQUIRE => 'a require',
                    Include_::TYPE_REQUIRE_ONCE => 'a require_once',
                    default => 'a include',
                };
            }

            if ($current instanceof Eval_) {
                return 'a eval';
            }

            if ($current instanceof ShellExec) {
                return self::BACKTICK;
            }

            if ($current instanceof Arg && $parent instanceof FuncCall && $parent->name instanceof Name) {
                return 'a ' . $parent->name->toString();
            }

            if ($parent instanceof FuncCall && $parent->name === $current) {
                return self::DYNAMIC_CALL;
            }

            if (!$current instanceof Expr && !$current instanceof Arg) {
                return null;
            }
        }

        return null;
    }

    /** new $classe(): o issue fica no nome da classe. */
    private static function isDynamicNew(Node $node): bool
    {
        $parent = PhpFile::parent($node);

        return $parent instanceof New_ && $parent->class === $node;
    }

    /** print_r($x, true) / var_export($x, true): devolvem o texto, não imprimem. */
    private static function returnsInsteadOfPrinting(Node $node): bool
    {
        $arg = $node instanceof Arg ? $node : PhpFile::parent($node);
        $call = $arg instanceof Arg ? PhpFile::parent($arg) : null;

        if (!$call instanceof FuncCall
            || !$call->name instanceof Name
            || !in_array(strtolower($call->name->toString()), self::RETURN_MODE_OUTPUT, true)
            || $call->isFirstClassCallable()
        ) {
            return false;
        }

        foreach ($call->getArgs() as $position => $argument) {
            $isReturnFlag = $argument->name !== null ? $argument->name->toString() === 'return' : $position === 1;

            if ($isReturnFlag) {
                return $argument->value instanceof ConstFetch
                    && strtolower($argument->value->name->toString()) === 'true';
            }
        }

        return false;
    }

    /** @param array<string, mixed> $issue */
    private function nodeAt(string $path, array $issue): ?Node
    {
        $php = $this->file($path);

        return $php !== null && isset($issue['from'], $issue['to'])
            ? $php->nodeAt((int) $issue['from'], (int) $issue['to'])
            : null;
    }

    private function file(string $path): ?PhpFile
    {
        if (!array_key_exists($path, $this->files)) {
            $this->files[$path] = PhpFile::load($path);
        }

        return $this->files[$path];
    }

    /** Caminho relativo à raiz do projeto, com "/", ou null se o arquivo estiver fora dela. */
    private static function relative(string $path, string $root): ?string
    {
        return $path !== '' && str_starts_with($path, $root . '/') ? substr($path, strlen($root) + 1) : null;
    }
}
