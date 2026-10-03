<?php

declare(strict_types=1);

namespace Tcc\Enum;

use InvalidArgumentException;

/**
 * As 8 categorias de vulnerabilidade do escopo (lista fechada). Para cada uma define os CWEs aceitos,
 * a severidade base e se é de fluxo (taint); também faz o mapeamento oficial CWE -> OWASP 2025.
 * Fonte: docs/escopo-vulnerabilidades.md.
 */
enum Category: string
{
    case SQL_INJECTION = 'SQL_INJECTION';
    case XSS = 'XSS';
    case COMMAND_INJECTION = 'COMMAND_INJECTION';
    case CODE_INJECTION = 'CODE_INJECTION';
    case FILE_INCLUSION = 'FILE_INCLUSION';
    case PATH_TRAVERSAL = 'PATH_TRAVERSAL';
    case HARDCODED_CREDENTIAL = 'CREDENCIAL_HARDCODED';
    case INSECURE_CRYPTO = 'CRIPTO_INSEGURA';

    /** Mapeamento oficial CWE -> categoria OWASP Top 10:2025. */
    private const OWASP_BY_CWE = [
        89 => 'A05', 79 => 'A05', 80 => 'A05', 77 => 'A05', 78 => 'A05',
        94 => 'A05', 95 => 'A05', 98 => 'A05',
        22 => 'A01', 23 => 'A01', 36 => 'A01',
        798 => 'A07', 259 => 'A07',
        260 => 'A02',
        321 => 'A04', 326 => 'A04', 327 => 'A04', 329 => 'A04', 759 => 'A04', 916 => 'A04',
    ];

    /** @return list<int> */
    public function acceptedCwes(): array
    {
        return match ($this) {
            self::SQL_INJECTION => [89],
            self::XSS => [79, 80],
            self::COMMAND_INJECTION => [78, 77],
            self::CODE_INJECTION => [94, 95],
            self::FILE_INCLUSION => [98],
            self::PATH_TRAVERSAL => [22, 23, 36],
            self::HARDCODED_CREDENTIAL => [798, 259, 260, 321],
            self::INSECURE_CRYPTO => [327, 326, 916, 759, 329, 321],
        };
    }

    public function defaultCwe(): int
    {
        return $this->acceptedCwes()[0];
    }

    /**
     * Severidade base. Em INSECURE_CRYPTO, o subgrupo "hash fraco para senha" usa HIGH;
     * a regra que o detecta é responsável por informar isso.
     */
    public function baseSeverity(): Severity
    {
        return match ($this) {
            self::SQL_INJECTION,
            self::COMMAND_INJECTION,
            self::CODE_INJECTION,
            self::FILE_INCLUSION => Severity::CRITICAL,
            self::XSS,
            self::PATH_TRAVERSAL,
            self::HARDCODED_CREDENTIAL => Severity::HIGH,
            self::INSECURE_CRYPTO => Severity::MEDIUM,
        };
    }

    /** Categorias rastreadas por fluxo source -> sink (exigem o campo "origem"). */
    public function isTaintFlow(): bool
    {
        return !in_array($this, [self::HARDCODED_CREDENTIAL, self::INSECURE_CRYPTO], true);
    }

    public static function owaspForCwe(int $cwe): string
    {
        return self::OWASP_BY_CWE[$cwe]
            ?? throw new InvalidArgumentException("CWE-$cwe fora do escopo");
    }
}
