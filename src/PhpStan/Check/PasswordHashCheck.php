<?php

declare(strict_types=1);

namespace Tcc\PhpStan\Check;

use PhpParser\Node\Expr\FuncCall;
use PHPStan\Analyser\Scope;
use Tcc\Ast\Arguments;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\CryptoSubgroup;
use Tcc\Enum\Severity;
use Tcc\PhpStan\Evidence;
use Tcc\PhpStan\FileFacts;
use Tcc\PhpStan\LiteralLocator;
use Tcc\PhpStan\Occurrence;

/**
 * REGRA PRÓPRIA (categoria 8, "hash fraco de senha"): md5, sha1, hash() e crypt() aplicados a uma SENHA, em vez de
 * password_hash/password_verify (docs/escopo-vulnerabilidades.md, seção 8). Quem decide se o dado é uma senha é a leitura
 * sintática do arquivo (PasswordContext, guardada nos FileFacts); aqui o PHPStan resolve o que depende de valores:
 *
 *  - md5, sha1 e hash() (qualquer algoritmo: são todos hashes rápidos) -> CWE-916, severidade ALTA, confiança MÉDIA (o
 *    contexto de senha é heurístico). O algoritmo de hash($algo, ...) é resolvido pelo tipo;
 *  - crypt() sem o salt, ou com um salt constante que não é de bcrypt ($2y$, $2a$, $2b$) nem de SHA-crypt ($5$, $6$)
 *    (ex.: o salt de 2 letras do DES) -> CWE-759 sem salt, CWE-916 com salt fraco. Salt que não é constante não é
 *    reportado (pode ser bcrypt montado em tempo de execução).
 *
 * password_hash e password_verify nunca são reportados. A linha é a da chamada.
 */
final class PasswordHashCheck
{
    private const STRONG_CRYPT_SALT = '/^\$(?:2[abxy]|5|6)\$/';

    /** @return list<Occurrence> */
    public static function inspect(FuncCall $call, string $function, Scope $scope, FileFacts $facts): array
    {
        $context = $facts->passwordHashContext($call->getStartFilePos());

        if ($context === null || !Arguments::isAnalyzable($call->args)) {
            return [];
        }

        $cwe = 916;
        $algorithm = $function;

        if ($function === 'hash') {
            $algo = Arguments::find($call->args, ['algo', 'data', 'binary', 'options'], 'algo');
            $values = $algo === null ? [] : LiteralLocator::values($algo, $scope);
            $algorithm = $values === [] ? 'hash' : strtolower($values[0]);
        } elseif ($function === 'crypt') {
            $salt = Arguments::find($call->args, ['string', 'salt'], 'salt');
            $values = $salt === null ? [] : LiteralLocator::values($salt, $scope);

            if ($salt === null) {
                $cwe = 759;
            } elseif ($values === [] || preg_grep(self::STRONG_CRYPT_SALT, $values) === $values) {
                return [];
            }
        }

        return [new Occurrence($call->getStartLine(), new Evidence(
            Evidence::WEAK_PASSWORD_HASH,
            Category::INSECURE_CRYPTO,
            $cwe,
            Severity::HIGH,
            Confidence::MEDIUM,
            CryptoSubgroup::WEAK_PASSWORD_HASH,
            ['function' => $function, 'algorithm' => $algorithm, 'context' => $context['context'], 'name' => $context['name']],
        ))];
    }
}
