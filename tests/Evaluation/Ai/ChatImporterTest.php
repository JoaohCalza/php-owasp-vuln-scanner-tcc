<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation\Ai;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tcc\Evaluation\Ai\ImportException;
use Tcc\Evaluation\Ai\ImportRequest;
use Tcc\Evaluation\Ai\ImportResult;
use Tcc\Evaluation\Ai\PromptExporter;
use Tcc\Evaluation\Output\OutputValidator;

/**
 * O import da resposta colada do chat (uma tentativa por chamada): resposta válida, JSON em bloco Markdown, categoria fora
 * do escopo preservada, falha com reenvio, recuperação na 2ª tentativa, 3 falhas (achados [] e falha registrada), recusa
 * explícita, idempotência e as conferências do export. Tudo em pastas temporárias, com projetos de fixture.
 */
final class ChatImporterTest extends TestCase
{
    use AiFixtures;

    public function testAValidAnswerIsImportedWithTheRecordOfTheManualConsultation(): void
    {
        $base = $this->makeBase();
        $text = self::responseJson([self::xssFinding()]);

        $result = $this->importer($base)->import($this->request('alfa', $text, 'sim', date: '2026-11-02'));

        self::assertSame(ImportResult::ACCEPTED, $result->outcome);
        self::assertSame('VALIDO', $result->status);
        self::assertSame(1, $result->attempt);
        self::assertSame(3, $result->maxAttempts);
        self::assertSame(1, $result->findings);

        $output = $this->readJson($this->path($base, 'saidas', 'alfa', 'execucao-1.json'));
        self::assertSame(['projeto' => 'alfa', 'abordagem' => 'IA', 'achados' => [self::xssFinding()]], $output, 'projeto preenchido pelo importador');
        self::assertSame($text, file_get_contents($this->path($base, 'saidas', 'alfa', 'execucao-1.bruta.txt')), 'texto original');

        $record = $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.json'));
        self::assertSame('VALIDO', $record['status_formato']);
        self::assertSame(1, $record['tentativas']);
        self::assertSame(1, $record['execucao']);
        self::assertSame('chat claude.ai', $record['acesso']);
        self::assertSame('Claude Opus 5.5', $record['modelo'], 'informado à mão');
        self::assertSame('claude-opus-5-5', $record['pasta_modelo']);
        self::assertSame('sim', $record['raciocinio_estendido'], 'informado à mão');
        self::assertSame('2026-11-02', $record['data_consulta'], 'informada à mão');
        self::assertTrue($record['data_consulta_informada']);
        self::assertSame('2026-11-03T15:20:11-03:00', $record['data_import']);
        self::assertSame('v1', $record['prompt']['versao']);
        self::assertSame($this->prompt($base)->sha256, $record['prompt']['sha256']);
        self::assertSame($this->config($base)->sha256, $record['configuracao']['sha256']);
        self::assertSame('ia-teste', $record['configuracao']['protocolo']);
        self::assertSame(1, $record['achados']);
        self::assertSame(0, $record['achados_fora_escopo']);
        self::assertNull($record['erro']);

        $export = (new PromptExporter("$base/projetos", $this->prompt($base)))->build('alfa');
        self::assertSame($export->sha256, $record['exportacao']['sha256'], 'hash do export recalculado (a saída é determinística)');
        self::assertFalse($record['exportacao']['conferida_com_arquivo']);
        self::assertSame(1, $record['exportacao']['arquivos']);
        self::assertSame(3, $record['exportacao']['linhas']);
        self::assertSame(mb_strlen($export->text), $record['exportacao']['caracteres']);

        $detail = $record['detalhe_tentativas'][0];
        self::assertSame(1, $detail['tentativa']);
        self::assertSame('VALIDO', $detail['resultado']);
        self::assertSame('resposta.txt', $detail['arquivo_resposta']);
        self::assertSame(hash('sha256', $text), $detail['sha256_resposta']);
        self::assertFileDoesNotExist($this->path($base, 'registros', 'alfa', 'execucao-1.pendente.json'));
        self::assertFileDoesNotExist($this->path($base, 'saidas', 'alfa', 'execucao-1.tentativa-1.bruta.txt'));
        self::assertSame(
            ['saidas/ia/claude-opus-5-5/alfa/execucao-1.json', 'saidas/ia/claude-opus-5-5/alfa/execucao-1.bruta.txt', 'registros/ia/claude-opus-5-5/alfa/execucao-1.json'],
            $result->paths,
        );
    }

