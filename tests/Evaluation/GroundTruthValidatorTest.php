<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tcc\Enum\Category;
use Tcc\Evaluation\GroundTruth\GroundTruthValidator;
use Tcc\Evaluation\SizeBand;

/** Validador do gabarito (formato em docs/metodologia-avaliacao.md, seção 6). */
final class GroundTruthValidatorTest extends TestCase
{
    use TemporaryDirectory;

    /** Projeto de teste: index.php (4 linhas) inclui lib/db.php (4 linhas); config.ini (1 linha); vendor/ fica fora. */
    private const PROJECT = [
        'index.php' => "<?php\n\$id = \$_GET['id'];\nrequire __DIR__ . '/lib/db.php';\nbuscar(\$id);\n",
        'lib/db.php' => "<?php\nfunction buscar(\$id) {\n    return mysqli_query(\$GLOBALS['c'], \"SELECT \$id\");\n}\n",
        'config.ini' => "senha = segredo\n",
        'vendor/x.php' => "<?php\n",
    ];

    private const METRICS = [
        'arquivos' => 2, 'linhas' => 8, 'fluxos_entre_arquivos' => 1, 'profundidade_include' => 1, 'faixa' => 'P',
    ];

    public function testValidGroundTruthWithoutMetricsYet(): void
    {
        $result = $this->validate(self::groundTruth());

        self::assertTrue($result->isValid(), implode('; ', $result->errors));
        self::assertSame(['métricas ainda não calculadas: rode php bin/project-stats <pasta-do-projeto> --gabarito '
            . '<arquivo> --gravar'], $result->warnings);

        $groundTruth = $result->groundTruth;
        self::assertSame('demo', $groundTruth->project);
        self::assertNull($groundTruth->metrics);
        self::assertCount(2, $groundTruth->items);
        self::assertSame(1, $groundTruth->crossFileItems());
        self::assertSame(Category::SQL_INJECTION, $groundTruth->items[0]->category);
        self::assertSame('index.php', $groundTruth->items[0]->origin->file);
        self::assertSame(1, $groundTruth->items[1]->position);
        self::assertSame(['vulnerabilidade real fora do escopo'], $groundTruth->observations);
    }

    public function testMetricsMatchingTheProject(): void
    {
        $result = $this->validate(self::groundTruth(['metricas' => self::METRICS]));

        self::assertTrue($result->isValid(), implode('; ', $result->errors));
        self::assertSame([], $result->warnings);
        self::assertSame(SizeBand::SMALL, $result->groundTruth->metrics->band);
        self::assertSame(8, $result->groundTruth->metrics->lines);
    }

