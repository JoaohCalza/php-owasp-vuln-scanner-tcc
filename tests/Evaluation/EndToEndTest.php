<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation;

use PHPUnit\Framework\TestCase;
use Tcc\Evaluation\Evaluator;
use Tcc\Evaluation\Process;
use Tcc\Evaluation\Report\ReportWriter;

/**
 * Ponta a ponta sobre o mini-dataset de tests/Fixtures/evaluation/mini-dataset (2 projetos, algoritmo + 3 execuções de
 * uma IA fictícia "modelo-teste"). Todos os valores esperados foram calculados à mão a partir dos JSONs da fixture:
 *
 * GABARITO
 *   loja (faixa P, 59 linhas, fonte "Fixture A"): L1 SQLi inc/db.php:9 (entre arquivos, origem index.php:5) ·
 *     L2 XSS busca.php:6 · L3 CMD admin/backup.php:6 · L4 CRED inc/config.php:4.
 *     Casos seguros: index.php:9 XSS, busca.php:13 XSS (cast), busca.php:14 XSS (htmlspecialchars).
 *   portal (faixa M, 525 linhas, fonte "Fixture B"): P1 FI index.php:5 · P2 PT lib/arquivos.php:6 (entre arquivos,
 *     origem download.php:4) · P3 CODE calculadora.php:4 · P4 CRIPTO lib/cripto.php:4 · P5 CRIPTO lib/cripto.php:6.
 *     Casos seguros: calculadora.php:5 XSS, lib/cripto.php:13 CRIPTO (md5 de checksum).
 *
 * ALGORITMO
 *   loja: #1 SQLi db.php:9 → VP L1 (origem certa) · #2 XSS busca.php:9 → VP L2 (exatamente +3) ·
 *     #3 CMD backup.php:2 → FP (−4 linhas; L3 vira FN) · #4 CRED config.php:4 → VP L4 ·
 *     #5 XSS busca.php:14 → FP no caso seguro "htmlspecialchars com ENT_QUOTES".        VP 3 · FP 2 · FN 1
 *   portal: #1 FI → VP P1 · #2 PT (origem download.php:4) → VP P2 · #3 CODE → VP P3 · #4 CRIPTO cripto.php:5 →
 *     VP P4 (empate a 1 linha de P4 e P5: fica o primeiro do gabarito; P5 vira FN) · #5 CMD calculadora.php:4 → FP +
 *     erro de classificação (local de P3, que já foi casado).                              VP 4 · FP 1 · FN 1
 *   Total: VP 7 · FP 3 · FN 2 → P 7/10 · R 7/9 · F1 14/19.
 *
 * IA, execução 1 (registro VALIDO na loja; sem registro no portal)
 *   loja: #1 SQLi "./inc/db.php":10 → VP L1 (normalização) · #2 XSS busca.php:6 → VP L2 · #3 XSS busca.php:7 →
 *     DUPLICATA de L2 · #4 CMD "admin\backup.php":6 → VP L3 · #5 CSRF → fora do escopo. L4 FN.   VP 3 · FP 0 · FN 1
 *   portal: #1 → VP P1 · #2 PT com origem lib/arquivos.php:4 → VP P2 (origem errada) · #3 → VP P3 ·
 *     #4 CRIPTO cripto.php:6 → VP P5 · #5 CRIPTO "portal/lib/cripto.php":4 → FP + 2 quase acertos (P4, P5); P4 FN ·
 *     #6 XSS download.php:6 com origem em lib/arquivos.php → FP com origem em outro arquivo.      VP 4 · FP 2 · FN 1
 *   Total: VP 7 · FP 2 · FN 2.
 * IA, execução 2 (VALIDO_MARKDOWN na loja, VALIDO no portal)
 *   loja: #1 SQLi db.php:9 com origem inc/db.php:8 → VP L1 (origem errada) · #2 XSS busca.php:10 → FP (+4 de L2,
 *     a 3 do caso seguro "cast (int)") · #3 CRED → VP L4 · #4 CODE backup.php:6 → FP + erro de classificação (L3 FN).
 *     L2 FN.                                                                                VP 2 · FP 2 · FN 2
 *   portal: #1 FI index.php:6 → VP P1 · #2 PT :7 (origem download.php:5) → VP P2 (origem certa) · #3 → VP P4 ·
 *     #4 → VP P5. P3 FN.                                                                    VP 4 · FP 0 · FN 1
 *   Total: VP 6 · FP 2 · FN 3.
 * IA, execução 3 (FALHA_FORMATO na loja → "achados": []; VALIDO no portal)
 *   loja: tudo FN.                                                                          VP 0 · FP 0 · FN 4
 *   portal: #1 → VP P1 · #2 → VP P2 (origem certa) · #3 → VP P3 · #4 CRIPTO cripto.php:13 → FP no caso seguro.
 *     P4, P5 FN.                                                                            VP 3 · FP 1 · FN 2
 *   Total: VP 3 · FP 1 · FN 6.
 */
