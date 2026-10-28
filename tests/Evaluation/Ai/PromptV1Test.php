<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation\Ai;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\CryptoSubgroup;
use Tcc\Enum\Severity;
use Tcc\Evaluation\Ai\PromptVersion;
use Tcc\Recommendation;

/**
 * O prompt v1 de verdade (experimentos/ia/prompts/v1/prompt.md): o texto que vai, inteiro, na primeira mensagem de um
 * chat novo. Confere que ele diz à IA o que o validador e o escopo exigem (as 8 categorias e seus CWEs, o mapeamento
 * CWE → OWASP, os enums, as regras de contagem e de linha) e, sobretudo, que NÃO carrega nada do dataset, do algoritmo
 * nem do gabarito, nem descreve as heurísticas internas do algoritmo.
 */
final class PromptV1Test extends TestCase
{
    private static PromptVersion $prompt;

    public static function setUpBeforeClass(): void
    {
        self::$prompt = PromptVersion::load(self::root() . '/experimentos/ia/prompts', 'v1');
    }

    public function testTheVersionIsFrozenByItsManifest(): void
    {
        self::assertSame('v1', self::$prompt->version);
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', self::$prompt->sha256);
        self::assertSame(['prompt.md'], array_keys(self::$prompt->fileHashes));
        self::assertSame(1, substr_count(self::$prompt->template, PromptVersion::PLACEHOLDER), 'um marcador, para o código');
        self::assertDirectoryExists(self::root() . '/experimentos/ia/prompts/v1');
        self::assertSame(
            ['prompt.md', 'sha256.json'],
            array_values(array_diff(scandir(self::root() . '/experimentos/ia/prompts/v1') ?: [], ['.', '..'])),
            'a versão é um texto só (o chat não tem mensagem de sistema)',
        );
    }

    public function testRulesComeFirstAndTheProjectAndTheFinalInstructionComeLast(): void
    {
        $text = self::$prompt->template;

        self::assertStringStartsWith('# Papel e tarefa', $text);
        self::assertLessThan(strpos($text, PromptVersion::PLACEHOLDER), strpos($text, '# 8. Formato da resposta'));
        self::assertStringEndsWith("</projeto>\n\nAnalise o projeto acima seguindo as regras desta mensagem e responda somente com o objeto JSON.\n", $text);
        self::assertStringContainsString('<projeto>', $text);
        self::assertStringContainsString('=== arquivo: <caminho> ===', $text);
        self::assertStringContainsString('  12| código', $text);
        self::assertStringContainsString('ordem alfabética de caminho', $text);
    }

    public function testEveryCategoryAppearsWithTheCwesOfTheScopeAndOnlyOnesTheValidatorAccepts(): void
    {
        $expected = [
            Category::HARDCODED_CREDENTIAL->value => [259, 798, 260, 321],
            Category::INSECURE_CRYPTO->value => [916, 759, 327, 326, 329],
        ];

        foreach (Category::cases() as $category) {
            $found = preg_match('/^\| `' . preg_quote($category->value, '/') . '` \| ([^|]*) \|/m', self::$prompt->template, $row);
            self::assertSame(1, $found, "Linha da tabela de categorias ausente: {$category->value}");

            // "259, 798 (A07); 260 (A02)": os números entre parênteses são o OWASP, não CWE.
            preg_match_all('/\d+/', (string) preg_replace('/\(A\d{2}\)/', '', $row[1]), $numbers);
            $cwes = array_map('intval', $numbers[0]);
            sort($cwes);
            $wanted = $expected[$category->value] ?? $category->acceptedCwes();
            sort($wanted);

            self::assertSame($wanted, $cwes, "CWEs de {$category->value} no prompt");
            self::assertSame([], array_diff($cwes, $category->acceptedCwes()), 'o validador aceita todos eles');
        }
    }

    public function testTheCweToOwaspMappingMatchesTheValidator(): void
    {
        preg_match('/`owasp` segue o CWE: (.+)\./', self::$prompt->template, $line);
        preg_match_all('/((?:\d+(?:, | e )?)+)\s*→\s*`(A\d{2})`/u', $line[1], $groups, PREG_SET_ORDER);

        $fromPrompt = [];

        foreach ($groups as $group) {
            preg_match_all('/\d+/', $group[1], $numbers);

            foreach ($numbers[0] as $cwe) {
                $fromPrompt[(int) $cwe] = $group[2];
            }
        }

        $expected = [];

        foreach (Category::cases() as $category) {
            foreach ($category->acceptedCwes() as $cwe) {
                $expected[$cwe] = Category::owaspForCwe($cwe);
            }
        }

        ksort($fromPrompt);
        ksort($expected);
        self::assertSame($expected, $fromPrompt);
    }

