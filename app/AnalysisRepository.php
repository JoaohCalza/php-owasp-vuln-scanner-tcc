<?php

declare(strict_types=1);

namespace App;

use PDO;
use Tcc\AnalysisResult;
use Throwable;

/**
 * Grava e lê as análises feitas pela interface web (tabelas "analises" e "achados", database/schema.sql).
 * Os experimentos não passam por aqui: eles usam a CLI e guardam os resultados em experimentos/.
 */
final class AnalysisRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * @param array{total_arquivos: int, total_linhas: int, fluxos_entre_arquivos: int} $stats
     * @param array<string, string> $toolVersions
     */
    public function saveSuccess(AnalysisResult $result, array $stats, int $durationMs, array $toolVersions): int
    {
        $this->db->beginTransaction();

        try {
            $id = $this->insertSuccess($result, $stats, $durationMs, $toolVersions);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $id;
    }

    private function insertSuccess(AnalysisResult $result, array $stats, int $durationMs, array $toolVersions): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO analises (nome_projeto, status, duracao_ms, score, total_arquivos, total_linhas,
                                   fluxos_entre_arquivos, versoes_ferramentas, saida_psalm, saida_phpstan, resultado)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id',
        );
        $stmt->execute([
            $result->project,
            'SUCESSO',
            $durationMs,
            $result->score(),
            $stats['total_arquivos'],
            $stats['total_linhas'],
            $stats['fluxos_entre_arquivos'],
            json_encode($toolVersions, JSON_THROW_ON_ERROR),
            $this->rawOutput($result, 'psalm'),
            $this->rawOutput($result, 'phpstan'),
            $result->toJson(),
        ]);
        $id = (int) $stmt->fetchColumn();

        $stmt = $this->db->prepare(
            'INSERT INTO achados (analise_id, categoria, cwe, owasp, arquivo, linha, severidade, confianca, detector,
                                  origem_arquivo, origem_linha, descricao, recomendacao)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        );

        foreach ($result->findings() as $f) {
            $stmt->execute([
                $id,
                $f->category->value,
                $f->cwe,
                $f->owasp(),
                $f->sink->file,
                $f->sink->line,
                $f->severity->value,
                $f->confidence->value,
                $f->detector->value,
                $f->source?->file,
                $f->source?->line,
                $f->description,
                $f->recommendation,
            ]);
        }

        return $id;
    }

    /** Saída bruta da ferramenta (auditoria), ou null se ela não rodou nesta análise. */
    private function rawOutput(AnalysisResult $result, string $tool): ?string
    {
        $output = $result->toolOutput($tool);

        if ($output === null) {
            return null;
        }

        // O jsonb do PostgreSQL recusa o caractere NUL (\u0000), que pode aparecer nos trechos de código citados
        array_walk_recursive($output, function (mixed &$value): void {
            if (is_string($value)) {
                $value = str_replace("\0", '', $value);
            }
        });

        return json_encode($output, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }

    public function saveError(string $project, string $message, int $durationMs): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO analises (nome_projeto, status, mensagem_erro, duracao_ms) VALUES (?, ?, ?, ?) RETURNING id',
        );
        $stmt->execute([$project, 'ERRO', $message, $durationMs]);

        return (int) $stmt->fetchColumn();
    }

    /** Análise com a lista de achados (chave "achados"), ou null se não existir. */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM analises WHERE id = ?');
        $stmt->execute([$id]);
        $analysis = $stmt->fetch();

        if ($analysis === false) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT * FROM achados WHERE analise_id = ?
             ORDER BY CASE severidade WHEN 'CRITICA' THEN 1 WHEN 'ALTA' THEN 2 WHEN 'MEDIA' THEN 3 ELSE 4 END,
                      arquivo, linha",
        );
        $stmt->execute([$id]);
        $analysis['achados'] = $stmt->fetchAll();

        return $analysis;
    }

    /** Histórico: todas as análises, da mais recente para a mais antiga, com a contagem de achados por severidade. */
    public function all(): array
    {
        return $this->db->query(
            "SELECT a.id, a.nome_projeto, a.criado_em, a.status, a.duracao_ms, a.score, a.total_arquivos,
                    COUNT(f.id) AS total,
                    COUNT(f.id) FILTER (WHERE f.severidade = 'CRITICA') AS critica,
                    COUNT(f.id) FILTER (WHERE f.severidade = 'ALTA') AS alta,
                    COUNT(f.id) FILTER (WHERE f.severidade = 'MEDIA') AS media,
                    COUNT(f.id) FILTER (WHERE f.severidade = 'BAIXA') AS baixa
             FROM analises a
             LEFT JOIN achados f ON f.analise_id = a.id
             GROUP BY a.id
             ORDER BY a.criado_em DESC, a.id DESC",
        )->fetchAll();
    }

    /** JSON de saída do algoritmo (docs/formato-saida.md), para download. */
    public function resultJson(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT resultado FROM analises WHERE id = ?');
        $stmt->execute([$id]);
        $json = $stmt->fetchColumn();

        return is_string($json) ? $json : null;
    }
}