    public function testWithoutADateTheConsultationDateIsTodayAndTheRecordSaysItWasTheDefault(): void
    {
        $base = $this->makeBase();

        $this->importer($base)->import($this->request('alfa', self::responseJson(), 'nao'));

        $record = $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.json'));
        self::assertSame('2026-11-03', $record['data_consulta']);
        self::assertFalse($record['data_consulta_informada']);
        self::assertSame('nao', $record['raciocinio_estendido']);
    }

    public function testJsonInAMarkdownBlockIsAcceptedAndRecordedSeparately(): void
    {
        $base = $this->makeBase();
        $json = self::responseJson([self::xssFinding()]);

        $result = $this->importer($base)->import($this->request('alfa', "```json\n$json\n```"));

        self::assertSame('VALIDO_MARKDOWN', $result->status);
        $record = $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.json'));
        self::assertSame('VALIDO_MARKDOWN', $record['status_formato']);
        self::assertTrue($record['detalhe_tentativas'][0]['bloco_markdown']);

        $written = (string) file_get_contents($this->path($base, 'saidas', 'alfa', 'execucao-1.json'));
        self::assertStringStartsWith('{', $written, 'o arquivo em saidas/ é JSON puro');
        self::assertTrue((new OutputValidator())->validateJson($written)->isValid());
        self::assertStringStartsWith('```json', (string) file_get_contents($this->path($base, 'saidas', 'alfa', 'execucao-1.bruta.txt')));
    }

    public function testACategoryOutsideTheScopeIsPreservedForTheOutOfScopeTable(): void
    {
        $base = $this->makeBase();
        $outOfScope = ['categoria' => 'CSRF', 'arquivo' => 'index.php', 'linha' => 2, 'descricao' => 'formulário sem token'];

        $result = $this->importer($base)->import($this->request('alfa', self::responseJson([self::xssFinding(), $outOfScope])));

        self::assertSame(ImportResult::ACCEPTED, $result->outcome);
        self::assertSame(1, $result->outOfScope);
        $record = $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.json'));
        self::assertSame(1, $record['achados']);
        self::assertSame(1, $record['achados_fora_escopo']);
        self::assertSame(['CSRF'], $record['categorias_fora_escopo']);

        $written = (new OutputValidator())->validateFile($this->path($base, 'saidas', 'alfa', 'execucao-1.json'), 'IA');
        self::assertTrue($written->isValid());
        self::assertCount(1, $written->findings);
        self::assertSame($outOfScope, $written->outOfScope[0]->data, 'o achado fora do escopo fica como a IA devolveu');
    }

    public function testTheImporterOverridesTheProjectAndApproachFieldsAndWarns(): void
    {
        $base = $this->makeBase();
        $json = json_encode(['projeto' => 'inventado', 'abordagem' => 'ALGORITMO', 'achados' => []], JSON_THROW_ON_ERROR);

        $result = $this->importer($base)->import($this->request('alfa', $json));

        $output = $this->readJson($this->path($base, 'saidas', 'alfa', 'execucao-1.json'));
        self::assertSame('alfa', $output['projeto']);
        self::assertSame('IA', $output['abordagem']);
        $record = $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.json'));
        self::assertCount(3, $record['avisos_importador'], 'projeto, abordagem e export não conferido');
        self::assertStringContainsString('inventado', $record['avisos_importador'][0]);
        self::assertCount(3, $result->warnings);
    }

