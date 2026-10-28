<?php

declare(strict_types=1);

namespace Tcc\Tool;

use Tcc\DebugLog;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\CryptoSubgroup;
use Tcc\Enum\Detector;
use Tcc\Enum\Severity;
use Tcc\Finding;
use Tcc\Location;
use Tcc\PhpStan\Evidence;
use Tcc\Recommendation;
use Tcc\Rule\Secret\SecretFormat;

/**
 * ALGORITMO PRÓPRIO: converte os erros do PHPStan (saída bruta do PhpStanRunner) em achados no formato de
 * docs/formato-saida.md. Os erros de identificador "tcc." são as evidências das regras próprias que rodam dentro do
 * PHPStan (src/PhpStan/Rule, veja Tcc\PhpStan\Evidence); qualquer outro erro do PHPStan é descartado e contado no log.
 *
 * 1. Leitura: cada erro "tcc." traz uma evidência em JSON (categoria, CWE, severidade, confiança, subgrupo, detalhes) e a
 *    linha do sink. Mensagem inválida ou arquivo fora do projeto é descartado e registrado.
 * 2. Um achado por sink (categoria + arquivo + linha), como na categoria 1 a 6 (docs/metodologia-avaliacao.md, seção 1).
 *    Evidências no mesmo sink são combinadas:
 *      - CREDENCIAL_HARDCODED: vale a evidência mais específica (senha de conexão, chave de cifra, formato conhecido,
 *        nome de segredo), com o CWE dela, e a confiança é a MAIOR entre elas. É assim que `$senha = '...'` (confiança
 *        média, pelo nome) que chega a `mysqli_connect` (confiança alta) vira um achado só, na linha do literal.
 *      - CRIPTO_INSEGURA: vale a de maior severidade; em empate, a de CWE-327 (cifra fraca) e depois a de CWE-329 (IV).
 *        Cifra fraca e IV fixo na mesma chamada viram um achado só, do subgrupo vencedor.
 * 3. Detector PHPSTAN (as regras são próprias, mas executadas pelo motor do PHPStan), sem origem (categorias 7 e 8 não
 *    têm fluxo source -> sink). A descrição é gerada aqui, em português; a recomendação é a pré-definida da categoria
 *    (e, na criptografia, do subgrupo).
 */
final class PhpStanIssueMapper implements IssueMapperInterface
{
    /** Ordem de preferência entre as evidências de credencial no mesmo sink (menor vence). */
    private const CREDENTIAL_RANK = [
        Evidence::CONNECTION_PASSWORD => 0,
        Evidence::CIPHER_KEY => 1,
        Evidence::KNOWN_FORMAT => 2,
        Evidence::NAMED_LITERAL => 3,
    ];

    /** Ordem de preferência entre os CWEs da criptografia em empate de severidade (menor vence). */
    private const CRYPTO_CWE_RANK = [327 => 0, 329 => 1, 916 => 2, 759 => 3, 326 => 4];

    private const SEVERITY_RANK = [
        Severity::CRITICAL->value => 0,
        Severity::HIGH->value => 1,
        Severity::MEDIUM->value => 2,
        Severity::LOW->value => 3,
    ];

    /** Alvo da atribuição, já com a preposição ("atribuído a ..."): à variável $x, à constante X... */
    private const TARGETS = [
        'variable' => 'à variável $%s',
        'property' => 'à propriedade %s',
        'staticProperty' => 'à propriedade estática %s',
        'arrayKey' => "à chave de array '%s'",
        'constant' => 'à constante %s',
        'define' => 'à constante %s (define)',
        'parameter' => 'ao valor padrão do parâmetro $%s',
        'staticVariable' => 'à variável estática $%s',
    ];

    private const WEAKNESSES = [
        'des' => 'DES',
        '3des' => '3DES',
        'rc2' => 'RC2',
        'rc4' => 'RC4',
        'blowfish' => 'Blowfish',
        'ecb' => 'modo ECB',
    ];