    public function testTheFormatSectionHasEveryFieldAndEnumValueOfTheOutputFormat(): void
    {
        foreach (['projeto', 'abordagem', 'achados', 'categoria', 'cwe', 'owasp', 'arquivo', 'linha', 'severidade', 'confianca', 'origem', 'descricao', 'recomendacao'] as $field) {
            self::assertStringContainsString("\"$field\"", self::$prompt->template, "campo $field");
        }

        foreach ([...Severity::cases(), ...Confidence::cases()] as $case) {
            self::assertStringContainsString($case->value, self::$prompt->template);
        }

        self::assertStringContainsString('"abordagem": "IA"', self::$prompt->template);
        self::assertStringContainsString('"achados": []', self::$prompt->template, 'a resposta sem achados');
        self::assertStringContainsString('sem bloco de código Markdown', self::$prompt->template);
        self::assertStringContainsString('responda somente com o objeto JSON', self::$prompt->template);
    }

    public function testTheScopeRulesOfTheTaskAreInThePrompt(): void
    {
        $text = self::$prompt->template;

        foreach ([
            'Um achado por sink',
            'linha do **sink**',
            'linha do **literal**',
            'linha da **chamada insegura**',
            'a severidade desce 1 nível',
            'Proteção parcial',
            'Sanitizers completos',
            'second-order',
            '`$argv`, `getenv()`',
            '`filter_input()` com `INPUT_GET`, `INPUT_POST` e `INPUT_COOKIE`',
            '`INPUT_ENV` não',
            '`FILTER_SANITIZE_NUMBER_INT`',
            'CWE-259',
            'CWE-798',
            'CWE-260',
            'CWE-321',
            'por palavra',
            '`$passo` não casa com `pass`',
            '**um** achado `CRIPTO_INSEGURA`',
            '**fora de contexto de senha**',
            'fora do escopo e não deve ser reportado',
            'Nas categorias `CREDENCIAL_HARDCODED` e `CRIPTO_INSEGURA` o campo `origem` **não existe**',
        ] as $fragment) {
            self::assertStringContainsString($fragment, $text, $fragment);
        }

        foreach (['mysqli_query', 'echo', 'shell_exec', 'eval', 'include_once', 'file_get_contents', 'openssl_encrypt', 'escapeshellarg', 'mysqli_real_escape_string', 'strip_tags', 'basename', 'realpath', 'mysqli_execute_query', 'uasort', 'array_reduce'] as $name) {
            self::assertStringContainsString($name, $text, $name);
        }
    }

    public function testTheWhitelistProtectsInAnyFlowCategory(): void
    {
        self::assertStringContainsString('**whitelist**, que vale para qualquer categoria de fluxo', self::$prompt->template);
        self::assertStringContainsString('`in_array` **estrito**', self::$prompt->template);
    }

    public function testTheAiJudgesOtherValidationsAndTheNotRecognizedProtectionRuleIsGone(): void
    {
        $text = self::$prompt->template;

        self::assertStringNotContainsString('Não são proteções reconhecidas', $text);
        self::assertStringNotContainsString('reporte normalmente): validação por expressão regular', $text);
        self::assertStringContainsString('**Qualquer outra validação**', $text);
        self::assertStringContainsString('Julgue você se, naquele sink e para aquela categoria, a validação de fato impede a exploração', $text);
        self::assertStringContainsString('As listas abaixo são a **referência** de sanitizers completos e de proteção parcial.', $text);
    }

    public function testTheCredentialRulesFollowTheFinalScope(): void
    {
        $text = self::$prompt->template;

        foreach ([
            '`new PDO(...)`', '`new mysqli(...)`', '`mysqli_connect(...)`', '`mysqli_real_connect(...)`',
            '`pg_connect("... password=...")`', '`pg_pconnect(...)`',
            '`.env` e `.env.*`', '`.ini`', '`.yml`/`.yaml`', '`.json`', '`config.php`',
            'AWS', 'PEM', 'GitHub', 'Stripe', 'Slack', 'Google', 'e formatos similares',
            '`senha`, `segredo`, `chave_api`, `chave_secreta`, `chave_privada`',
            'valor padrão de parâmetro',
            'segredo de nome genérico que não é senha de conexão nem chave de cifra',
        ] as $fragment) {
            self::assertStringContainsString($fragment, $text, $fragment);
        }

        foreach (['.xml', '.neon', '.conf'] as $extension) {
            self::assertStringNotContainsString($extension, $text, "$extension saiu do filtro de arquivos");
        }
    }

