<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

use Closure;
use DateTimeImmutable;
use InvalidArgumentException;
use Tcc\Evaluation\Approach;
use Tcc\Evaluation\ExecutionRecord;
use Tcc\Evaluation\Output\OutputValidation;
use Tcc\Evaluation\Output\OutputValidator;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Importa a resposta que o usuário colou do chat do claude.ai (`bin/run-ai --import`). Cada chamada é UMA tentativa:
 * 1. a tentativa é classificada: recusa explícita do modelo (`--recusa`, sem validar o texto), vazia, fora do formato
 *    (OutputValidator::validateText, que aceita JSON puro ou a resposta inteira num bloco Markdown) ou válida;
 * 2. o texto original é guardado na hora (`execucao-1.tentativa-<k>.bruta.txt`);
 * 3. resposta aceita: grava a resposta validada (`execucao-1.json`), o texto bruto e o registro;
 * 4. resposta não aceita: se ainda há tentativa (a original mais até 2 novas), devolve RETRY, e o usuário reenvia o MESMO
 *    arquivo exportado num chat novo, sem corrigir nem comentar a resposta anterior; na 3ª falha grava `"achados": []` com
 *    o estado final da ÚLTIMA tentativa (RECUSA se foi recusada, FALHA_FORMATO nos demais casos).
 *
 * O nome do projeto nunca foi para a IA: o campo "projeto" da resposta é preenchido aqui, depois da validação, e
 * "abordagem" é sempre "IA". O resto da resposta (inclusive achados de categoria fora do escopo) fica como a IA devolveu.
 *
 * O modelo, a data da consulta e o raciocínio estendido são informados à mão (a interface do chat não os entrega). O
 * registro guarda também o acesso ("chat claude.ai"), a versão e o hash do prompt, o hash do export (recalculado do prompt
 * e do código: a saída do exportador é determinística, e o arquivo exportado é conferido se existir), as tentativas, o
 * status de formato e a data do import. Contrato com o bin/evaluate: docs/metodologia-avaliacao.md, seção 7.8.
 */
final class ChatImporter
{
    public const RESULT_VALID = 'VALIDO';
    public const RESULT_VALID_MARKDOWN = 'VALIDO_MARKDOWN';
    public const RESULT_INVALID = 'FORMATO_INVALIDO';
    public const RESULT_EMPTY = 'VAZIA';
    public const RESULT_REFUSAL = 'RECUSA';

    private const MAX_ERROR_LENGTH = 400;
    private const MAX_ERRORS = 30;
    private const PROJECT_PLACEHOLDER = '-';

    private readonly string $baseDir;
    private readonly ExecutionStore $store;
    private readonly PromptExporter $exporter;
    private readonly Closure $now;

    /**
     * @param Closure(): DateTimeImmutable|null $now relógio (padrão: agora)
     */
    public function __construct(
        string $baseDir,
        private readonly AiConfig $config,
        private readonly PromptVersion $prompt,
        private readonly OutputValidator $validator = new OutputValidator(),
        ?Closure $now = null,
        ?ProjectInputBuilder $inputBuilder = null,
    ) {
        $this->baseDir = rtrim(str_replace('\\', '/', $baseDir), '/');
        $this->store = new ExecutionStore($this->baseDir);
        $this->exporter = new PromptExporter("$this->baseDir/projetos", $prompt, $inputBuilder ?? new ProjectInputBuilder($config->readsFolder()));
        $this->now = $now ?? static fn (): DateTimeImmutable => new DateTimeImmutable();
    }