    public function map(array $issues, string $projectDir, DebugLog $log): array
    {
        $root = rtrim(str_replace('\\', '/', realpath($projectDir) ?: $projectDir), '/');
        $groups = [];
        $sinks = [];
        $foreignErrors = [];

        foreach ($issues as $issue) {
            $identifier = is_string($issue['identifier'] ?? null) ? $issue['identifier'] : '';
            $file = self::relative(PhpStanRunner::stripContext((string) ($issue['file'] ?? '')), $root);
            $line = is_int($issue['line'] ?? null) ? $issue['line'] : 0;

            if (str_starts_with($identifier, 'tcc.runner.')) {
                $this->logRunnerNote($identifier, $file, (string) ($issue['message'] ?? ''), $log);
                continue;
            }

            if (!str_starts_with($identifier, Evidence::IDENTIFIER_PREFIX)) {
                $name = $identifier === '' ? '(sem identificador)' : $identifier;
                $foreignErrors[$name] = ($foreignErrors[$name] ?? 0) + 1;
                continue;
            }

            $where = ($file ?? (string) ($issue['file'] ?? '?')) . ":$line";
            $evidence = Evidence::fromMessage((string) ($issue['message'] ?? ''), $identifier);

            if ($evidence === null) {
                $log->add("PHPStan: erro $identifier em $where descartado: a mensagem não é uma evidência válida.");
            } elseif ($file === null || $line < 1) {
                $log->add("PHPStan: erro $identifier em $where descartado: sink fora da pasta do projeto.");
            } else {
                // A linha com zeros à esquerda faz a ordem das chaves ser a da linha, não a do texto ("10" antes de "9")
                $key = $evidence->category->value . "\0$file\0" . sprintf('%09d', $line);
                $groups[$key][] = $evidence;
                $sinks[$key] = [$evidence->category, $file, $line];
            }
        }

        ksort($foreignErrors, SORT_STRING);

        foreach ($foreignErrors as $identifier => $count) {
            $log->add("PHPStan: $count erro(s) $identifier descartado(s): não vêm das regras do TCC.");
        }

        ksort($groups, SORT_STRING);
        $findings = [];

        foreach ($groups as $key => $evidences) {
            [$category, $file, $line] = $sinks[$key];
            $findings[] = $this->finding($category, $file, $line, $evidences, $log);
        }

        return $findings;
    }

    /**
     * Um achado a partir de todas as evidências do mesmo sink.
     *
     * @param non-empty-list<Evidence> $evidences
     */
    private function finding(Category $category, string $file, int $line, array $evidences, DebugLog $log): Finding
    {
        $isCredential = $category === Category::HARDCODED_CREDENTIAL;

        usort($evidences, static fn (Evidence $a, Evidence $b) => $isCredential
            ? [self::CREDENTIAL_RANK[$a->kind], $a->cwe, $a->toMessage()] <=> [self::CREDENTIAL_RANK[$b->kind], $b->cwe, $b->toMessage()]
            : [self::SEVERITY_RANK[$a->severity->value], self::CRYPTO_CWE_RANK[$a->cwe] ?? 9, $a->kind, $a->toMessage()]
                <=> [self::SEVERITY_RANK[$b->severity->value], self::CRYPTO_CWE_RANK[$b->cwe] ?? 9, $b->kind, $b->toMessage()]);

        $winner = $evidences[0];
        $confidence = $winner->confidence;

        if ($isCredential) {
            foreach ($evidences as $evidence) {
                $confidence = $evidence->confidence === Confidence::HIGH ? Confidence::HIGH : $confidence;
            }
        }

        if (count($evidences) > 1) {
            $log->add(sprintf(
                'PHPStan: %d evidências em %s:%d combinadas em um achado (%s); vale a de %s.',
                count($evidences),
                $file,
                $line,
                implode(', ', array_map(static fn (Evidence $e) => "{$e->kind} CWE-{$e->cwe}", $evidences)),
                $winner->kind,
            ));
        }

        return new Finding(
            $category,
            $winner->cwe,
            new Location($file, $line),
            $winner->severity,
            $confidence,
            self::describe($winner),
            $winner->subgroup instanceof CryptoSubgroup
                ? Recommendation::forCryptoSubgroup($winner->subgroup)
                : Recommendation::forCategory($category),
            Detector::PHPSTAN,
        );
    }

