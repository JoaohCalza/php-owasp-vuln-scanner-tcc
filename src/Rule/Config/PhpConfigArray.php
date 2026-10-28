<?php

declare(strict_types=1);

namespace Tcc\Rule\Config;

use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Return_;

/**
 * REGRA PRÓPRIA: "config.php que retorna array" (docs/escopo-vulnerabilidades.md, seção 7). Um arquivo .php é de
 * configuração quando o nome começa com "config" (config.php, config.local.php, configuration.php) ou ele está dentro
 * de uma pasta config, configs ou conf, E devolve um array literal no nível de cima do arquivo (`return [...]`).
 *
 * O array devolvido pertence ao scanner de arquivos de configuração (ConfigFileSecretsRule, CWE-260 · A02). As regras
 * do PHPStan, que cuidam do resto do código .php (CWE-259/798), ignoram o que está dentro dele; assim o mesmo literal
 * nunca vira dois achados. Os dois lados usam esta classe, para concordarem sobre quem é o dono de cada linha.
 */
final class PhpConfigArray
{
    private const CONFIG_DIRECTORIES = ['config', 'configs', 'conf'];

    /** O caminho (relativo à raiz do projeto, com "/") parece o de um arquivo de configuração? */
    public static function looksLikeConfig(string $relativePath): bool
    {
        $parts = explode('/', str_replace('\\', '/', $relativePath));
        $file = strtolower((string) array_pop($parts));

        if (str_starts_with($file, 'config')) {
            return true;
        }

        foreach ($parts as $directory) {
            if (in_array(strtolower($directory), self::CONFIG_DIRECTORIES, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * O array literal de `return [...]` no nível de cima do arquivo (ou dentro de `namespace X;`), ou null.
     *
     * @param array<Stmt> $statements
     */
    public static function returnedArray(array $statements): ?Array_
    {
        foreach ($statements as $statement) {
            if ($statement instanceof Return_ && $statement->expr instanceof Array_) {
                return $statement->expr;
            }

            if ($statement instanceof Namespace_) {
                $inner = self::returnedArray($statement->stmts);

                if ($inner !== null) {
                    return $inner;
                }
            }
        }

        return null;
    }
}