    /**
     * @throws InvalidArgumentException projeto inexistente ou arquivo da resposta ilegível
     * @throws ImportException o import não pode seguir (nada foi gravado)
     */
    public function import(ImportRequest $request): ImportResult
    {
        $project = $request->project;
        ProjectCatalog::names("$this->baseDir/projetos", [$project]);
        $folder = ModelSlug::from($request->model);
        $export = $this->exporter->build($project);
        $conferred = $this->conferExportedFile($export, $request->exportDir);

        if ($request->force) {
            $this->store->clear($folder, $project);
        } elseif ($this->store->hasOutput($folder, $project)) {
            throw new ImportException(
                "A resposta de $project ($folder) já foi importada ("
                . $this->store->relative($this->store->outputPath($folder, $project))
                . '). Para refazer do zero, use --force.',
            );
        }

        $state = $this->store->readPending($folder, $project) ?? ['tentativas' => []];

        if ($state['tentativas'] !== []
            && (($state['prompt_sha256'] ?? null) !== $this->prompt->sha256 || ($state['export_sha256'] ?? null) !== $export->sha256)) {
            throw new ImportException(
                "O prompt ou o código de $project mudou desde a tentativa anterior: as tentativas só valem para o mesmo "
                . 'export. Gere o export de novo e recomece com --force.',
            );
        }

        $attempt = count($state['tentativas']) + 1;
        $max = $this->config->maxAttempts();

        if ($attempt > $max) {
            throw new ImportException("$project já usou as $max tentativas. Use --force para recomeçar.");
        }

        $answer = $this->readAnswer($request->answerFile);
        [$result, $validation, $errors] = $this->classify($answer, $request->refusal);
        $now = ($this->now)();
        $date = $request->consultationDate ?? $now->format('Y-m-d');
        $state['tentativas'][] = [
            'tentativa' => $attempt,
            'resultado' => $result,
            'modelo' => $request->model,
            'raciocinio_estendido' => $request->reasoning,
            'data_consulta' => $date,
            'data_consulta_informada' => $request->consultationDate !== null,
            'data_import' => $now->format(DATE_ATOM),
            'arquivo_resposta' => basename($request->answerFile),
            'caracteres' => mb_strlen($answer),
            'sha256_resposta' => hash('sha256', $answer),
            'bloco_markdown' => $validation->fromMarkdownBlock ?? false,
            'erros' => array_map(
                fn (string $error) => $this->truncate($error),
                array_slice($errors, 0, self::MAX_ERRORS),
            ),
        ];
        $state['projeto'] = $project;
        $state['pasta_modelo'] = $folder;
        $state['prompt_sha256'] = $this->prompt->sha256;
        $state['export_sha256'] = $export->sha256;
        $this->store->writeAttempt($folder, $project, $attempt, $answer);

        if ($validation === null && $attempt < $max) {
            $this->store->writePending($folder, $project, $state);

            return new ImportResult(
                ImportResult::RETRY,
                $attempt,
                $max,
                $result,
                null,
                $errors,
                0,
                0,
                [$this->store->relative($this->store->rawPath($folder, $project, $attempt))],
                [],
            );
        }

        $status = match (true) {
            $validation !== null => $validation->fromMarkdownBlock ? ExecutionRecord::VALID_MARKDOWN : ExecutionRecord::VALID,
            $result === self::RESULT_REFUSAL => ExecutionRecord::REFUSAL,
            default => ExecutionRecord::FORMAT_FAILURE,
        };
        $warnings = [];
        $output = $this->output($project, $validation, $warnings);

        if (!$conferred) {
            $warnings[] = 'o arquivo exportado não foi encontrado' . ($request->exportDir === null ? '' : " em $request->exportDir")
                . ': o hash do export foi recalculado do prompt e do código (a saída é determinística)';
        }

        $record = $this->record(
            $project,
            $folder,
            $status,
            $state['tentativas'],
            $export,
            $conferred,
            $validation,
            $errors,
            $now,
            $warnings,
        );
        $this->store->finalize($folder, $project, $attempt, $record, $output);

        return new ImportResult(
            $validation !== null ? ImportResult::ACCEPTED : ImportResult::FAILED,
            $attempt,
            $max,
            $result,
            $status,
            $errors,
            $validation !== null ? count($validation->findings) : 0,
            $validation !== null ? count($validation->outOfScope) : 0,
            array_map($this->store->relative(...), [
                $this->store->outputPath($folder, $project),
                $this->store->rawPath($folder, $project),
                $this->store->recordPath($folder, $project),
            ]),
            $warnings,
        );
    }

