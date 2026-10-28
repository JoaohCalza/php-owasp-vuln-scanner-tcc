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
use Tcc\Rule\Secret\Placeholder;

/**
 * REGRA PRÓPRIA (categorias 7 e 8) sobre as funções OpenSSL, com o valor dos argumentos resolvido pelo PHPStan
 * (`$m = 'des-ecb'; openssl_encrypt($d, $m, ...)`, `const KEY = '...'`, constantes de classe). Decisão 3 de
 * "Decisões de detecção das categorias 7 e 8" em docs/escopo-vulnerabilidades.md:
 *
 *  - openssl_encrypt / openssl_decrypt com cifra fraca (CipherStrength) -> CRIPTO_INSEGURA, CWE-327, na linha da chamada;
 *  - openssl_public_encrypt sem o 4º argumento (o padrão é OPENSSL_PKCS1_PADDING) ou com OPENSSL_PKCS1_PADDING -> idem;
 *  - openssl_encrypt com IV literal, constante ou vazio -> CRIPTO_INSEGURA, CWE-329, na linha da chamada (IV vazio não
 *    conta em modo ECB, que não usa IV). Cifra fraca e IV fixo na mesma chamada viram UM achado (PhpStanIssueMapper);
 *  - openssl_encrypt com chave literal -> CREDENCIAL_HARDCODED, CWE-321, na linha do LITERAL da chave.
 *
 * IV e chave só são verificados em openssl_encrypt, como o escopo descreve; o IV derivado da chave (substr(md5($k), 0, 16))
 * não é constante e não é reportado.
 */
final class OpenSslCheck
{
    private const PARAMETERS = [
        'openssl_encrypt' => ['data', 'cipher_algo', 'passphrase', 'options', 'iv', 'tag', 'aad', 'tag_length'],
        'openssl_decrypt' => ['data', 'cipher_algo', 'passphrase', 'options', 'iv', 'tag', 'aad'],
        'openssl_public_encrypt' => ['data', 'encrypted_data', 'public_key', 'padding'],
    ];

    /** Valor de OPENSSL_PKCS1_PADDING. */
    private const PKCS1_PADDING = 1;

    /** @return list<Occurrence> */
    public static function inspect(FuncCall $call, string $function, Scope $scope, FileFacts $facts): array
    {
        if (!isset(self::PARAMETERS[$function]) || !Arguments::isAnalyzable($call->args)) {
            return [];
        }

        return $function === 'openssl_public_encrypt'
            ? self::rsaPadding($call, $scope)
            : self::symmetric($call, $function, $scope, $facts);
    }

    /** @return list<Occurrence> */
    private static function rsaPadding(FuncCall $call, Scope $scope): array
    {
        $padding = Arguments::find($call->args, self::PARAMETERS['openssl_public_encrypt'], 'padding');
        $weak = $padding === null || in_array(self::PKCS1_PADDING, $scope->getType($padding->value)->getConstantScalarValues(), true);

        return $weak ? [self::weakCipher($call, 'openssl_public_encrypt', null, ['rsa-pkcs1'])] : [];
    }

    /** @return list<Occurrence> */
    private static function symmetric(FuncCall $call, string $function, Scope $scope, FileFacts $facts): array
    {
        $parameters = self::PARAMETERS[$function];
        $occurrences = [];

        $cipherArgument = Arguments::find($call->args, $parameters, 'cipher_algo');
        $ciphers = $cipherArgument === null ? [] : array_map('strtolower', LiteralLocator::values($cipherArgument, $scope));

        foreach ($ciphers as $cipher) {
            $reasons = CipherStrength::weaknesses($cipher);

            if ($reasons !== []) {
                $occurrences[] = self::weakCipher($call, $function, $cipher, $reasons);
                break; // um achado por chamada; com várias cifras possíveis, vale a primeira (em ordem alfabética)
            }
        }

        if ($function !== 'openssl_encrypt') {
            return $occurrences;
        }

        $line = $call->getStartLine();
        $everyCipherIsEcb = $ciphers !== [] && array_filter($ciphers, CipherStrength::isEcb(...)) === $ciphers;
        $iv = Arguments::find($call->args, $parameters, 'iv');

        if (!$everyCipherIsEcb) {
            $ivKind = null;

            if ($iv === null) {
                $ivKind = 'missing';
            } else {
                $values = LiteralLocator::values($iv, $scope);
                $ivKind = $values === [] ? null : (in_array('', $values, true) ? 'empty' : 'literal');
            }

            if ($ivKind !== null) {
                $occurrences[] = new Occurrence($line, new Evidence(
                    Evidence::FIXED_IV,
                    Category::INSECURE_CRYPTO,
                    329,
                    Severity::MEDIUM,
                    Confidence::HIGH,
                    CryptoSubgroup::FIXED_IV_OR_KEY,
                    ['function' => $function, 'iv' => $ivKind],
                ));
            }
        }

        $key = Arguments::find($call->args, $parameters, 'passphrase');

        foreach ($key === null ? [] : LiteralLocator::values($key, $scope) as $value) {
            if (Placeholder::is($value)) {
                continue;
            }

            foreach (LiteralLocator::locate($key, $value, $facts) as $location) {
                $occurrences[] = new Occurrence($location['line'], new Evidence(
                    Evidence::CIPHER_KEY,
                    Category::HARDCODED_CREDENTIAL,
                    321,
                    Category::HARDCODED_CREDENTIAL->baseSeverity(),
                    Confidence::HIGH,
                    null,
                    ['call' => $function, 'callLine' => $line, 'origin' => $location['origin'], 'via' => $location['via']],
                ));
            }
        }

        return $occurrences;
    }

    /** @param list<string> $reasons */
    private static function weakCipher(FuncCall $call, string $function, ?string $cipher, array $reasons): Occurrence
    {
        return new Occurrence($call->getStartLine(), new Evidence(
            Evidence::WEAK_CIPHER,
            Category::INSECURE_CRYPTO,
            327,
            Severity::MEDIUM,
            Confidence::HIGH,
            CryptoSubgroup::WEAK_ALGORITHM,
            ['function' => $function, 'cipher' => $cipher, 'reason' => implode(',', $reasons)],
        ));
    }
}
