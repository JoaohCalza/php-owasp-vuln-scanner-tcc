<?php

declare(strict_types=1);

namespace Tcc\Evaluation;

use Closure;
use DateTimeImmutable;
use InvalidArgumentException;
use Tcc\Evaluation\Output\OutputValidator;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Execução em lote do algoritmo (bin/run-algorithm): roda o bin/analyze, como processo, em cada pasta de projetos/
 * (arquivos soltos, como o FONTES.md, são ignorados), em ordem de nome (strcmp), e grava:
 * - saidas/algoritmo/<projeto>.json: a saída do bin/analyze, byte a byte, depois de passar no OutputValidator;
 * - registros/algoritmo/<projeto>.json: data, commit, alterações não commitadas no código do algoritmo, versão do PHP,
 *   versões das ferramentas (Analyzer::toolVersions()), duração, código de saída, stderr (avisos do bin/analyze, como
 *   arquivo com erro de sintaxe, mesmo quando a análise termina bem), status e erro.
 *
 * Idempotente e retomável: projeto com saída já gravada é pulado (--force refaz). Uma falha não grava saída e apaga a
 * saída antiga do projeto, para nunca misturar resultados de versões diferentes do algoritmo.
 * Esta classe não importa o algoritmo: o comando do bin/analyze e o leitor de versões são injetados pelo bin/.
 */
final class AlgorithmBatchRunner
{
    private const STDERR_EXCERPT = 2000;
    private const STDERR_LIMIT = 100_000;

    /**
     * @param list<string> $analyzeCommand comando do bin/analyze, sem a pasta e o nome do projeto
     * @param Closure(): array<string, string> $toolVersions versões das ferramentas de apoio
     * @param Closure(): array{commit: ?string, alteracoes_nao_commitadas: ?bool} $gitInfo
     */
    public function __construct(
        private readonly string $baseDir,
        private readonly array $analyzeCommand,
        private readonly Closure $toolVersions,
        private readonly Closure $gitInfo,
        private readonly OutputValidator $validator = new OutputValidator(),
    ) {
    }

    /**
     * @param list<string>|null $onlyProjects
     * @param Closure(string): void $log
     * @return array{executados: list<string>, pulados: list<string>, falhas: list<string>}
     */
    public function run(bool $force, ?array $onlyProjects, Closure $log): array
    {
        $base = rtrim(str_replace('\\', '/', $this->baseDir), '/');
        $summary = ['executados' => [], 'pulados' => [], 'falhas' => []];
        $environment = null;

        foreach ($this->projects($base, $onlyProjects) as $project) {
            $outputPath = "$base/saidas/algoritmo/$project.json";

            if (!$force && is_file($outputPath)) {
                $summary['pulados'][] = $project;
                $log("$project: saída já existe, pulado (use --force para refazer)");

                continue;
            }

            $environment ??= [
                ...($this->gitInfo)(),
                'php' => PHP_VERSION,
                'versoes_ferramentas' => ($this->toolVersions)(),
            ];
            $start = hrtime(true);
            $process = Process::run([...$this->analyzeCommand, "$base/projetos/$project", $project]);
            $duration = intdiv(hrtime(true) - $start, 1_000_000);
            $stderr = trim($process['stderr']);
            $findings = null;
            $error = null;

            if (strlen($stderr) > self::STDERR_LIMIT) {
                $stderr = '[início cortado] ' . substr($stderr, -self::STDERR_LIMIT);
            }

            if ($process['exitCode'] !== 0) {
                $error = "bin/analyze terminou com código {$process['exitCode']}: "
                    . substr($stderr, -self::STDERR_EXCERPT);
            } else {
                $validation = $this->validator->validateJson($process['stdout'], Approach::ALGORITHM);
                $findings = count($validation->findings);

                if (!$validation->isValid()) {
                    $error = 'saída fora do formato de docs/formato-saida.md: ' . implode('; ', $validation->errors);
                }
            }

            Files::writeAtomically("$base/registros/algoritmo/$project.json", Files::encodeJson([
                'projeto' => $project,
                'data' => (new DateTimeImmutable())->format(DATE_ATOM),
                ...$environment,
                'comando' => "php bin/analyze projetos/$project $project",
                'duracao_ms' => $duration,
                'codigo_saida' => $process['exitCode'],
                'stderr' => $stderr,
                'status' => $error === null ? 'SUCESSO' : 'FALHA',
                'erro' => $error,
                'saida' => $error === null ? "saidas/algoritmo/$project.json" : null,
                'sha256_saida' => $error === null ? hash('sha256', $process['stdout']) : null,
                'achados' => $error === null ? $findings : null,
            ]));

            if ($error !== null) {
                if (is_file($outputPath)) {
                    unlink($outputPath);
                }

                $summary['falhas'][] = $project;
                $log("$project: FALHA ($duration ms): $error");

                continue;
            }

            Files::writeAtomically($outputPath, $process['stdout']);
            $summary['executados'][] = $project;
            $log("$project: ok ($duration ms, $findings achado(s)"
                . ($stderr === '' ? ')' : '; avisos no stderr, guardados no registro)'));
        }

        return $summary;
    }

    /**
     * @param list<string>|null $onlyProjects
     * @return list<string>
     */
    private function projects(string $base, ?array $onlyProjects): array
    {
        $dir = "$base/projetos";
        $projects = is_dir($dir)
            ? array_values(array_filter(
                scandir($dir) ?: [],
                fn (string $entry) => !str_starts_with($entry, '.') && is_dir("$dir/$entry"),
            ))
            : [];
        usort($projects, strcmp(...));

        if ($onlyProjects === null) {
            return $projects;
        }

        $missing = array_diff($onlyProjects, $projects);

        if ($missing !== []) {
            throw new InvalidArgumentException('Projeto(s) não encontrado(s) em projetos/: ' . implode(', ', $missing));
        }

        return array_values(array_intersect($projects, $onlyProjects));
    }
}