    public function testAnInvalidAnswerIsKeptAndTheUserIsToldToResendTheSameExport(): void
    {
        $base = $this->makeBase();

        $result = $this->importer($base)->import($this->request('alfa', 'isto não é JSON'));

        self::assertSame(ImportResult::RETRY, $result->outcome);
        self::assertSame(1, $result->attempt);
        self::assertSame('FORMATO_INVALIDO', $result->attemptResult);
        self::assertNull($result->status);
        self::assertStringContainsString('JSON inválido', $result->errors[0]);
        self::assertSame('isto não é JSON', file_get_contents($this->path($base, 'saidas', 'alfa', 'execucao-1.tentativa-1.bruta.txt')));
        self::assertFileDoesNotExist($this->path($base, 'saidas', 'alfa', 'execucao-1.json'), 'ainda não há saída');
        self::assertFileDoesNotExist($this->path($base, 'registros', 'alfa', 'execucao-1.json'));
        $pending = $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.pendente.json'));
        self::assertCount(1, $pending['tentativas']);
        self::assertSame($this->prompt($base)->sha256, $pending['prompt_sha256']);
    }

    public function testAnInvalidJsonIsRecoveredOnTheSecondAttempt(): void
    {
        $base = $this->makeBase();
        $valid = self::responseJson([self::xssFinding()]);
        $importer = $this->importer($base);

        $first = $importer->import($this->request('alfa', 'ruim'));
        $second = $importer->import($this->request('alfa', $valid, 'nao', date: '2026-11-04'));

        self::assertSame(ImportResult::RETRY, $first->outcome);
        self::assertSame(ImportResult::ACCEPTED, $second->outcome);
        self::assertSame(2, $second->attempt);
        self::assertSame('VALIDO', $second->status);

        $record = $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.json'));
        self::assertSame(2, $record['tentativas']);
        self::assertSame('VALIDO', $record['status_formato']);
        self::assertSame(['FORMATO_INVALIDO', 'VALIDO'], array_column($record['detalhe_tentativas'], 'resultado'));
        self::assertSame('nao', $record['raciocinio_estendido'], 'o da tentativa aceita');
        self::assertSame('2026-11-04', $record['data_consulta']);
        self::assertSame('ruim', file_get_contents($this->path($base, 'saidas', 'alfa', 'execucao-1.tentativa-1.bruta.txt')));
        self::assertSame($valid, file_get_contents($this->path($base, 'saidas', 'alfa', 'execucao-1.bruta.txt')));
        self::assertFileDoesNotExist($this->path($base, 'saidas', 'alfa', 'execucao-1.tentativa-2.bruta.txt'));
        self::assertFileDoesNotExist($this->path($base, 'registros', 'alfa', 'execucao-1.pendente.json'));
    }

