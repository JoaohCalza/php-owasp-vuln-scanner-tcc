<?php

declare(strict_types=1);

namespace Tcc\Evaluation;

use Tcc\Evaluation\GroundTruth\GroundTruth;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Tudo o que o bin/evaluate leu e casou, antes de virar tabelas: projetos, abordagens, execuções e o resultado do
 * matching de cada saída. As tabelas saem daqui (Report\Aggregator).
 */
final readonly class EvaluationResult
{
    /**
     * @param list<GroundTruth> $projects ordenados pelo nome
     * @param list<Approach> $approaches algoritmo primeiro; depois a IA, por modelo
     * @param array<string, list<int>> $executions Approach::key() => execuções avaliadas
     * @param list<Run> $runs
     * @param array<string, string> $inputHashes caminho relativo à base => SHA-256 (gabaritos, saídas e registros)
     * @param list<array<string, mixed>> $algorithmRecords registros do bin/run-algorithm dos projetos avaliados
     * @param list<string> $warnings
     */
    public function __construct(
        public array $projects,
        public array $approaches,
        public array $executions,
        public array $runs,
        public array $inputHashes,
        public array $algorithmRecords,
        public array $warnings,
    ) {
    }

    /** @return list<int> */
    public function executionsOf(Approach $approach): array
    {
        return $this->executions[$approach->key()] ?? [];
    }

    public function run(Approach $approach, string $project, int $execution): ?Run
    {
        foreach ($this->runs as $run) {
            if ($run->approach->key() === $approach->key() && $run->groundTruth->project === $project
                && $run->execution === $execution) {
                return $run;
            }
        }

        return null;
    }

    /** @return list<Run> as saídas de uma execução da abordagem, na ordem dos projetos */
    public function runsOf(Approach $approach, int $execution): array
    {
        return array_values(array_filter(
            $this->runs,
            fn (Run $run) => $run->approach->key() === $approach->key() && $run->execution === $execution,
        ));
    }

    public function algorithm(): ?Approach
    {
        foreach ($this->approaches as $approach) {
            if (!$approach->isAi()) {
                return $approach;
            }
        }

        return null;
    }

    /** @return list<Approach> */
    public function aiApproaches(): array
    {
        return array_values(array_filter($this->approaches, fn (Approach $a) => $a->isAi()));
    }
}