final class EndToEndTest extends TestCase
{
    private const DATASET = __DIR__ . '/../Fixtures/evaluation/mini-dataset';
    private const REQUIRED_FILES = [
        'resumo.md', 'por_projeto.csv', 'por_categoria.csv', 'por_faixa.csv', 'por_fluxo.csv', 'concordancia.csv',
        'erros_classificacao.csv', 'fora_escopo.csv', 'duplicatas.csv', 'decisoes.csv',
    ];

    private static string $output;

    /** @var list<string> */
    private static array $written;

    public static function setUpBeforeClass(): void
    {
        self::$output = sys_get_temp_dir() . '/tcc-e2e-' . bin2hex(random_bytes(6));
        $result = (new Evaluator())->evaluate(self::DATASET);
        self::$written = (new ReportWriter())->write($result, self::$output, 'mini');
    }

    public static function tearDownAfterClass(): void
    {
        foreach (glob(self::$output . '/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir(self::$output);
    }

    public function testWritesEveryRequiredFile(): void
    {
        foreach (self::REQUIRED_FILES as $file) {
            self::assertFileExists(self::$output . "/$file");
            self::assertContains($file, self::$written);
        }

        self::assertFileExists(self::$output . '/metricas.json');
    }

    public function testAlgorithmPerProject(): void
    {
        $this->assertCounts('por_projeto', ['abordagem' => 'ALGORITMO', 'projeto' => 'loja'], 3, 2, 1, 3 / 5, 3 / 4, 6 / 9);
        $this->assertCounts('por_projeto', ['abordagem' => 'ALGORITMO', 'projeto' => 'portal'], 4, 1, 1, 4 / 5, 4 / 5, 8 / 10);

        $loja = self::row('por_projeto', ['abordagem' => 'ALGORITMO', 'projeto' => 'loja']);
        self::assertSame(['P', '59', '6', '4', '5', '1'], [$loja['faixa'], $loja['linhas'], $loja['arquivos'],
            $loja['itens_gabarito'], $loja['achados_validos'], $loja['fp_casos_seguros']]);
        self::assertSame('1', self::row('por_projeto', ['abordagem' => 'ALGORITMO', 'projeto' => 'portal'])['erros_classificacao']);
    }

    public function testAiPerProjectAndExecution(): void
    {
        $ai = ['abordagem' => 'IA', 'modelo' => 'modelo-teste'];
        $this->assertCounts('por_projeto', $ai + ['projeto' => 'loja', 'execucao' => '1'], 3, 0, 1, 1.0, 3 / 4, 6 / 7);
        $this->assertCounts('por_projeto', $ai + ['projeto' => 'loja', 'execucao' => '2'], 2, 2, 2, 2 / 4, 2 / 4, 4 / 8);
        $this->assertCounts('por_projeto', $ai + ['projeto' => 'loja', 'execucao' => '3'], 0, 0, 4, null, 0.0, 0.0);
        $this->assertCounts('por_projeto', $ai + ['projeto' => 'portal', 'execucao' => '1'], 4, 2, 1, 4 / 6, 4 / 5, 8 / 11);
        $this->assertCounts('por_projeto', $ai + ['projeto' => 'portal', 'execucao' => '2'], 4, 0, 1, 1.0, 4 / 5, 8 / 9);
        $this->assertCounts('por_projeto', $ai + ['projeto' => 'portal', 'execucao' => '3'], 3, 1, 2, 3 / 4, 3 / 5, 6 / 9);

        $statuses = array_map(
            fn (string $e) => self::row('por_projeto', $ai + ['projeto' => 'loja', 'execucao' => $e])['status_formato'],
            ['1', '2', '3'],
        );
        self::assertSame(['VALIDO', 'VALIDO_MARKDOWN', 'FALHA_FORMATO'], $statuses);
        self::assertSame('', self::row('por_projeto', $ai + ['projeto' => 'portal', 'execucao' => '1'])['status_formato']);

        // Média por projeto: a precision da loja é indefinida na execução 3, então a média também fica indefinida
        $mean = self::row('por_projeto', $ai + ['projeto' => 'loja', 'execucao' => 'media']);
        self::assertSame('', $mean['precision']);
        self::assertEqualsWithDelta((3 / 4 + 2 / 4 + 0) / 3, (float) $mean['recall'], 1e-4);
        self::assertEqualsWithDelta(5 / 3, (float) $mean['vp'], 1e-4);
    }

    public function testTotalsWithMeanAndSampleStandardDeviation(): void
    {
        $total = ['categoria' => 'TOTAL'];
        $this->assertCounts('por_categoria', $total + ['abordagem' => 'ALGORITMO'], 7, 3, 2, 7 / 10, 7 / 9, 14 / 19);

        $ai = $total + ['abordagem' => 'IA', 'modelo' => 'modelo-teste'];
        $this->assertCounts('por_categoria', $ai + ['execucao' => '1'], 7, 2, 2, 7 / 9, 7 / 9, 14 / 18);
        $this->assertCounts('por_categoria', $ai + ['execucao' => '2'], 6, 2, 3, 6 / 8, 6 / 9, 12 / 17);
        $this->assertCounts('por_categoria', $ai + ['execucao' => '3'], 3, 1, 6, 3 / 4, 3 / 9, 6 / 13);

        $f1 = [14 / 18, 12 / 17, 6 / 13];
        $expected = [
            'vp' => [16 / 3, sqrt(13 / 3)],                          // [7, 6, 3]
            'fp' => [5 / 3, sqrt(1 / 3)],                            // [2, 2, 1]
            'fn' => [11 / 3, sqrt(13 / 3)],                          // [2, 3, 6]
            'precision' => [41 / 54, sqrt(1 / 3888)],                // [7/9, 3/4, 3/4]
            'recall' => [16 / 27, sqrt(39) / 27],                    // [7/9, 6/9, 3/9]
            'f1' => [array_sum($f1) / 3, self::sampleDeviation($f1)],
        ];
        $mean = self::row('por_categoria', $ai + ['execucao' => 'media']);
        $deviation = self::row('por_categoria', $ai + ['execucao' => 'desvio_padrao']);

        foreach ($expected as $column => [$expectedMean, $expectedDeviation]) {
            self::assertEqualsWithDelta($expectedMean, (float) $mean[$column], 1e-4, "média de $column");
            self::assertEqualsWithDelta($expectedDeviation, (float) $deviation[$column], 1e-4, "desvio de $column");
        }
    }

    public function testPerCategory(): void
    {
        $algorithm = ['abordagem' => 'ALGORITMO'];
        $this->assertCounts('por_categoria', $algorithm + ['categoria' => 'XSS'], 1, 1, 0, 1 / 2, 1.0, 2 / 3);
        // FP pela categoria do achado: o CMD da loja (−4 linhas) e o CMD no local do CODE do portal
        $this->assertCounts('por_categoria', $algorithm + ['categoria' => 'COMMAND_INJECTION'], 0, 2, 1, 0.0, 0.0, 0.0);
        $this->assertCounts('por_categoria', $algorithm + ['categoria' => 'CRIPTO_INSEGURA'], 1, 0, 1, 1.0, 1 / 2, 2 / 3);

        $ai = ['abordagem' => 'IA', 'modelo' => 'modelo-teste'];
        $this->assertCounts('por_categoria', $ai + ['categoria' => 'CODE_INJECTION', 'execucao' => '2'], 0, 1, 1, 0.0, 0.0, 0.0);
        $this->assertCounts('por_categoria', $ai + ['categoria' => 'SQL_INJECTION', 'execucao' => '3'], 0, 0, 1, null, 0.0, 0.0);
        self::assertSame('', self::row('por_categoria', $ai + ['categoria' => 'SQL_INJECTION', 'execucao' => 'media'])['precision']);
        // CRIPTO: [VP 1 FP 1 FN 1], [2, 0, 0], [0, 1, 2] → P [1/2, 1, 0]
        $crypto = self::row('por_categoria', $ai + ['categoria' => 'CRIPTO_INSEGURA', 'execucao' => 'desvio_padrao']);
        self::assertEqualsWithDelta(0.5, (float) $crypto['precision'], 1e-4);
        self::assertEqualsWithDelta(1.0, (float) $crypto['vp'], 1e-4);
    }

    public function testPerBandAndPerSource(): void
    {
        foreach (['por_faixa' => ['faixa', 'P', 'M'], 'por_fonte' => ['fonte', 'Fixture A', 'Fixture B']] as $table => [$key, $first, $second]) {
            $this->assertCounts($table, ['abordagem' => 'ALGORITMO', $key => $first], 3, 2, 1, 3 / 5, 3 / 4, 6 / 9);
            $this->assertCounts($table, ['abordagem' => 'ALGORITMO', $key => $second], 4, 1, 1, 4 / 5, 4 / 5, 8 / 10);
            $this->assertCounts($table, ['abordagem' => 'IA', 'execucao' => '2', $key => $first], 2, 2, 2, 1 / 2, 1 / 2, 1 / 2);
        }

        $this->assertCounts('por_faixa', ['abordagem' => 'ALGORITMO', 'faixa' => 'G'], 0, 0, 0, null, null, null);
        self::assertSame('0', self::row('por_faixa', ['abordagem' => 'ALGORITMO', 'faixa' => 'G'])['projetos']);
        self::assertSame('525', self::row('por_faixa', ['abordagem' => 'ALGORITMO', 'faixa' => 'M'])['linhas']);
    }

    public function testPerFlowAndOriginAccuracy(): void
    {
        $sameFile = self::row('por_fluxo', ['abordagem' => 'ALGORITMO', 'fluxo' => 'mesmo_arquivo']);
        self::assertSame(['7', '5', '2', '', '', '3'], [$sameFile['itens_gabarito'], $sameFile['vp'], $sameFile['fn'],
            $sameFile['origem_correta'], $sameFile['acerto_origem'], $sameFile['fp_por_origem_do_achado']]);
        self::assertEqualsWithDelta(5 / 7, (float) $sameFile['recall'], 1e-4);

        $crossFile = self::row('por_fluxo', ['abordagem' => 'ALGORITMO', 'fluxo' => 'entre_arquivos']);
        self::assertSame(['2', '2', '0', '1.0000', '2', '1.0000', '0'], [$crossFile['itens_gabarito'], $crossFile['vp'],
            $crossFile['fn'], $crossFile['recall'], $crossFile['origem_correta'], $crossFile['acerto_origem'],
            $crossFile['fp_por_origem_do_achado']]);

        $ai = ['abordagem' => 'IA', 'fluxo' => 'entre_arquivos'];
        // Execução 1: L1 com origem certa, P2 com origem em lib/arquivos.php (errada); o XSS do download.php é FP
        // com origem em outro arquivo
        self::assertSame(['2', '1', '0.5000', '1'], self::pick(self::row('por_fluxo', $ai + ['execucao' => '1']),
            ['vp', 'origem_correta', 'acerto_origem', 'fp_por_origem_do_achado']));
        // Execução 2: L1 com origem inc/db.php:8 (errada); P2 com origem download.php:5 (a 1 linha: certa)
        self::assertSame(['2', '1', '0.5000'], self::pick(self::row('por_fluxo', $ai + ['execucao' => '2']),
            ['vp', 'origem_correta', 'acerto_origem']));
        // Execução 3: L1 é FN (falha de formato); P2 com origem certa
        self::assertSame(['1', '1', '0.5000', '1', '1.0000'], self::pick(self::row('por_fluxo', $ai + ['execucao' => '3']),
            ['vp', 'fn', 'recall', 'origem_correta', 'acerto_origem']));
        self::assertEqualsWithDelta(2 / 3, (float) self::row('por_fluxo', $ai + ['execucao' => 'media'])['acerto_origem'], 1e-4);
        self::assertEqualsWithDelta(
            (5 / 7 + 4 / 7 + 2 / 7) / 3,
            (float) self::row('por_fluxo', ['abordagem' => 'IA', 'fluxo' => 'mesmo_arquivo', 'execucao' => 'media'])['recall'],
            1e-4,
        );
    }

    public function testConcordanceByMajorityAndPerExecution(): void
    {
        $expected = [
            'L1' => ['1', '2', 'AMBOS'], 'L2' => ['1', '1', 'SO_ALGORITMO'], 'L3' => ['0', '1', 'NENHUMA'],
            'L4' => ['1', '1', 'SO_ALGORITMO'], 'P1' => ['1', '3', 'AMBOS'], 'P2' => ['1', '3', 'AMBOS'],
            'P3' => ['1', '2', 'AMBOS'], 'P4' => ['1', '1', 'SO_ALGORITMO'], 'P5' => ['0', '2', 'SO_IA'],
        ];

        foreach ($expected as $id => $values) {
            self::assertSame($values, self::pick(self::row('concordancia', ['id_gabarito' => $id]),
                ['algoritmo_vp', 'execucoes_ia_vp', 'classe']), $id);
        }

        $summary = fn (string $execution) => self::pick(
            self::row('concordancia_resumo', ['execucao' => $execution]),
            ['ambos', 'so_algoritmo', 'so_ia', 'nenhuma'],
        );
        self::assertSame(['4', '3', '1', '1'], $summary('maioria'));
        self::assertSame(['5', '2', '2', '0'], $summary('1'));
        self::assertSame(['5', '2', '1', '1'], $summary('2'));
        self::assertSame(['3', '4', '0', '2'], $summary('3'));
        self::assertSame(['4.3333', '2.6667', '1.0000', '1.0000'], $summary('media'));
        self::assertSame(['1.1547', '1.1547', '1.0000', '1.0000'], $summary('desvio_padrao'));
    }

    public function testSeverityAgreementMatrix(): void
    {
        $cells = [];

        foreach (self::csv('concordancia_severidade') as $row) {
            if ($row['quantidade'] !== '0') {
                $cells[] = "{$row['execucao']}:{$row['severidade_algoritmo']}>{$row['severidade_ia']}={$row['quantidade']}";
            }
        }

        self::assertSame([
            '1:CRITICA>CRITICA=3', '1:ALTA>ALTA=2',
            '2:CRITICA>CRITICA=1', '2:CRITICA>ALTA=1', '2:ALTA>ALTA=3',
            '3:CRITICA>CRITICA=2', '3:ALTA>MEDIA=1',
        ], $cells);
        self::assertCount(3 * 16, self::csv('concordancia_severidade'), 'a matriz 4 x 4 completa por execução');
    }

    public function testSecondaryMetricsAndAuditTables(): void
    {
        self::assertSame(['10', '0', '1', '0', '1', '0'], self::pick(self::row('secundarias', ['abordagem' => 'ALGORITMO']),
            ['achados_validos', 'duplicatas', 'erros_classificacao', 'fora_escopo', 'fp_casos_seguros', 'quase_acertos']));
        self::assertSame(['10', '1', '0', '1', '0', '2'], self::pick(self::row('secundarias', ['abordagem' => 'IA', 'execucao' => '1']),
            ['achados_validos', 'duplicatas', 'erros_classificacao', 'fora_escopo', 'fp_casos_seguros', 'quase_acertos']));

        self::assertSame(
            [['ALGORITMO', 'portal', 'COMMAND_INJECTION', 'P3', 'CODE_INJECTION', '1'], ['IA', 'loja', 'CODE_INJECTION', 'L3', 'COMMAND_INJECTION', '0']],
            array_map(fn (array $r) => self::pick($r, ['abordagem', 'projeto', 'categoria_achado', 'id_gabarito',
                'categoria_gabarito', 'item_casado_por_outro_achado']), self::csv('erros_classificacao')),
        );
        self::assertSame(
            [['1', 'loja', 'L2', '7', '3', '2']],
            array_map(fn (array $r) => self::pick($r, ['execucao', 'projeto', 'id_gabarito', 'linha_achado', 'indice_achado',
                'indice_achado_vp']), self::csv('duplicatas')),
        );
        self::assertSame(
            [['1', 'loja', '5', 'CSRF', '352', 'busca.php', '4']],
            array_map(fn (array $r) => self::pick($r, ['execucao', 'projeto', 'indice_achado', 'categoria', 'cwe', 'arquivo',
                'linha']), self::csv('fora_escopo')),
        );
        self::assertSame(
            [['portal/lib/cripto.php', 'P4', 'lib/cripto.php'], ['portal/lib/cripto.php', 'P5', 'lib/cripto.php']],
            array_map(fn (array $r) => self::pick($r, ['arquivo_achado', 'id_gabarito', 'arquivo_gabarito']), self::csv('quase_acertos')),
        );

        $format = fn (string $execution) => self::pick(self::row('formato_ia', ['execucao' => $execution]),
            ['projetos', 'validos', 'validos_markdown', 'falhas_formato', 'recusas', 'sem_registro', 'tentativas']);
        self::assertSame(['2', '1', '0', '0', '0', '1', '1'], $format('1'));
        self::assertSame(['2', '1', '1', '0', '0', '0', '3'], $format('2'));
        self::assertSame(['2', '1', '0', '1', '0', '0', '4'], $format('3'));
        self::assertSame(['6', '3', '1', '1', '0', '1', '8'], $format('total'));
        self::assertSame('0.1667', self::row('formato_ia', ['execucao' => 'total'])['taxa_falha_formato']);
    }

    /** Critério de aceite 2: cada VP, FP e FN de por_projeto.csv aparece em decisoes.csv. */
    public function testEveryCountIsTraceableInTheDecisions(): void
    {
        $decisions = [];

        foreach (self::csv('decisoes') as $row) {
            $key = "{$row['projeto']}|{$row['abordagem']}|{$row['modelo']}|{$row['execucao']}|{$row['resultado']}";
            $decisions[$key] = ($decisions[$key] ?? 0) + 1;
        }

        $checked = 0;

        foreach (self::csv('por_projeto') as $row) {
            if (!ctype_digit($row['execucao'])) {
                continue;
            }

            $prefix = "{$row['projeto']}|{$row['abordagem']}|{$row['modelo']}|{$row['execucao']}|";

            foreach (['VP' => 'vp', 'FP' => 'fp', 'FN' => 'fn', 'DUPLICATA' => 'duplicatas', 'FORA_ESCOPO' => 'fora_escopo'] as $outcome => $column) {
                self::assertSame((int) $row[$column], $decisions[$prefix . $outcome] ?? 0, $prefix . $outcome);
            }

            $checked++;
        }

        self::assertSame(8, $checked, '2 projetos x (algoritmo + 3 execuções)');
        // 9 itens em cada uma das 4 execuções (VP ou FN) + FPs (algoritmo 3, IA 2, 2 e 1) + 1 duplicata + 1 fora do escopo
        self::assertCount(9 * 4 + (3 + 2 + 2 + 1) + 1 + 1, self::csv('decisoes'));
    }

    public function testDecisionsOfTheSubtleCases(): void
    {
        $decision = fn (array $filter) => self::pick(self::row('decisoes', $filter), ['linha_gabarito', 'linha_achado',
            'resultado', 'distancia', 'arquivo_informado', 'erro_classificacao', 'caso_seguro']);

        // Exatamente +3 casa; −4 não casa
        self::assertSame(['6', '9', 'VP', '3', 'busca.php', '0', ''], $decision(['abordagem' => 'ALGORITMO', 'id_gabarito' => 'L2']));
        self::assertSame(['', '2', 'FP', '', 'admin/backup.php', '0', ''], $decision(['abordagem' => 'ALGORITMO', 'indice_achado' => '3', 'projeto' => 'loja']));
        // Caminhos normalizados
        self::assertSame(['9', '10', 'VP', '1', './inc/db.php', '0', ''], $decision(['abordagem' => 'IA', 'execucao' => '1', 'id_gabarito' => 'L1', 'resultado' => 'VP']));
        self::assertSame(['6', '6', 'VP', '0', 'admin\\backup.php', '0', ''], $decision(['abordagem' => 'IA', 'execucao' => '1', 'id_gabarito' => 'L3']));
        // Categoria errada no mesmo local: FP + FN
        self::assertSame(['6', '6', 'FP', '0', 'admin/backup.php', '1', ''], $decision(['abordagem' => 'IA', 'execucao' => '2', 'projeto' => 'loja', 'indice_achado' => '4']));
        self::assertSame('FN', self::row('decisoes', ['abordagem' => 'IA', 'execucao' => '2', 'id_gabarito' => 'L3', 'resultado' => 'FN'])['resultado']);
        // FP em caso seguro
        self::assertSame(['', '10', 'FP', '', 'busca.php', '0', 'cast (int)'], $decision(['abordagem' => 'IA', 'execucao' => '2', 'projeto' => 'loja', 'indice_achado' => '2']));
        // Falha de formato: todos os itens viram FN, com a observação
        self::assertStringContainsString('FALHA_FORMATO', self::row('decisoes', ['abordagem' => 'IA', 'execucao' => '3', 'id_gabarito' => 'L4'])['observacao']);
    }

    public function testSummaryHasTheHandComputedNumbers(): void
    {
        $summary = (string) file_get_contents(self::$output . '/resumo.md');

        self::assertStringContainsString('| Algoritmo | 9 | 7 | 3 | 2 | 0,700 | 0,778 | 0,737 |', $summary);
        self::assertStringContainsString(
            '| IA (modelo-teste), média ± dp (3 execuções) | 9 | 5,33 ± 2,08 | 1,67 ± 0,58 | 3,67 ± 2,08 | 0,759 ± 0,016 | 0,593 ± 0,231 | 0,648 ± 0,166 |',
            $summary,
        );
        self::assertStringContainsString('| 3 | 3 | 1 | 6 | 0,750 | 0,333 | 0,462 |', $summary);
        self::assertStringContainsString('| G | 0 | 0 | 0 | 0 | 0 | 0 | — | — | — |', $summary);
        self::assertStringContainsString('| IA (modelo-teste) | maioria (VP em ≥ 2 de 3 execuções) | 9 | 4 | 3 | 1 | 1 |', $summary);
        self::assertStringContainsString('execução 1: 1,000; execução 2: 0,800; execução 3: 0,667; média ± dp: 0,822 ± 0,168', $summary);
        self::assertStringContainsString('1 execução(ões) sem registro em registros/ia/', $summary);
    }

    public function testOutputIsDeterministicAndTheCommandWritesTheSameFiles(): void
    {
        $again = sys_get_temp_dir() . '/tcc-e2e-cli-' . bin2hex(random_bytes(6));
        $process = Process::run([PHP_BINARY, dirname(__DIR__, 2) . '/bin/evaluate', '--base', self::DATASET,
            '--rotulo', 'mini', '--saida', $again]);

        try {
            self::assertSame(0, $process['exitCode'], $process['stderr']);

            foreach (self::$written as $file) {
                self::assertFileEquals(self::$output . "/$file", "$again/$file", $file);
            }
        } finally {
            array_map('unlink', glob("$again/*") ?: []);
            @rmdir($again);
        }
    }

    /**
     * @param array<string, string> $filter
     */
    private function assertCounts(
        string $table,
        array $filter,
        int $tp,
        int $fp,
        int $fn,
        ?float $precision,
        ?float $recall,
        ?float $f1,
    ): void {
        $row = self::row($table, $filter);
        $where = $table . ' ' . json_encode($filter, JSON_UNESCAPED_UNICODE);

        self::assertSame([(string) $tp, (string) $fp, (string) $fn], [$row['vp'], $row['fp'], $row['fn']], $where);

        foreach (['precision' => $precision, 'recall' => $recall, 'f1' => $f1] as $column => $expected) {
            if ($expected === null) {
                self::assertSame('', $row[$column], "$where: $column indefinido");
            } else {
                self::assertEqualsWithDelta($expected, (float) $row[$column], 1e-4, "$where: $column");
            }
        }
    }

    /**
     * A única linha do CSV que satisfaz o filtro. Sem "execucao" no filtro, vale a execução 1.
     *
     * @param array<string, string> $filter
     * @return array<string, string>
     */
    private static function row(string $table, array $filter): array
    {
        $rows = self::csv($table);

        if (isset($rows[0]['execucao']) && !isset($filter['execucao'])) {
            $filter['execucao'] = '1';
        }

        $matches = array_values(array_filter($rows, fn (array $row) => array_intersect_assoc($filter, $row) === $filter));
        self::assertCount(1, $matches, "$table: " . json_encode($filter, JSON_UNESCAPED_UNICODE));

        return $matches[0];
    }

    /** @return list<array<string, string>> */
    private static function csv(string $table): array
    {
        $handle = fopen(self::$output . "/$table.csv", 'r');
        $header = fgetcsv($handle, null, ',', '"', '');
        $rows = [];

        while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $rows[] = array_combine($header, $values);
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @param array<string, string> $row
     * @param list<string> $columns
     * @return list<string>
     */
    private static function pick(array $row, array $columns): array
    {
        return array_map(fn (string $column) => $row[$column], $columns);
    }

    /** @param list<float> $values */
    private static function sampleDeviation(array $values): float
    {
        $mean = array_sum($values) / count($values);

        return sqrt(array_sum(array_map(fn (float $v) => ($v - $mean) ** 2, $values)) / (count($values) - 1));
    }
}