    public function testTheCryptoRulesFollowTheFinalScope(): void
    {
        $text = self::$prompt->template;

        self::assertMatchesRegularExpression('/^\| Hash fraco para \*\*senha\*\* \| 916 \(759 só em `crypt` sem salt\) \|/m', $text);
        self::assertMatchesRegularExpression('/^\| Algoritmo ou modo fraco \| 327 \(326 se o problema for a força da chave\) \|/m', $text);
        self::assertMatchesRegularExpression('/^\| IV fixo \| 329 \|/m', $text);
        self::assertStringContainsString('sem salt vale CWE-759', $text);
        self::assertStringContainsString('A chave de cifra literal é um achado **à parte**', $text);
    }

    public function testThePromptDoesNotDescribeTheInternalHeuristicsOfTheAlgorithm(): void
    {
        $text = mb_strtolower(self::$prompt->template);

        foreach ([
            'com espaço', 'parece frase', 'parecem frase', 'só de máscara', 'miolo', 'placeholder.php', 'secretformat', 'phpstan',
            'psalm', 'configfilesecretsrule', 'src/rule', 'limitação do algoritmo', 'o algoritmo não', 'falso positivo',
            'nome decide',
        ] as $heuristic) {
            self::assertStringNotContainsString($heuristic, $text, "o prompt não descreve \"$heuristic\"");
        }
    }

    public function testThePromptCarriesNothingFromTheDatasetTheAlgorithmOrTheGroundTruth(): void
    {
        $text = mb_strtolower(self::$prompt->template);

        foreach ([
            'dvwa', 'sard', 'nist', 'damn vulnerable', 'proprio-', 'vulnerabilities/', 'bwapp', 'juice shop',
            'psalm', 'phpstan', 'php-parser', 'gabarito', 'ground truth', 'saída do algoritmo', 'bin/analyze',
            'run-algorithm', 'experimentos', 'mapeamento', 'flaw',
        ] as $forbidden) {
            self::assertStringNotContainsString($forbidden, $text, "o prompt não pode citar \"$forbidden\"");
        }
    }

    public function testNoLineOfCodeOfAnyProjectOfTheDatasetAppearsInThePrompt(): void
    {
        $projects = self::root() . '/experimentos/projetos';

        if (!is_dir($projects)) {
            self::markTestSkipped('Sem experimentos/projetos/.');
        }

        // Só lê o dataset para conferir que nada dele foi copiado para o prompt; nada é exportado nem executado.
        $prompt = self::$prompt->template;
        $checked = 0;

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($projects, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if (!$file->isFile() || !in_array($file->getExtension(), ['php', 'phtml', 'inc', 'ini', 'env', 'json', 'yml', 'yaml'], true)) {
                continue;
            }

            foreach (file($file->getPathname(), FILE_IGNORE_NEW_LINES) ?: [] as $line) {
                $line = trim($line);

                if (mb_strlen($line) < 28) {
                    continue;
                }

                $checked++;
                self::assertStringNotContainsString($line, $prompt, "linha de {$file->getPathname()} no prompt");
            }
        }

        self::assertGreaterThan(0, $checked);
    }

    public function testNoPredefinedRecommendationOfTheAlgorithmIsInThePrompt(): void
    {
        $texts = [
            ...array_map(fn (Category $c) => Recommendation::forCategory($c), Category::cases()),
            ...array_map(fn (CryptoSubgroup $s) => Recommendation::forCryptoSubgroup($s), CryptoSubgroup::cases()),
        ];

        foreach ($texts as $text) {
            self::assertStringNotContainsString(mb_substr($text, 0, 60), self::$prompt->template);
        }
    }

    public function testThePromptDoesNotAskForTheReasoningToBeWrittenInTheAnswer(): void
    {
        $text = mb_strtolower(self::$prompt->template);

        foreach (['passo a passo', 'step by step', 'raciocínio', 'pense em voz alta', 'explique seu'] as $fragment) {
            self::assertStringNotContainsString($fragment, $text);
        }
    }

    private static function root(): string
    {
        return dirname(__DIR__, 3);
    }
}
