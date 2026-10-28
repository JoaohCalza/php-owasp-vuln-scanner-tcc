<?php

declare(strict_types=1);

namespace Tcc\PhpStan;

use PhpParser\Node\Arg;
use PHPStan\Analyser\Scope;
use Tcc\Ast\ExpressionKey;
use Tcc\Ast\LiteralString;

/**
 * Liga o VALOR que chega a um argumento (resolvido pelo PHPStan através de variáveis, constantes, constantes de classe
 * e concatenações) à LINHA do literal de onde ele veio. É assim que o achado da categoria 7 fica na linha do literal
 * do segredo, e não na da conexão ou da chamada que o usa (docs/metodologia-avaliacao.md, seção 1):
 *
 *   $dbPassword = 'S3nh@';                               <- linha do achado
 *   $conn = mysqli_connect($h, $u, $dbPassword);         <- o PHPStan resolve o valor 'S3nh@' aqui
 *
 * O valor vem do tipo do argumento (ConstantStringType); a linha, do índice de definições do arquivo (FileFacts).
 * Limites, documentados no escopo: o literal precisa estar no MESMO arquivo do uso (um define() em config.php usado
 * em db.php resolve o valor, mas a linha não é encontrada) e atribuído a algo (variável, constante, propriedade,
 * chave de array...).
 */
final class LiteralLocator
{
    /** Origem do valor: o argumento é o próprio literal ('literal') ou o valor veio de outro lugar ('resolved'). */
    public const LITERAL = 'literal';
    public const RESOLVED = 'resolved';

    /**
     * Valores de string constantes que o argumento pode ter neste ponto do código (vários, se o PHPStan juntar
     * ramos), sem repetição e em ordem. Vazio se o argumento não for sempre uma string constante.
     *
     * @return list<string>
     */
    public static function values(Arg $arg, Scope $scope): array
    {
        $type = $scope->getType($arg->value);

        if (!$type->isString()->yes()) {
            return [];
        }

        $values = [];

        foreach ($type->getConstantStrings() as $constant) {
            $values[] = $constant->getValue();
        }

        $values = array_values(array_unique($values));
        sort($values, SORT_STRING);

        return $values;
    }

    /**
     * Onde está o literal que dá o valor ao argumento: ele mesmo, se o argumento é um literal; senão a definição
     * mais provável no arquivo. Lista vazia se a definição não foi encontrada.
     *
     * @return list<array{line: int, origin: string, via: ?string}>
     */
    public static function locate(Arg $arg, string $value, FileFacts $facts): array
    {
        if (LiteralString::of($arg->value) === $value) {
            return [['line' => $arg->value->getStartLine(), 'origin' => self::LITERAL, 'via' => null]];
        }

        $name = ExpressionKey::of($arg->value);
        $line = $facts->locate($name['key'] ?? '', $value, $arg->value->getStartLine());

        return $line === null ? [] : [['line' => $line, 'origin' => self::RESOLVED, 'via' => $name['key'] ?? null]];
    }
}
