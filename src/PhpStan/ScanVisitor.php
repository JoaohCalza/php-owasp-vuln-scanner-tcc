<?php

declare(strict_types=1);

namespace Tcc\PhpStan;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Const_;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\StaticVar;
use PhpParser\NodeVisitorAbstract;
use Tcc\Ast\Arguments;
use Tcc\Ast\ExpressionKey;
use Tcc\Ast\LiteralString;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Rule\Secret\Placeholder;
use Tcc\Rule\Secret\SecretFormat;
use Tcc\Rule\Secret\SecretKind;
use Tcc\Rule\Secret\SecretName;

/**
 * Percorre a árvore de um arquivo para o SourceScanner e junta o que as regras do PHPStan vão consultar: ocorrências de
 * credencial (literal com nome de segredo, literal em formato conhecido), índice de definições de literais e chamadas de
 * hash em contexto de senha. Veja o SourceScanner para a lista de padrões.
 *
 * O array de configuração ($configArray, ver PhpConfigArray) é do scanner de arquivos de configuração: dentro dele nada
 * vira ocorrência, mas as definições continuam no índice.
 *
 * @internal usado só pelo SourceScanner
 */
final class ScanVisitor extends NodeVisitorAbstract
{
    /** @var list<Occurrence> */
    public array $occurrences = [];

    /** @var array<string, list<array{key: string, line: int}>> sha1(valor) => definições */
    public array $definitions = [];

    /** @var array<int, array{context: string, name: string}> */
    public array $passwordHashes = [];

    private int $insideConfigArray = 0;

    public function __construct(private readonly ?Array_ $configArray)
    {
    }

    public function enterNode(Node $node): null
    {
        if ($node === $this->configArray) {
            $this->insideConfigArray++;
        }

        $owned = $this->insideConfigArray > 0;

        if ($node instanceof String_) {
            $this->knownFormat($node, $owned);
        } elseif ($node instanceof Assign) {
            $target = ExpressionKey::of($node->var);

            if ($target !== null) {
                $this->literal($target['kind'], $target['name'], $node->expr, $owned, $target['key']);
            }
        } elseif ($node instanceof Const_) {
            $this->literal('constant', $node->name->toString(), $node->value, $owned);
        } elseif ($node instanceof PropertyItem) {
            $this->literal('property', $node->name->toString(), $node->default, $owned, '->' . $node->name->toString());
        } elseif ($node instanceof Param) {
            $this->variableDefault('parameter', $node->var, $node->default, $owned);
        } elseif ($node instanceof StaticVar) {
            $this->variableDefault('staticVariable', $node->var, $node->default, $owned);
        } elseif ($node instanceof ArrayItem) {
            if ($node->key instanceof String_ && !$node->unpack && !$node->byRef) {
                $this->literal('arrayKey', $node->key->value, $node->value, $owned, "['" . $node->key->value . "']");
            }
        } elseif ($node instanceof FuncCall) {
            $this->functionCall($node, $owned);
        }

        return null;
    }

    public function leaveNode(Node $node): null
    {
        if ($node === $this->configArray) {
            $this->insideConfigArray--;
        }

        return null;
    }

    private function knownFormat(String_ $string, bool $owned): void
    {
        $format = $owned ? null : SecretFormat::detect($string->value);

        if ($format !== null) {
            $this->occurrences[] = new Occurrence($string->getStartLine(), new Evidence(
                Evidence::KNOWN_FORMAT,
                Category::HARDCODED_CREDENTIAL,
                798,
                Category::HARDCODED_CREDENTIAL->baseSeverity(),
                Confidence::HIGH,
                null,
                ['format' => $format],
            ));
        }
    }

    private function variableDefault(string $target, Node $variable, ?Expr $default, bool $owned): void
    {
        if ($variable instanceof Variable && is_string($variable->name)) {
            $this->literal($target, $variable->name, $default, $owned, '$' . $variable->name);
        }
    }

    private function functionCall(FuncCall $call, bool $owned): void
    {
        $function = Arguments::functionName($call);

        if ($function === 'define') {
            $parameters = ['constant_name', 'value', 'case_insensitive'];
            $name = Arguments::find($call->args, $parameters, 'constant_name');
            $value = Arguments::find($call->args, $parameters, 'value');
            $constant = $name === null ? null : LiteralString::of($name->value);

            if ($constant !== null && $value !== null) {
                // define('App\DB_PASS', ...) define a constante DB_PASS dentro do namespace App
                $position = strrpos($constant, '\\');
                $this->literal('define', $position === false ? $constant : substr($constant, $position + 1), $value->value, $owned);
            }
        } elseif (in_array($function, ['md5', 'sha1', 'hash', 'crypt'], true)) {
            $parameters = match ($function) {
                'hash' => ['algo', 'data', 'binary', 'options'],
                'crypt' => ['string', 'salt'],
                default => ['string', 'binary'],
            };
            $data = Arguments::find($call->args, $parameters, $function === 'hash' ? 'data' : 'string');
            $context = PasswordContext::of($call, $data?->value);

            if ($context !== null) {
                $this->passwordHashes[$call->getStartFilePos()] = $context;
            }
        }
    }

    /**
     * Um literal atribuído a $name. Entra no índice de definições (qualquer nome) e, se o nome indica segredo e o valor
     * não é marcador nem frase, vira ocorrência na linha do literal.
     */
    private function literal(string $target, string $name, ?Expr $value, bool $owned, ?string $key = null): void
    {
        $literal = $value === null ? null : LiteralString::of($value);

        if ($literal === null || $value === null) {
            return;
        }

        $line = $value->getStartLine();
        $this->definitions[sha1($literal)][] = ['key' => $key ?? $name, 'line' => $line];

        $kind = SecretName::classify($name);

        // Heurística por nome: marcador ("changeme") e frase ("Informe a senha") não são segredo. A senha de conexão e a
        // chave de cifra são tratadas à parte (ConnectionPasswordCheck, OpenSslCheck) e valem mesmo com espaço.
        if ($owned || $kind === null || Placeholder::is($literal) || Placeholder::isSentence($literal)) {
            return;
        }

        $this->occurrences[] = new Occurrence($line, new Evidence(
            Evidence::NAMED_LITERAL,
            Category::HARDCODED_CREDENTIAL,
            $kind === SecretKind::PASSWORD ? 259 : 798,
            Category::HARDCODED_CREDENTIAL->baseSeverity(),
            Confidence::MEDIUM,
            null,
            ['target' => $target, 'name' => $name],
        ));
    }
}
