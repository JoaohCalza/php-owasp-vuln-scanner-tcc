<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use DateTimeZone;
use Tcc\Enum\Category;

/**
 * Renderização dos templates (views/) e funções de apoio usadas neles: escape de HTML, rótulos em português
 * para os códigos do JSON (categorias, severidades...) e formatação de data e duração.
 */
final class View
{
    public const CATEGORY_LABELS = [
        'SQL_INJECTION' => 'SQL Injection',
        'XSS' => 'XSS refletido',
        'COMMAND_INJECTION' => 'Command Injection',
        'CODE_INJECTION' => 'Code Injection',
        'FILE_INCLUSION' => 'File Inclusion',
        'PATH_TRAVERSAL' => 'Path Traversal',
        'CREDENCIAL_HARDCODED' => 'Credencial hardcoded',
        'CRIPTO_INSEGURA' => 'Criptografia insegura',
    ];

    public const CATEGORY_ICONS = [
        'SQL_INJECTION' => 'bi-database-exclamation',
        'XSS' => 'bi-code-slash',
        'COMMAND_INJECTION' => 'bi-terminal',
        'CODE_INJECTION' => 'bi-braces-asterisk',
        'FILE_INCLUSION' => 'bi-file-earmark-code',
        'PATH_TRAVERSAL' => 'bi-folder-symlink',
        'CREDENCIAL_HARDCODED' => 'bi-key',
        'CRIPTO_INSEGURA' => 'bi-lock',
    ];

    /** Em ordem decrescente de gravidade. */
    public const SEVERITY_LABELS = ['CRITICA' => 'Crítica', 'ALTA' => 'Alta', 'MEDIA' => 'Média', 'BAIXA' => 'Baixa'];

    public const CONFIDENCE_LABELS = ['ALTA' => 'Alta', 'MEDIA' => 'Média'];

    public const DETECTOR_LABELS = ['PSALM' => 'Psalm', 'PHPSTAN' => 'PHPStan', 'REGRA_PROPRIA' => 'Regra própria'];

    public static function render(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        extract($data);
        ob_start();
        require __DIR__ . "/../views/$view.php";
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout.php';
    }

    public static function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Categorias do escopo, na ordem da tabela do projeto, com rótulo, CWE principal, OWASP e severidade base. */
    public static function categories(): array
    {
        return array_map(fn (Category $c) => [
            'code' => $c->value,
            'label' => self::CATEGORY_LABELS[$c->value],
            'icon' => self::CATEGORY_ICONS[$c->value],
            'cwe' => $c->defaultCwe(),
            'owasp' => Category::owaspForCwe($c->defaultCwe()),
            'severity' => $c->baseSeverity()->value,
        ], Category::cases());
    }

    /** Data gravada pelo PostgreSQL (UTC) no horário de Brasília. */
    public static function date(string $timestamp): string
    {
        return (new DateTimeImmutable($timestamp, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('America/Sao_Paulo'))
            ->format('d/m/Y H:i');
    }

    public static function duration(?int $ms): string
    {
        if ($ms === null) {
            return '—';
        }

        return $ms < 1000 ? "$ms ms" : number_format($ms / 1000, 1, ',', '.') . ' s';
    }

    public static function number(?int $n): string
    {
        return $n === null ? '—' : number_format($n, 0, ',', '.');
    }
}
