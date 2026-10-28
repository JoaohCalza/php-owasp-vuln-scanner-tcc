<?php

declare(strict_types=1);

namespace Tcc\Rule\Secret;

/**
 * REGRA PRÓPRIA: formatos conhecidos de segredo, procurados em QUALQUER literal, qualquer que seja o nome da variável
 * (docs/escopo-vulnerabilidades.md, seção 7). É o único lugar com essa lista. A detecção é inequívoca (confiança ALTA).
 *
 * Cada formato tem um identificador estável (usado nos achados) e um rótulo em português (usado na descrição). Quando a
 * expressão tem o grupo nomeado "p" (o miolo da chave), um miolo que é só máscara (um caractere repetido) não conta.
 */
final class SecretFormat
{
    /** @var array<string, array{label: string, pattern: string}> */
    private const FORMATS = [
        'aws-access-key' => [
            'label' => 'chave de acesso da AWS (AKIA/ASIA)',
            'pattern' => '/\b(?:AKIA|ASIA)(?<p>[0-9A-Z]{16})\b/',
        ],
        'private-key' => [
            'label' => 'chave privada PEM',
            'pattern' => '/-----BEGIN (?:RSA |EC |DSA |OPENSSH |ENCRYPTED |PGP )?PRIVATE KEY(?: BLOCK)?-----/',
        ],
        'github-token' => [
            'label' => 'token do GitHub (ghp_, github_pat_...)',
            'pattern' => '/\b(?:gh[pousr]_(?<p>[A-Za-z0-9]{30,})|github_pat_(?<q>[A-Za-z0-9_]{22,}))\b/',
        ],
        'stripe-key' => [
            'label' => 'chave secreta do Stripe (sk_live_)',
            'pattern' => '/\b[sr]k_live_(?<p>[0-9A-Za-z]{16,})\b/',
        ],
        'slack-token' => [
            'label' => 'token do Slack (xoxb-, xoxp-...)',
            'pattern' => '/\bxox[abprs]-(?<p>[0-9A-Za-z-]{10,})\b/',
        ],
        'google-api-key' => [
            'label' => 'chave de API do Google (AIza)',
            'pattern' => '/\bAIza(?<p>[0-9A-Za-z_\-]{35})\b/',
        ],
    ];

    /** Identificador do primeiro formato conhecido que aparece no texto, ou null. */
    public static function detect(string $text): ?string
    {
        foreach (self::FORMATS as $id => $format) {
            if (preg_match_all($format['pattern'], $text, $matches, PREG_SET_ORDER) === 0) {
                continue;
            }

            foreach ($matches as $match) {
                $core = ($match['p'] ?? '') !== '' ? $match['p'] : ($match['q'] ?? '');

                if ($core === '' || !Placeholder::isMasked($core)) {
                    return $id;
                }
            }
        }

        return null;
    }

    /** Rótulo em português do formato (para a descrição do achado). */
    public static function label(string $id): string
    {
        return self::FORMATS[$id]['label'] ?? $id;
    }

    /** @return list<string> identificadores, na ordem de verificação */
    public static function ids(): array
    {
        return array_keys(self::FORMATS);
    }
}