    /** @param array<string, mixed> $metrics */
    #[DataProvider('wrongMetrics')]
    public function testWrongOrStaleMetrics(array $metrics, string $message): void
    {
        $result = $this->validate(self::groundTruth(['metricas' => array_merge(self::METRICS, $metrics)]));

        self::assertFalse($result->isValid());
        self::assertStringContainsString($message, implode("\n", $result->errors));
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function wrongMetrics(): array
    {
        return [
            'linhas desatualizadas' => [['linhas' => 9], 'métricas desatualizadas: "metricas.linhas" é 9'],
            'arquivos desatualizados' => [['arquivos' => 3], '"metricas.arquivos" é 3'],
            'profundidade desatualizada' => [['profundidade_include' => 0], '"metricas.profundidade_include" é 0'],
            'faixa incoerente' => [['faixa' => 'M'], '"metricas.faixa" é M, mas 8 linhas correspondem à faixa P'],
            'fluxos incoerentes' => [['fluxos_entre_arquivos' => 0], 'mas o gabarito tem 1 itens com "entre_arquivos": true'],
            'faixa inválida' => [['faixa' => 'X'], '"metricas.faixa" deve ser P, M ou G'],
        ];
    }

    /**
     * @param array<string, mixed> $changes alterações no primeiro item (null remove o campo)
     */
    #[DataProvider('invalidItems')]
    public function testInvalidItems(array $changes, string $message): void
    {
        $groundTruth = self::groundTruth();
        $groundTruth['vulnerabilidades'][0] = array_filter(
            array_merge($groundTruth['vulnerabilidades'][0], $changes),
            fn ($v) => $v !== null,
        );
        $result = $this->validate($groundTruth);

        self::assertFalse($result->isValid());
        self::assertNull($result->groundTruth);
        self::assertStringContainsString($message, implode("\n", $result->errors));
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidItems(): array
    {
        return [
            'categoria fora do escopo' => [['categoria' => 'CSRF'], '"categoria" deve ser uma das 8 do escopo'],
            'cwe de outra categoria' => [['cwe' => 79], 'CWE-79 não pertence a SQL_INJECTION'],
            'arquivo inexistente' => [['arquivo' => 'lib/outro.php'], 'lib/outro.php não existe no projeto'],
            'arquivo fora do conjunto analisado' => [['arquivo' => 'vendor/x.php', 'linha' => 1], 'vendor/x.php não existe'],
            'linha além do fim' => [['linha' => 5], '"linha" 5 fora do arquivo lib/db.php (4 linhas)'],
            'linha zero' => [['linha' => 0], '"linha" deve ser inteiro maior ou igual a 1'],
            'caminho não canônico' => [['arquivo' => './lib/db.php'], 'forma canônica'],
            'contrabarra' => [['arquivo' => 'lib\\db.php'], 'forma canônica'],
            'sem origem entre arquivos' => [['origem' => null], '"origem" é obrigatória quando "entre_arquivos" é true'],
            'origem em outro arquivo sem fluxo entre arquivos' => [
                ['entre_arquivos' => false],
                'a origem está em outro arquivo (index.php), então "entre_arquivos" deve ser true',
            ],
            'origem fora do arquivo' => [['origem' => ['arquivo' => 'index.php', 'linha' => 9]], '"origem.linha" 9 fora'],
            'entre_arquivos ausente' => [['entre_arquivos' => null], '"entre_arquivos" deve ser true ou false'],
            'sem id' => [['id' => null], '"id" deve ser texto não vazio'],
        ];
    }

    public function testStructuralCategoriesHaveNoDataFlow(): void
    {
        $groundTruth = self::groundTruth();
        $groundTruth['vulnerabilidades'][1]['origem'] = ['arquivo' => 'index.php', 'linha' => 2];
        $groundTruth['vulnerabilidades'][1]['entre_arquivos'] = true;
        $errors = implode("\n", $this->validate($groundTruth)->errors);

        self::assertStringContainsString('"origem" só existe nas categorias 1 a 6', $errors);
        self::assertStringContainsString('"entre_arquivos" deve ser false nas categorias 7 e 8', $errors);
    }

    public function testDuplicateIdsAndDuplicateSinks(): void
    {
        $groundTruth = self::groundTruth();
        $groundTruth['vulnerabilidades'][] = $groundTruth['vulnerabilidades'][0];
        $errors = implode("\n", $this->validate($groundTruth)->errors);

        self::assertStringContainsString('id repetido: V1', $errors);
        self::assertStringContainsString('estão no mesmo sink (lib/db.php:3, SQL_INJECTION)', $errors);
    }

    public function testSafeCaseCannotBeAtAVulnerableSink(): void
    {
        $groundTruth = self::groundTruth();
        $groundTruth['casos_seguros'][] = ['arquivo' => 'lib/db.php', 'linha' => 3, 'categoria' => 'SQL_INJECTION', 'motivo' => 'x'];

        self::assertStringContainsString(
            'está no mesmo sink do item V1',
            implode("\n", $this->validate($groundTruth)->errors),
        );
    }

    public function testCloseItemsOfTheSameCategoryAreAWarning(): void
    {
        $groundTruth = self::groundTruth();
        $groundTruth['vulnerabilidades'][] = [
            'id' => 'V3', 'categoria' => 'SQL_INJECTION', 'cwe' => 89, 'arquivo' => 'lib/db.php', 'linha' => 1,
            'entre_arquivos' => false,
        ];
        $result = $this->validate($groundTruth);

        self::assertTrue($result->isValid(), implode('; ', $result->errors));
        self::assertStringContainsString('itens V1 e V3 (SQL_INJECTION) estão a até 3 linhas', implode("\n", $result->warnings));
    }

    public function testCrossFileWithOriginInTheSameFileIsAWarning(): void
    {
        $groundTruth = self::groundTruth();
        $groundTruth['vulnerabilidades'][0]['origem'] = ['arquivo' => 'lib/db.php', 'linha' => 2];
        $result = $this->validate($groundTruth);

        self::assertTrue($result->isValid());
        self::assertStringContainsString('confirme que o fluxo passa por outro arquivo', implode("\n", $result->warnings));
    }

    /** @param array<string, mixed> $changes */
    #[DataProvider('invalidTopLevel')]
    public function testInvalidTopLevel(array $changes, string $message): void
    {
        $groundTruth = array_filter(array_merge(self::groundTruth(), $changes), fn ($v) => $v !== '__remover__');

        self::assertStringContainsString($message, implode("\n", $this->validate($groundTruth)->errors));
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidTopLevel(): array
    {
        return [
            'projeto com maiúsculas' => [['projeto' => 'Demo'], 'só letras minúsculas, dígitos e hífen'],
            'projeto diferente do arquivo' => [['projeto' => 'outro'], 'mas o arquivo se chama demo.json'],
            'sem fonte' => [['fonte' => ''], '"fonte" deve ser texto não vazio'],
            'versão zero' => [['versao_gabarito' => 0], '"versao_gabarito" deve ser inteiro maior ou igual a 1'],
            'sem metricas' => [['metricas' => '__remover__'], 'campo obrigatório ausente: "metricas"'],
            'sem casos seguros' => [['casos_seguros' => '__remover__'], 'campo obrigatório ausente: "casos_seguros"'],
            'observações não textuais' => [['observacoes' => [1]], '"observacoes" deve ser uma lista de textos'],
        ];
    }

    public function testWithoutProjectFolderOnlyTheFormatIsChecked(): void
    {
        $groundTruth = self::groundTruth();
        $groundTruth['vulnerabilidades'][0]['arquivo'] = 'nao/existe.php';
        $result = (new GroundTruthValidator())->validateJson(json_encode($groundTruth), null, 'demo');

        self::assertTrue($result->isValid(), implode('; ', $result->errors));
    }

    public function testInvalidJson(): void
    {
        $result = (new GroundTruthValidator())->validateJson('{', null);

        self::assertFalse($result->isValid());
        self::assertStringContainsString('JSON inválido', $result->errors[0]);
    }

    /** @param array<string, mixed> $groundTruth */
    private function validate(array $groundTruth): \Tcc\Evaluation\GroundTruth\GroundTruthValidation
    {
        $base = $this->temporaryDir();
        self::writeFiles("$base/projetos/demo", self::PROJECT);
        self::writeFiles($base, ['gabaritos/demo.json' => json_encode($groundTruth, JSON_PRETTY_PRINT)]);

        return (new GroundTruthValidator())->validateFile("$base/gabaritos/demo.json", "$base/projetos/demo");
    }

    /**
     * @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    private static function groundTruth(array $changes = []): array
    {
        return array_merge([
            'projeto' => 'demo',
            'fonte' => 'Teste',
            'versao_gabarito' => 1,
            'metricas' => null,
            'observacoes' => ['vulnerabilidade real fora do escopo'],
            'vulnerabilidades' => [
                [
                    'id' => 'V1', 'categoria' => 'SQL_INJECTION', 'cwe' => 89, 'arquivo' => 'lib/db.php', 'linha' => 3,
                    'entre_arquivos' => true, 'origem' => ['arquivo' => 'index.php', 'linha' => 2], 'observacao' => '',
                ],
                [
                    'id' => 'V2', 'categoria' => 'CREDENCIAL_HARDCODED', 'cwe' => 260, 'arquivo' => 'config.ini',
                    'linha' => 1, 'entre_arquivos' => false,
                ],
            ],
            'casos_seguros' => [],
        ], $changes);
    }
}