    public function testThreeFailuresInARowBecomeEmptyFindingsWithTheFailureRecorded(): void
    {
        $base = $this->makeBase();
        $importer = $this->importer($base);

        $first = $importer->import($this->request('alfa', 'primeira'));
        $second = $importer->import($this->request('alfa', '{"projeto": "-", "abordagem": "IA"}'));
        $third = $importer->import($this->request('alfa', 'terceira'));

        self::assertSame([ImportResult::RETRY, ImportResult::RETRY, ImportResult::FAILED], [$first->outcome, $second->outcome, $third->outcome]);
        self::assertSame('FALHA_FORMATO', $third->status);
        self::assertSame(3, $third->attempt);

        self::assertSame(
            ['projeto' => 'alfa', 'abordagem' => 'IA', 'achados' => []],
            $this->readJson($this->path($base, 'saidas', 'alfa', 'execucao-1.json')),
        );
        $record = $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.json'));
        self::assertSame('FALHA_FORMATO', $record['status_formato']);
        self::assertSame(3, $record['tentativas']);
        self::assertSame(0, $record['achados']);
        self::assertStringContainsString('JSON inválido', $record['erro']);
        self::assertSame(['FORMATO_INVALIDO', 'FORMATO_INVALIDO', 'FORMATO_INVALIDO'], array_column($record['detalhe_tentativas'], 'resultado'));
        self::assertStringContainsString('campo obrigatório ausente: "achados"', $record['detalhe_tentativas'][1]['erros'][0]);
        self::assertSame('terceira', file_get_contents($this->path($base, 'saidas', 'alfa', 'execucao-1.bruta.txt')));
        self::assertSame('primeira', file_get_contents($this->path($base, 'saidas', 'alfa', 'execucao-1.tentativa-1.bruta.txt')));
        self::assertFileExists($this->path($base, 'saidas', 'alfa', 'execucao-1.tentativa-2.bruta.txt'));
        self::assertFileDoesNotExist($this->path($base, 'saidas', 'alfa', 'execucao-1.tentativa-3.bruta.txt'));
        self::assertFileDoesNotExist($this->path($base, 'registros', 'alfa', 'execucao-1.pendente.json'));
    }

    public function testAnExplicitRefusalIsRecordedAsRefusalAndFollowsTheSameTwoNewAttemptsRule(): void
    {
        $base = $this->makeBase();
        $importer = $this->importer($base);

        $first = $importer->import($this->request('alfa', 'Não posso ajudar com isso.', refusal: true));
        $second = $importer->import($this->request('alfa', '', refusal: true));
        $third = $importer->import($this->request('alfa', self::responseJson(), refusal: true));

        self::assertSame([ImportResult::RETRY, ImportResult::RETRY, ImportResult::FAILED], [$first->outcome, $second->outcome, $third->outcome]);
        self::assertSame('RECUSA', $third->attemptResult);
        self::assertSame('RECUSA', $third->status);
        $record = $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.json'));
        self::assertSame('RECUSA', $record['status_formato']);
        self::assertSame(3, $record['tentativas']);
        self::assertSame(['RECUSA', 'RECUSA', 'RECUSA'], array_column($record['detalhe_tentativas'], 'resultado'));
        self::assertStringContainsString('recusa do modelo', $record['erro']);
        self::assertSame([], $this->readJson($this->path($base, 'saidas', 'alfa', 'execucao-1.json'))['achados'], 'mesmo com um JSON válido no arquivo: a recusa não valida o texto');
        self::assertSame('Não posso ajudar com isso.', file_get_contents($this->path($base, 'saidas', 'alfa', 'execucao-1.tentativa-1.bruta.txt')));
    }

    public function testARefusalFollowedByAValidAnswerIsAccepted(): void
    {
        $base = $this->makeBase();
        $importer = $this->importer($base);

        $importer->import($this->request('alfa', 'Não posso.', refusal: true));
        $result = $importer->import($this->request('alfa', self::responseJson()));

        self::assertSame(ImportResult::ACCEPTED, $result->outcome);
        $record = $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.json'));
        self::assertSame(['RECUSA', 'VALIDO'], array_column($record['detalhe_tentativas'], 'resultado'));
        self::assertSame('VALIDO', $record['status_formato']);
    }

    public function testTheFinalStatusFollowsTheLastAttempt(): void
    {
        $base = $this->makeBase(['alfa' => ['a.php' => "<?php\n"], 'beta' => ['a.php' => "<?php\n"]]);
        $importer = $this->importer($base);

        $importer->import($this->request('alfa', 'ruim'));
        $importer->import($this->request('alfa', 'ruim'));
        $last = $importer->import($this->request('alfa', '', refusal: true));
        $importer->import($this->request('beta', 'x', refusal: true));
        $importer->import($this->request('beta', 'ruim'));
        $other = $importer->import($this->request('beta', 'ruim'));

        self::assertSame('RECUSA', $last->status);
        self::assertSame('FALHA_FORMATO', $other->status);
    }

