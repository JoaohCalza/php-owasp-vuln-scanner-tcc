<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tcc\Evaluation\AlgorithmBatchRunner;

/**
 * bin/run-algorithm: ordem determinística, idempotência, --force, registro de versões/commit/duração/stderr e falhas.
 * O bin/analyze é trocado por um script falso com o mesmo contrato (JSON no stdout, avisos no stderr, código 1 quando
 * a análise falha), para o teste não depender da detecção (tarefas 01 e 02).
 */
final class AlgorithmBatchRunnerTest extends TestCase
{
    use TemporaryDirectory;

    private const FAKE_ANALYZE = <<<'PHP'
        <?php
        [, $dir, $name] = $argv;
        if ($name === 'quebrado') {
            fwrite(STDERR, "erro simulado\n");
            exit(1);
        }
        if ($name === 'b-projeto') {
            fwrite(STDERR, "aviso: lib.php tem erro de sintaxe e foi ignorado\n");
        }
        if ($name === 'invalido') {
            echo '{"projeto": "invalido"}';
            exit(0);
        }
        echo json_encode(['projeto' => $name, 'abordagem' => 'ALGORITMO', 'achados' => [[
            'categoria' => 'XSS', 'cwe' => 79, 'owasp' => 'A05', 'arquivo' => 'index.php', 'linha' => 2,
            'severidade' => 'ALTA', 'confianca' => 'ALTA', 'origem' => ['arquivo' => 'index.php', 'linha' => 1],
            'descricao' => is_file("$dir/index.php") ? 'ok' : 'sem index', 'recomendacao' => 'x',
        ]]], JSON_PRETTY_PRINT), "\n";
        PHP;

    private string $base;
    private int $versionCalls = 0;

    protected function setUp(): void
    {
        $this->base = $this->temporaryDir();
        self::writeFiles($this->base, [
            'projetos/b-projeto/index.php' => "<?php\necho 1;\n",
            'projetos/a-projeto/index.php' => "<?php\necho 1;\n",
            'projetos/FONTES.md' => "# fontes\n",
            'analyze-falso.php' => self::FAKE_ANALYZE,
        ]);
    }

    public function testRunsEveryProjectInOrderAndRecordsTheEnvironment(): void
    {
        $log = [];
        $summary = $this->runner()->run(false, null, function (string $line) use (&$log): void {
            $log[] = $line;
        });

        self::assertSame(['executados' => ['a-projeto', 'b-projeto'], 'pulados' => [], 'falhas' => []], $summary);
        self::assertStringStartsWith('a-projeto: ok (', $log[0]);
        self::assertStringEndsWith('1 achado(s))', $log[0]);
        self::assertStringEndsWith('avisos no stderr, guardados no registro)', $log[1]);
        self::assertSame(1, $this->versionCalls, 'versões lidas uma vez por lote');

        $withWarning = json_decode((string) file_get_contents("$this->base/registros/algoritmo/b-projeto.json"), true);
        self::assertSame('SUCESSO', $withWarning['status']);
        self::assertSame(0, $withWarning['codigo_saida']);
        self::assertSame('aviso: lib.php tem erro de sintaxe e foi ignorado', $withWarning['stderr']);

        $output = (string) file_get_contents("$this->base/saidas/algoritmo/a-projeto.json");
        self::assertSame('a-projeto', json_decode($output, true)['projeto']);
        self::assertSame('ok', json_decode($output, true)['achados'][0]['descricao'], 'recebe a pasta do projeto');

        $record = json_decode((string) file_get_contents("$this->base/registros/algoritmo/a-projeto.json"), true);
        self::assertSame('SUCESSO', $record['status']);
        self::assertSame('abc123', $record['commit']);
        self::assertFalse($record['alteracoes_nao_commitadas']);
        self::assertSame(PHP_VERSION, $record['php']);
        self::assertSame(['psalm' => 'Psalm 9', 'phpstan' => 'PHPStan 9'], $record['versoes_ferramentas']);
        self::assertSame('php bin/analyze projetos/a-projeto a-projeto', $record['comando']);
        self::assertIsInt($record['duracao_ms']);
        self::assertSame(0, $record['codigo_saida']);
        self::assertSame('', $record['stderr']);
        self::assertNull($record['erro']);
        self::assertSame(hash('sha256', $output), $record['sha256_saida'], 'a saída é gravada byte a byte');
        self::assertSame(1, $record['achados']);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', $record['data']);
    }

    public function testIsIdempotentAndForceRedoes(): void
    {
        $noLog = static function (string $line): void {
        };
        $this->runner()->run(false, null, $noLog);
        $this->versionCalls = 0;

        $summary = $this->runner()->run(false, null, $noLog);
        self::assertSame(['a-projeto', 'b-projeto'], $summary['pulados']);
        self::assertSame(0, $this->versionCalls, 'nada para rodar, nada é consultado');

        $summary = $this->runner()->run(true, ['b-projeto'], $noLog);
        self::assertSame(['executados' => ['b-projeto'], 'pulados' => [], 'falhas' => []], $summary);
    }

    public function testFailuresAreRecordedAndLeaveNoOutput(): void
    {
        self::writeFiles($this->base, [
            'projetos/quebrado/index.php' => "<?php\n",
            'projetos/invalido/index.php' => "<?php\n",
            'saidas/algoritmo/quebrado.json' => '{"saída antiga": true}',
        ]);
        $noLog = static function (string $line): void {
        };

        $summary = $this->runner()->run(true, ['invalido', 'quebrado'], $noLog);

        self::assertSame(['executados' => [], 'pulados' => [], 'falhas' => ['invalido', 'quebrado']], $summary);
        self::assertFileDoesNotExist("$this->base/saidas/algoritmo/quebrado.json", 'saída antiga apagada');
        self::assertFileDoesNotExist("$this->base/saidas/algoritmo/invalido.json");

        $broken = json_decode((string) file_get_contents("$this->base/registros/algoritmo/quebrado.json"), true);
        self::assertSame('FALHA', $broken['status']);
        self::assertSame('bin/analyze terminou com código 1: erro simulado', $broken['erro']);
        self::assertSame(1, $broken['codigo_saida']);
        self::assertSame('erro simulado', $broken['stderr']);
        self::assertNull($broken['saida']);
        self::assertNull($broken['sha256_saida']);

        $invalid = json_decode((string) file_get_contents("$this->base/registros/algoritmo/invalido.json"), true);
        self::assertStringContainsString('saída fora do formato', $invalid['erro']);
    }

    public function testUnknownProject(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->runner()->run(false, ['nao-existe'], static function (string $line): void {
        });
    }

    private function runner(): AlgorithmBatchRunner
    {
        return new AlgorithmBatchRunner(
            $this->base,
            [PHP_BINARY, "$this->base/analyze-falso.php"],
            function (): array {
                $this->versionCalls++;

                return ['psalm' => 'Psalm 9', 'phpstan' => 'PHPStan 9'];
            },
            static fn (): array => ['commit' => 'abc123', 'alteracoes_nao_commitadas' => false],
        );
    }
}