    /**
     * O andamento da consulta manual de cada projeto, para o modelo informado: concluída (com o estado de formato),
     * em andamento (tentativas já importadas e sem desfecho) ou não iniciada. Só lê os arquivos do próprio importador.
     *
     * @param list<string>|null $only restringe a estes projetos (nome inexistente é erro)
     * @return list<array{projeto: string, estado: string, detalhe: string}>
     */
    public function status(string $model, ?array $only = null): array
    {
        $folder = ModelSlug::from($model);
        $rows = [];

        foreach (ProjectCatalog::names("$this->baseDir/projetos", $only) as $project) {
            if ($this->store->hasOutput($folder, $project)) {
                $record = json_decode((string) @file_get_contents($this->store->recordPath($folder, $project)), true);
                $detail = is_array($record)
                    ? ($record['status_formato'] ?? '?') . ', ' . ($record['tentativas'] ?? '?') . ' tentativa(s)'
                    : 'sem registro legível';
                $rows[] = ['projeto' => $project, 'estado' => 'concluida', 'detalhe' => $detail];

                continue;
            }

            $pending = $this->store->readPending($folder, $project);

            $rows[] = $pending === null || $pending['tentativas'] === []
                ? ['projeto' => $project, 'estado' => 'nao_iniciada', 'detalhe' => '']
                : [
                    'projeto' => $project,
                    'estado' => 'em_andamento',
                    'detalhe' => count($pending['tentativas']) . ' tentativa(s) fora do formato; falta reenviar o mesmo export num chat novo',
                ];
        }

        return $rows;
    }

    /**
     * @return array{0: string, 1: OutputValidation|null, 2: list<string>} resultado, validação (só se aceita) e erros
     */
    private function classify(string $answer, bool $refusal): array
    {
        if ($refusal) {
            return [self::RESULT_REFUSAL, null, ['recusa do modelo informada pelo usuário (--recusa)']];
        }

        if (trim($answer) === '') {
            return [self::RESULT_EMPTY, null, ['resposta vazia']];
        }

        $validation = $this->validator->validateText($answer, Approach::AI);

        if (!$validation->isValid()) {
            return [self::RESULT_INVALID, null, $validation->errors];
        }

        return [$validation->fromMarkdownBlock ? self::RESULT_VALID_MARKDOWN : self::RESULT_VALID, $validation, []];
    }

    /**
     * Confere o arquivo exportado, se existir: ele tem de ser o que o prompt e o código atuais geram. Devolve false se o
     * arquivo não existe (nada a conferir).
     *
     * @throws ImportException o arquivo existe e é diferente
     */
    private function conferExportedFile(ExportedPrompt $export, ?string $exportDir): bool
    {
        if ($exportDir === null) {
            return false;
        }

        $file = rtrim($exportDir, '/') . "/$export->project.md";

        if (!is_file($file)) {
            return false;
        }

        if (hash_file('sha256', $file) !== $export->sha256) {
            throw new ImportException(
                "O arquivo exportado $file não é o que o prompt e o código atuais de $export->project geram (o prompt ou "
                . 'o projeto mudou depois do export). Gere o export de novo com --export e refaça a consulta num chat novo.',
            );
        }

        return true;
    }

    private function readAnswer(string $file): string
    {
        $text = is_file($file) ? @file_get_contents($file) : false;

        if ($text === false) {
            throw new InvalidArgumentException("Não foi possível ler o arquivo com a resposta: $file");
        }

        return $text;
    }

