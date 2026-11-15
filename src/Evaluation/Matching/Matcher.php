<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Matching;

use LogicException;
use Tcc\Evaluation\GroundTruth\GroundTruthItem;
use Tcc\Evaluation\GroundTruth\SafeCase;
use Tcc\Evaluation\Output\OutOfScopeFinding;
use Tcc\Evaluation\Output\ReportedFinding;
use Tcc\Evaluation\PathNormalizer;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Matching entre os achados de UMA saída e o gabarito do projeto. Implementa exatamente as seções 2 e 3 de
 * docs/metodologia-avaliacao.md, na forma detalhada da seção 7:
 *
 * 1. Caminhos normalizados (PathNormalizer), comparação sensível a maiúsculas.
 * 2. Candidatos: pares (item g, achado f) com o mesmo arquivo, a mesma categoria e |linha_f − linha_g| ≤ 3.
 * 3. Atribuição um-para-um gulosa: os pares são ordenados por (distância, ordem de g, ordem de f) e cada par é
 *    atribuído quando g e f ainda estão livres → VP.
 * 4. Achado restante que é candidato de um g já casado → DUPLICATA (não é FP). O g de referência é o candidato mais
 *    próximo (desempate pela ordem do gabarito).
 * 5. Achado restante com algum g no mesmo arquivo, a ±3 linhas, de OUTRA categoria → FP + erro de classificação
 *    (registrado com o g mais próximo; desempate pela ordem do gabarito). O g, se ficar sem par, também é FN.
 * 6. Demais achados → FP. Itens do gabarito sem par → FN.
 * 7. Achados de categoria desconhecida já chegam separados (OutputValidator) e só são repassados ("fora do escopo").
 *
 * A atribuição gulosa é a especificada; em configurações raras (dois itens da mesma categoria a até 6 linhas um do
 * outro) ela pode casar menos pares que um emparelhamento máximo. Isso é aceito e documentado.
 */
final class Matcher
{
    public const LINE_TOLERANCE = 3;

    /**
     * @param array<GroundTruthItem> $items na ordem do gabarito (a posição na lista é a "ordem de g")
     * @param array<ReportedFinding> $findings na ordem da saída (a posição na lista é a "ordem de f")
     * @param list<OutOfScopeFinding> $outOfScope
     * @param list<SafeCase> $safeCases
     */
    public function match(array $items, array $findings, array $outOfScope = [], array $safeCases = []): MatchResult
    {
        $items = array_values($items);
        $findings = array_values($findings);
        $pairs = [];

        foreach ($items as $g => $item) {
            foreach ($findings as $f => $finding) {
                if ($this->isCandidate($item, $finding)) {
                    $pairs[] = [abs($finding->line - $item->line), $g, $f];
                }
            }
        }

        usort($pairs, fn (array $a, array $b): int => [$a[0], $a[1], $a[2]] <=> [$b[0], $b[1], $b[2]]);
        $itemMatch = [];
        $findingMatch = [];

        foreach ($pairs as [, $g, $f]) {
            if (!isset($itemMatch[$g]) && !isset($findingMatch[$f])) {
                $itemMatch[$g] = $f;
                $findingMatch[$f] = $g;
            }
        }

        $decisions = [];

        foreach ($items as $g => $item) {
            $decisions[] = isset($itemMatch[$g])
                ? new Decision(Outcome::TRUE_POSITIVE, $item, $findings[$itemMatch[$g]])
                : new Decision(Outcome::FALSE_NEGATIVE, $item, null);
        }

        $outcomes = [];

        foreach ($findings as $f => $finding) {
            if (isset($findingMatch[$f])) {
                $outcomes[$f] = Outcome::TRUE_POSITIVE;

                continue;
            }

            $decision = $this->unmatchedFinding($finding, $items, $findings, $itemMatch, $safeCases);
            $decisions[] = $decision;
            $outcomes[$f] = $decision->outcome;
        }

        return new MatchResult($decisions, $outOfScope, $this->nearMisses($items, $findings, $outcomes));
    }