    /** Descrição em português, gerada só com os detalhes da evidência (nomes, função, cifra...). */
    public static function describe(Evidence $evidence): string
    {
        $d = $evidence->details;

        return match ($evidence->kind) {
            Evidence::NAMED_LITERAL => sprintf(
                '%s gravad%s no código: literal atribuído %s, cujo nome indica %s.',
                $evidence->cwe === 259 ? 'Senha' : 'Segredo',
                $evidence->cwe === 259 ? 'a' : 'o',
                sprintf(self::TARGETS[$d['target'] ?? ''] ?? 'ao nome %s', self::text($d['name'] ?? '?')),
                $evidence->cwe === 259 ? 'uma senha' : 'um segredo',
            ),
            Evidence::KNOWN_FORMAT => sprintf(
                'Segredo gravado no código: literal no formato de %s.',
                SecretFormat::label(self::text($d['format'] ?? '?')),
            ),
            Evidence::CONNECTION_PASSWORD => 'Senha de banco gravada no código: ' . self::reaches('senha', $d),
            Evidence::CIPHER_KEY => 'Chave de cifra gravada no código: ' . self::reaches('chave', $d),
            Evidence::WEAK_PASSWORD_HASH => self::describeHash($d),
            Evidence::WEAK_CIPHER => self::describeCipher($d),
            Evidence::FIXED_IV => sprintf(
                '%s com IV %s: o IV de cada cifragem precisa ser aleatório e novo.',
                self::text($d['function'] ?? 'openssl_encrypt'),
                match ($d['iv'] ?? '') {
                    'empty' => 'vazio',
                    'missing' => 'não informado (IV vazio)',
                    default => 'fixo (literal ou constante)',
                },
            ),
            default => $evidence->kind,
        };
    }

    /**
     * Como o literal chega à conexão ou à cifra: ele mesmo é o argumento, ou o valor vem de uma variável, constante...
     *
     * @param array<string, string|int|bool|null> $d
     */
    private static function reaches(string $role, array $d): string
    {
        $call = self::text($d['call'] ?? '?');

        if (($d['origin'] ?? '') === 'resolved' && is_string($d['via'] ?? null)) {
            return sprintf('o literal é usado como %s de %s (linha %d), por meio de %s.', $role, $call, (int) ($d['callLine'] ?? 0), self::text($d['via']));
        }

        return "o literal é a $role de $call.";
    }

    /** @param array<string, string|int|bool|null> $d */
    private static function describeHash(array $d): string
    {
        $function = self::text($d['function'] ?? '?');
        $name = self::text($d['name'] ?? '?');
        $subject = match ($function) {
            'hash' => "hash('" . self::text($d['algorithm'] ?? 'hash') . "')",
            default => "$function()",
        };
        $use = match ($d['context'] ?? '') {
            'assignment' => "gravado como senha em $name",
            'arrayItem' => "gravado na chave '$name'",
            'comparison' => "comparado com $name",
            'call' => "passado a $name()",
            default => "aplicado a uma senha ($name)",
        };
        $reason = $function === 'crypt'
            ? 'sem salt adequado'
            : 'hash rápido, sem custo computacional para guardar senhas';

        return "$subject $use: $reason.";
    }

    /** @param array<string, string|int|bool|null> $d */
    private static function describeCipher(array $d): string
    {
        $function = self::text($d['function'] ?? '?');
        $reasons = array_filter(explode(',', self::text($d['reason'] ?? '')));

        if (in_array('mcrypt', $reasons, true)) {
            return "$function(): a extensão mcrypt está abandonada (removida do PHP 7.2) e usa algoritmos e modos fracos.";
        }

        if (in_array('rsa-pkcs1', $reasons, true)) {
            return "$function() com padding PKCS#1 v1.5 (o padrão): use OPENSSL_PKCS1_OAEP_PADDING.";
        }

        $weak = implode(', ', array_map(static fn (string $r) => self::WEAKNESSES[$r] ?? $r, $reasons));

        return sprintf('%s com cifra fraca (%s: %s).', $function, self::text($d['cipher'] ?? '?'), $weak);
    }

    private function logRunnerNote(string $identifier, ?string $file, string $message, DebugLog $log): void
    {
        $text = "PHPStan: arquivo " . ($file ?? '?') . " não foi analisado ($message).";

        // O erro de sintaxe já é avisado pelo Analyzer; aqui só entra no log de depuração
        $identifier === PhpStanRunner::SYNTAX_ERROR ? $log->add($text) : $log->warn(rtrim($text, '.'));
    }

    private static function text(string|int|bool|null $value): string
    {
        return (string) $value;
    }

    /** Caminho relativo à raiz do projeto, com "/", ou null se o arquivo estiver fora dela. */
    private static function relative(string $path, string $root): ?string
    {
        $path = str_replace('\\', '/', $path);

        return $path !== '' && str_starts_with($path, $root . '/') ? substr($path, strlen($root) + 1) : null;
    }
}