    /**
     * A resposta que vai para saidas/ia/: a da tentativa aceita (com "projeto" e "abordagem" do importador) ou, sem
     * tentativa aceita, "achados": [] (todos os itens do gabarito viram FN, como manda o formato-saida.md).
     *
     * @param list<string> $warnings
     * @return array{projeto: string, abordagem: string, achados: list<mixed>}
     */
    private function output(string $project, ?OutputValidation $validation, array &$warnings): array
    {
        if ($validation === null) {
            return ['projeto' => $project, 'abordagem' => Approach::AI, 'achados' => []];
        }

        $data = $validation->data ?? [];

        if (($data['projeto'] ?? null) !== self::PROJECT_PLACEHOLDER) {
            $warnings[] = 'o campo "projeto" veio como ' . json_encode($data['projeto'] ?? null, JSON_UNESCAPED_UNICODE)
                . ' em vez de "' . self::PROJECT_PLACEHOLDER . '"; o importador o substituiu pelo nome do projeto';
        }

        if (($data['abordagem'] ?? null) !== Approach::AI) {
            $warnings[] = 'o campo "abordagem" veio como ' . json_encode($data['abordagem'] ?? null, JSON_UNESCAPED_UNICODE)
                . '; o importador o substituiu por "' . Approach::AI . '"';
        }

        return [
            'projeto' => $project,
            'abordagem' => Approach::AI,
            'achados' => array_values(is_array($data['achados'] ?? null) ? $data['achados'] : []),
        ];
    }

    /**
     * O registro da execução. O contrato com o bin/evaluate (docs/metodologia-avaliacao.md, seção 7.8) é
     * "status_formato" e "tentativas"; o resto é a proveniência da consulta manual.
     *
     * @param list<array<string, mixed>> $attempts
     * @param list<string> $errors
     * @param list<string> $warnings
     * @return array<string, mixed>
     */
    private function record(
        string $project,
        string $folder,
        string $status,
        array $attempts,
        ExportedPrompt $export,
        bool $conferred,
        ?OutputValidation $validation,
        array $errors,
        DateTimeImmutable $importedAt,
        array $warnings,
    ): array {
        $last = $attempts[array_key_last($attempts)];
        $failed = $status === ExecutionRecord::FORMAT_FAILURE || $status === ExecutionRecord::REFUSAL;

        return [
            'projeto' => $project,
            'execucao' => ExecutionStore::EXECUTION,
            'acesso' => $this->config->access,
            'modelo' => $last['modelo'],
            'pasta_modelo' => $folder,
            'raciocinio_estendido' => $last['raciocinio_estendido'],
            'data_consulta' => $last['data_consulta'],
            'data_consulta_informada' => $last['data_consulta_informada'],
            'data_import' => $importedAt->format(DATE_ATOM),
            'prompt' => [
                'versao' => $this->prompt->version,
                'sha256' => $this->prompt->sha256,
                'arquivos' => $this->prompt->fileHashes,
            ],
            'configuracao' => ['protocolo' => $this->config->protocol, 'sha256' => $this->config->sha256],
            'exportacao' => [
                'sha256' => $export->sha256,
                'arquivo' => "$project.md",
                'conferida_com_arquivo' => $conferred,
                'caracteres' => mb_strlen($export->text),
                'arquivos' => $export->input->files,
                'linhas' => $export->input->lines,
                'entrada_sha256' => $export->input->sha256,
                'avisos' => [...$export->input->warnings, ...$export->warnings],
            ],
            'tentativas' => count($attempts),
            'status_formato' => $status,
            'erro' => $failed ? $this->truncate(implode('; ', $errors)) : null,
            'achados' => $validation !== null ? count($validation->findings) : 0,
            'achados_fora_escopo' => $validation !== null ? count($validation->outOfScope) : 0,
            'categorias_fora_escopo' => $validation !== null
                ? array_values(array_unique(array_map(fn ($finding) => $finding->category, $validation->outOfScope)))
                : [],
            'avisos_validacao' => $validation->warnings ?? [],
            'avisos_importador' => $warnings,
            'detalhe_tentativas' => $attempts,
        ];
    }

    private function truncate(string $text): string
    {
        return mb_strlen($text) > self::MAX_ERROR_LENGTH ? mb_substr($text, 0, self::MAX_ERROR_LENGTH) . '…' : $text;
    }
}