    /**
     * Passos 4 a 6 para um achado que não virou VP.
     *
     * @param list<GroundTruthItem> $items
     * @param list<ReportedFinding> $findings
     * @param array<int, int> $itemMatch índice do item => índice do achado casado
     * @param list<SafeCase> $safeCases
     */
    private function unmatchedFinding(
        ReportedFinding $finding,
        array $items,
        array $findings,
        array $itemMatch,
        array $safeCases,
    ): Decision {
        $duplicateOf = $this->nearestItem($items, $finding, fn (GroundTruthItem $item) => $this->isCandidate($item, $finding));

        if ($duplicateOf !== null) {
            if (!isset($itemMatch[$duplicateOf])) {
                // Impossível pela atribuição gulosa: o par (g, f) teria sido atribuído com os dois livres.
                throw new LogicException('Achado candidato de um item livre depois da atribuição.');
            }

            return new Decision(Outcome::DUPLICATE, $items[$duplicateOf], $finding, $findings[$itemMatch[$duplicateOf]]);
        }

        $misclassifiedAs = $this->nearestItem(
            $items,
            $finding,
            fn (GroundTruthItem $item) => $this->sameFile($item->file, $finding)
                && $item->category !== $finding->category
                && abs($finding->line - $item->line) <= self::LINE_TOLERANCE,
        );

        return new Decision(
            Outcome::FALSE_POSITIVE,
            $misclassifiedAs === null ? null : $items[$misclassifiedAs],
            $finding,
            misclassification: $misclassifiedAs !== null,
            itemMatchedElsewhere: $misclassifiedAs !== null && isset($itemMatch[$misclassifiedAs]),
            safeCase: $this->safeCaseFor($finding, $safeCases),
        );
    }

    private function isCandidate(GroundTruthItem $item, ReportedFinding $finding): bool
    {
        return $this->sameFile($item->file, $finding)
            && $item->category === $finding->category
            && abs($finding->line - $item->line) <= self::LINE_TOLERANCE;
    }

    private function sameFile(string $groundTruthFile, ReportedFinding $finding): bool
    {
        return PathNormalizer::normalize($groundTruthFile) === $finding->normalizedFile;
    }

    /**
     * Índice do item mais próximo do achado entre os que satisfazem $accept (empate: o primeiro do gabarito).
     *
     * @param list<GroundTruthItem> $items
     * @param callable(GroundTruthItem): bool $accept
     */
    private function nearestItem(array $items, ReportedFinding $finding, callable $accept): ?int
    {
        $best = null;
        $bestDistance = null;

        foreach ($items as $g => $item) {
            $distance = abs($finding->line - $item->line);

            if ($accept($item) && ($bestDistance === null || $distance < $bestDistance)) {
                $best = $g;
                $bestDistance = $distance;
            }
        }

        return $best;
    }

    /** @param list<SafeCase> $safeCases */
    private function safeCaseFor(ReportedFinding $finding, array $safeCases): ?SafeCase
    {
        $best = null;
        $bestDistance = null;

        foreach ($safeCases as $case) {
            $distance = abs($finding->line - $case->line);

            if ($this->sameFile($case->file, $finding) && $case->category === $finding->category
                && $distance <= self::LINE_TOLERANCE && ($bestDistance === null || $distance < $bestDistance)) {
                $best = $case;
                $bestDistance = $distance;
            }
        }

        return $best;
    }

    /**
     * Linha a ±3 e caminho diferente em que um é sufixo do outro numa fronteira de pasta (ex.: "portal/lib/a.php" e
     * "lib/a.php"): o achado parece apontar o arquivo do item com outro prefixo (só diagnóstico). Arquivos de mesmo
     * nome em pastas diferentes ("lookup/source/v2.php" e "ping/source/v2.php") não são quase acertos.
     *
     * @param list<GroundTruthItem> $items
     * @param list<ReportedFinding> $findings
     * @param array<int, Outcome> $outcomes
     * @return list<NearMiss>
     */
    private function nearMisses(array $items, array $findings, array $outcomes): array
    {
        $nearMisses = [];

        foreach ($findings as $f => $finding) {
            foreach ($items as $item) {
                $itemFile = PathNormalizer::normalize($item->file);

                $findingFile = $finding->normalizedFile;

                if ($itemFile !== $findingFile
                    && (str_ends_with($findingFile, '/' . $itemFile) || str_ends_with($itemFile, '/' . $findingFile))
                    && abs($finding->line - $item->line) <= self::LINE_TOLERANCE) {
                    $nearMisses[] = new NearMiss($finding, $item, $outcomes[$f]);
                }
            }
        }

        return $nearMisses;
    }
}
