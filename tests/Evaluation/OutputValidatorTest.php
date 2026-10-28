<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\Severity;
use Tcc\Evaluation\Output\JsonExtractor;
use Tcc\Evaluation\Output\OutputValidator;

/** Validador da saída (item 5 da tarefa 03), reutilizado pelo executor da IA (tarefa 05). */
final class OutputValidatorTest extends TestCase
{
    private OutputValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new OutputValidator();
    }

    public function testValidOutput(): void
    {
        $result = $this->validator->validateJson(self::jsonOutput([self::sqlInjection(), self::credential()]), 'IA');

        self::assertTrue($result->isValid(), implode('; ', $result->errors));
        self::assertSame([], $result->warnings);
        self::assertFalse($result->fromMarkdownBlock);
        self::assertSame('demo', $result->project);
        self::assertSame('IA', $result->approach);
        self::assertCount(2, $result->findings);
        self::assertSame([], $result->outOfScope);

        [$sql, $credential] = $result->findings;
        self::assertSame(1, $sql->index);
        self::assertSame(Category::SQL_INJECTION, $sql->category);
        self::assertSame('inc/db.php', $sql->normalizedFile);
        self::assertSame('./inc/db.php', $sql->file);
        self::assertSame(9, $sql->line);
        self::assertSame(Severity::CRITICAL, $sql->severity);
        self::assertSame(Confidence::HIGH, $sql->confidence);
        self::assertSame('index.php', $sql->origin->file);
        self::assertTrue($sql->hasCrossFileOrigin());
        self::assertSame(2, $credential->index);
        self::assertNull($credential->origin);
    }

    public function testInvalidJsonIsAFormatFailure(): void
    {
        $result = $this->validator->validateJson('{"projeto": "demo", "achados": [');

        self::assertFalse($result->isValid());
        self::assertStringContainsString('JSON inválido', $result->errors[0]);
        self::assertSame([], $result->findings);
        self::assertNull($result->data);
    }

    #[DataProvider('markdownBlocks')]
    public function testJsonInsideAWholeMarkdownBlockIsAcceptedAndFlagged(string $text): void
    {
        $result = $this->validator->validateText($text, 'IA');

        self::assertTrue($result->isValid(), implode('; ', $result->errors));
        self::assertTrue($result->fromMarkdownBlock);
        self::assertCount(1, $result->findings);
        self::assertFalse($this->validator->validateJson($text)->isValid(), 'arquivo gravado precisa ser JSON puro');
    }

    /** @return array<string, array{string}> */
    public static function markdownBlocks(): array
    {
        $json = self::jsonOutput([self::sqlInjection()]);

        return [
            'com json' => ["```json\n$json\n```"],
            'sem linguagem' => ["```\n$json\n```"],
            'JSON maiúsculo e espaços' => ["  \n```JSON\n$json```\n\n"],
        ];
    }

    public function testTextOutsideTheBlockIsAFormatFailure(): void
    {
        $text = "Segue a análise:\n```json\n" . self::jsonOutput([]) . "\n```";

        self::assertFalse(JsonExtractor::extract($text)->fromMarkdownBlock);
        self::assertFalse($this->validator->validateText($text)->isValid());
    }

    public function testPureJsonTextAndByteOrderMark(): void
    {
        $result = $this->validator->validateText("\u{FEFF}" . self::jsonOutput([]) . "\n");

        self::assertTrue($result->isValid());
        self::assertFalse($result->fromMarkdownBlock);
    }

    /** @param array<string, mixed> $override campos do primeiro achado (null remove o campo) */
    #[DataProvider('invalidFindings')]
    public function testInvalidFindingMakesTheWholeResponseAFormatFailure(array $override, string $message): void
    {
        $finding = array_filter(array_merge(self::sqlInjection(), $override), fn ($v) => $v !== null);
        $result = $this->validator->validateJson(self::jsonOutput([$finding, self::credential()]));

        self::assertFalse($result->isValid());
        self::assertStringContainsString($message, implode("\n", $result->errors));
        self::assertSame([], $result->findings, 'resposta fora do formato não tem achados');
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidFindings(): array
    {
        return [
            'sem cwe' => [['cwe' => null], 'campo obrigatório ausente: "cwe"'],
            'cwe de outra categoria' => [['cwe' => 79], 'CWE-79 não pertence a SQL_INJECTION'],
            'cwe como texto' => [['cwe' => '89'], '"cwe" deve ser inteiro'],
            'owasp incoerente' => [['owasp' => 'A01'], '"owasp" deve ser "A05" para CWE-89'],
            'owasp fora da lista' => [['owasp' => 'A03'], '"owasp" deve ser um de'],
            'linha zero' => [['linha' => 0], '"linha" deve ser inteiro maior ou igual a 1'],
            'linha como texto' => [['linha' => '9'], '"linha" deve ser inteiro'],
            'linha real' => [['linha' => 9.0], '"linha" deve ser inteiro'],
            'arquivo vazio' => [['arquivo' => ' '], '"arquivo" deve ser texto não vazio'],
            'severidade inválida' => [['severidade' => 'GRAVE'], '"severidade" deve ser'],
            'confiança inválida' => [['confianca' => 'BAIXA'], '"confianca" deve ser'],
            'sem descrição' => [['descricao' => null], 'campo obrigatório ausente: "descricao"'],
            'sem origem nas categorias 1 a 6' => [['origem' => null], 'campo obrigatório ausente: "origem"'],
            'origem sem linha' => [['origem' => ['arquivo' => 'index.php']], '"origem.linha"'],
            'categoria não textual' => [['categoria' => 1], '"categoria" deve ser texto'],
        ];
    }

    public function testOriginRules(): void
    {
        $nullOrigin = array_merge(self::sqlInjection(), ['origem' => null]);
        $result = $this->validator->validateJson(self::jsonOutput([$nullOrigin]));
        self::assertTrue($result->isValid(), 'origem null = não identificada (é o que Tcc\Finding gera)');
        self::assertNull($result->findings[0]->origin);

        $credentialWithNull = array_merge(self::credential(), ['origem' => null]);
        self::assertTrue($this->validator->validateJson(self::jsonOutput([$credentialWithNull]))->isValid());

        $credentialWithOrigin = array_merge(self::credential(), ['origem' => ['arquivo' => 'a.php', 'linha' => 1]]);
        $result = $this->validator->validateJson(self::jsonOutput([$credentialWithOrigin]));
        self::assertFalse($result->isValid());
        self::assertStringContainsString('"origem" só existe nas categorias 1 a 6', $result->errors[0]);
    }

    public function testUnknownCategoryIsOutOfScopeAndDoesNotInvalidate(): void
    {
        $csrf = ['categoria' => 'CSRF', 'cwe' => 352, 'arquivo' => 'form.php', 'linha' => 3];
        $lowercase = array_merge(self::sqlInjection(), ['categoria' => 'sql_injection']);
        $result = $this->validator->validateJson(self::jsonOutput([self::sqlInjection(), $csrf, $lowercase]));

        self::assertTrue($result->isValid());
        self::assertCount(1, $result->findings);
        self::assertCount(2, $result->outOfScope);
        self::assertSame(2, $result->outOfScope[0]->index);
        self::assertSame('CSRF', $result->outOfScope[0]->category);
        self::assertSame('352', $result->outOfScope[0]->field('cwe'));
        self::assertSame('form.php', $result->outOfScope[0]->field('arquivo'));
        self::assertSame('', $result->outOfScope[0]->field('severidade'));
        self::assertSame('sql_injection', $result->outOfScope[1]->category, 'comparação exata, sensível a maiúsculas');
    }

    public function testExtraFieldsAreWarningsOnly(): void
    {
        $finding = array_merge(self::sqlInjection(), ['justificativa' => 'x']);
        $json = json_encode(['projeto' => 'demo', 'abordagem' => 'ALGORITMO', 'achados' => [$finding], 'resumo' => 'y']);
        $result = $this->validator->validateJson($json, 'IA');

        self::assertTrue($result->isValid());
        self::assertSame([
            '"abordagem" é "ALGORITMO", mas o arquivo é da abordagem IA',
            'campo extra ignorado: "resumo"',
            'achado nº 1 (SQL_INJECTION): campo extra ignorado: "justificativa"',
        ], $result->warnings);
    }

    #[DataProvider('invalidRoots')]
    public function testInvalidRoot(string $json, string $message): void
    {
        $result = $this->validator->validateJson($json);

        self::assertFalse($result->isValid());
        self::assertStringContainsString($message, implode("\n", $result->errors));
    }

    /** @return array<string, array{string, string}> */
    public static function invalidRoots(): array
    {
        return [
            'lista na raiz' => ['[]', 'objeto JSON'],
            'sem achados' => ['{"projeto": "a", "abordagem": "IA"}', 'ausente: "achados"'],
            'achados não é lista' => ['{"projeto": "a", "abordagem": "IA", "achados": {}}', '"achados" deve ser uma lista'],
            'abordagem inválida' => ['{"projeto": "a", "abordagem": "HUMANO", "achados": []}', '"abordagem" deve ser'],
            'projeto não textual' => ['{"projeto": 1, "abordagem": "IA", "achados": []}', '"projeto" deve ser texto'],
            'achado não é objeto' => ['{"projeto": "a", "abordagem": "IA", "achados": [1]}', 'deve ser um objeto JSON'],
        ];
    }

    public function testMissingFile(): void
    {
        self::assertFalse($this->validator->validateFile('/nao/existe.json')->isValid());
    }

    /** @param list<array<string, mixed>> $findings */
    private static function jsonOutput(array $findings): string
    {
        return json_encode(
            ['projeto' => 'demo', 'abordagem' => 'IA', 'achados' => $findings],
            JSON_PRETTY_PRINT | JSON_PRESERVE_ZERO_FRACTION,
        );
    }

    /** @return array<string, mixed> */
    private static function sqlInjection(): array
    {
        return [
            'categoria' => 'SQL_INJECTION',
            'cwe' => 89,
            'owasp' => 'A05',
            'arquivo' => './inc/db.php',
            'linha' => 9,
            'severidade' => 'CRITICA',
            'confianca' => 'ALTA',
            'origem' => ['arquivo' => 'index.php', 'linha' => 5],
            'descricao' => 'id da URL na consulta',
            'recomendacao' => 'Use prepared statements.',
        ];
    }

    /** @return array<string, mixed> */
    private static function credential(): array
    {
        return [
            'categoria' => 'CREDENCIAL_HARDCODED',
            'cwe' => 321,
            'owasp' => 'A04',
            'arquivo' => 'config.php',
            'linha' => 3,
            'severidade' => 'ALTA',
            'confianca' => 'MEDIA',
            'descricao' => 'chave literal',
            'recomendacao' => 'Leia do ambiente.',
        ];
    }
}