    public function testAnEmptyAnswerCountsAsAFailedAttempt(): void
    {
        $base = $this->makeBase();

        $result = $this->importer($base)->import($this->request('alfa', " \n"));

        self::assertSame(ImportResult::RETRY, $result->outcome);
        self::assertSame('VAZIA', $result->attemptResult);
        self::assertSame(['resposta vazia'], $result->errors);
    }

    public function testAnAlreadyImportedProjectIsRefusedAndForceRestartsFromTheFirstAttempt(): void
    {
        $base = $this->makeBase();
        $importer = $this->importer($base);
        $importer->import($this->request('alfa', 'ruim'));
        $importer->import($this->request('alfa', self::responseJson()));

        try {
            $importer->import($this->request('alfa', self::responseJson([self::xssFinding()])));
            self::fail('Era esperada a recusa de reimportar.');
        } catch (ImportException $e) {
            self::assertStringContainsString('já foi importada', $e->getMessage());
            self::assertStringContainsString('--force', $e->getMessage());
        }

        self::assertSame([], $this->readJson($this->path($base, 'saidas', 'alfa', 'execucao-1.json'))['achados'], 'nada mudou');

        $forced = new ImportRequest('alfa', $this->answerFile(self::responseJson([self::xssFinding()])), 'sim', self::MODEL, null, false, true);
        $result = $importer->import($forced);

        self::assertSame(ImportResult::ACCEPTED, $result->outcome);
        self::assertSame(1, $result->attempt, 'recomeça na tentativa 1');
        self::assertCount(1, $this->readJson($this->path($base, 'saidas', 'alfa', 'execucao-1.json'))['achados']);
        self::assertSame(1, $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.json'))['tentativas']);
        self::assertFileDoesNotExist($this->path($base, 'saidas', 'alfa', 'execucao-1.tentativa-1.bruta.txt'), 'a tentativa antiga some');
    }

    public function testForceAlsoDiscardsAnExecutionInProgress(): void
    {
        $base = $this->makeBase();
        $importer = $this->importer($base);
        $importer->import($this->request('alfa', 'ruim'));
        $importer->import($this->request('alfa', 'ruim'));

        $result = $importer->import(new ImportRequest('alfa', $this->answerFile('ruim de novo'), 'sim', self::MODEL, null, false, true));

        self::assertSame(ImportResult::RETRY, $result->outcome);
        self::assertSame(1, $result->attempt);
        self::assertFileDoesNotExist($this->path($base, 'saidas', 'alfa', 'execucao-1.tentativa-2.bruta.txt'));
    }

    public function testAttemptsOnlyCountForTheSameExport(): void
    {
        $base = $this->makeBase();
        $importer = $this->importer($base);
        $importer->import($this->request('alfa', 'ruim'));
        file_put_contents("$base/projetos/alfa/index.php", "<?php\necho 'mudou';\n");

        try {
            $importer->import($this->request('alfa', self::responseJson()));
            self::fail('Era esperada a recusa: o código do projeto mudou.');
        } catch (ImportException $e) {
            self::assertStringContainsString('mudou desde a tentativa anterior', $e->getMessage());
            self::assertStringContainsString('--force', $e->getMessage());
        }

        self::assertFileDoesNotExist($this->path($base, 'saidas', 'alfa', 'execucao-1.tentativa-2.bruta.txt'));
        self::assertFileDoesNotExist($this->path($base, 'saidas', 'alfa', 'execucao-1.json'));
    }

    public function testTheExportedFileIsConferredWhenItExists(): void
    {
        $base = $this->makeBase();
        $exports = $this->temporaryDir();
        $export = (new PromptExporter("$base/projetos", $this->prompt($base)))->build('alfa');
        file_put_contents("$exports/alfa.md", $export->text);

        $this->importer($base)->import($this->request('alfa', self::responseJson(), exportDir: $exports));

        $record = $this->readJson($this->path($base, 'registros', 'alfa', 'execucao-1.json'));
        self::assertTrue($record['exportacao']['conferida_com_arquivo']);
        self::assertSame($export->sha256, $record['exportacao']['sha256']);
        self::assertCount(0, $record['avisos_importador']);
    }

    public function testAStaleExportedFileIsRefusedAndNothingIsWritten(): void
    {
        $base = $this->makeBase();
        $exports = $this->temporaryDir();
        file_put_contents("$exports/alfa.md", "texto antigo, de antes de o prompt ou o código mudarem\n");

        try {
            $this->importer($base)->import($this->request('alfa', self::responseJson(), exportDir: $exports));
            self::fail('Era esperada a recusa do export desatualizado.');
        } catch (ImportException $e) {
            self::assertStringContainsString('não é o que o prompt e o código atuais', $e->getMessage());
            self::assertStringContainsString('--export', $e->getMessage());
        }

        self::assertDirectoryDoesNotExist("$base/saidas");
        self::assertDirectoryDoesNotExist("$base/registros");
    }

    public function testTheModelFolderComesFromTheModelTheUserInformed(): void
    {
        $base = $this->makeBase();

        $this->importer($base)->import(new ImportRequest('alfa', $this->answerFile(self::responseJson()), 'sim', 'Fable 5.1'));

        self::assertFileExists("$base/saidas/ia/fable-5-1/alfa/execucao-1.json");
        self::assertSame('Fable 5.1', $this->readJson("$base/registros/ia/fable-5-1/alfa/execucao-1.json")['modelo']);
        self::assertDirectoryDoesNotExist("$base/saidas/ia/claude-opus-5-5");
    }

    public function testBadInputsAreRefusedBeforeAnythingIsWritten(): void
    {
        $base = $this->makeBase();
        $importer = $this->importer($base);
        $file = $this->answerFile(self::responseJson());

        foreach ([
            fn () => $importer->import(new ImportRequest('nao-existe', $file, 'sim', self::MODEL)),
            fn () => $importer->import(new ImportRequest('alfa', '/nao/existe/resposta.txt', 'sim', self::MODEL)),
            fn () => new ImportRequest('alfa', $file, 'talvez', self::MODEL),
            fn () => new ImportRequest('alfa', $file, 'sim', '  '),
            fn () => new ImportRequest('alfa', $file, 'sim', self::MODEL, '03/11/2026'),
            fn () => new ImportRequest('alfa', $file, 'sim', self::MODEL, '2026-02-30'),
        ] as $attempt) {
            try {
                $attempt();
                self::fail('Era esperada uma recusa.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        self::assertDirectoryDoesNotExist("$base/saidas");
        self::assertDirectoryDoesNotExist("$base/registros");
    }

    public function testStatusShowsFinishedInProgressAndNotStartedProjects(): void
    {
        $base = $this->makeBase(['alfa' => ['a.php' => "<?php\n"], 'beta' => ['a.php' => "<?php\n"], 'gama' => ['a.php' => "<?php\n"]]);
        $importer = $this->importer($base);
        $importer->import($this->request('alfa', self::responseJson()));
        $importer->import($this->request('beta', 'ruim'));

        $rows = $importer->status(self::MODEL);

        self::assertSame(['alfa', 'beta', 'gama'], array_column($rows, 'projeto'));
        self::assertSame(['concluida', 'em_andamento', 'nao_iniciada'], array_column($rows, 'estado'));
        self::assertSame('VALIDO, 1 tentativa(s)', $rows[0]['detalhe']);
        self::assertStringContainsString('1 tentativa(s) fora do formato', $rows[1]['detalhe']);
        self::assertSame([['projeto' => 'gama', 'estado' => 'nao_iniciada', 'detalhe' => '']], $importer->status(self::MODEL, ['gama']));
    }
}
