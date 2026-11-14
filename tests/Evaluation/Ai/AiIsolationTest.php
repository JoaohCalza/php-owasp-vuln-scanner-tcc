<?php

declare(strict_types=1);

namespace Tcc\Tests\Evaluation\Ai;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tcc\Evaluation\Ai\PromptExporter;

/**
 * ISOLAMENTO do experimento: a IA recebe o código dos projetos e o prompt, e NADA mais. Nada do algoritmo, do gabarito,
 * dos mapeamentos das fontes, das métricas nem do nome do projeto pode chegar a ela. E, como a consulta é manual, o código
 * não tem como falar com a rede: não há cliente de API.
 *
 * - Estático: o código do executor (Tcc\Evaluation\Ai e bin/run-ai) não importa o algoritmo (Analyzer, Tool, Rule, Psalm,
 *   Ast, Finding, AnalysisResult, Recommendation, SecurityScore), não cita as pastas que a IA não pode ver e não usa rede.
 * - Dinâmico: com marcadores plantados nessas pastas, nada deles chega a um export, e o executor só escreve em saidas/ia/
 *   e registros/ia/.
 */
final class AiIsolationTest extends TestCase
{
    use AiFixtures;

    /** Nomes qualificados que o executor da IA pode usar (o resto de Tcc\ é proibido). */
    private const ALLOWED_NAMES = '/^Tcc\\\\(ProjectFiles$|Evaluation\\\\(Ai(\\\\|$)|Files$|Approach$|ExecutionRecord$|CommandLine$|Output\\\\))/';

    private const FORBIDDEN_PATHS = '/saidas\/algoritmo|registros\/algoritmo|gabaritos|mapeamentos|metricas|algoritmo\.json/i';

    private const NETWORK_FUNCTIONS = ['curl_init', 'curl_exec', 'curl_multi_init', 'fsockopen', 'pfsockopen', 'stream_socket_client', 'socket_create', 'gethostbyname', 'mail'];

    public function testTheExecutorCodeDoesNotDependOnTheDetectionAlgorithmOrOnTheEvaluationOfTheResults(): void
    {
        $checked = 0;

        foreach ($this->executorFiles() as $file) {
            $checked++;

            foreach (token_get_all((string) file_get_contents($file)) as $token) {
                if (!is_array($token) || !in_array($token[0], [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
                    continue;
                }

                $name = ltrim($token[1], '\\');

                if (str_starts_with($name, 'Tcc\\')) {
                    self::assertMatchesRegularExpression(self::ALLOWED_NAMES, $name, "$file usa $name");
                }
            }
        }

        self::assertGreaterThan(10, $checked, 'src/Evaluation/Ai e bin/run-ai');
    }

    public function testTheExecutorCodeNeverNamesTheFoldersTheAiMustNotSee(): void
    {
        foreach ($this->executorFiles() as $file) {
            foreach (token_get_all((string) file_get_contents($file)) as $token) {
                if (!is_array($token) || in_array($token[0], [T_COMMENT, T_DOC_COMMENT, T_INLINE_HTML], true)) {
                    continue;
                }

                self::assertDoesNotMatchRegularExpression(self::FORBIDDEN_PATHS, $token[1], "$file cita uma pasta proibida: {$token[1]}");
            }
        }
    }

    public function testTheExecutorCodeHasNoWayToReachTheNetwork(): void
    {
        foreach ($this->executorFiles() as $file) {
            foreach (token_get_all((string) file_get_contents($file)) as $token) {
                if (!is_array($token) || in_array($token[0], [T_COMMENT, T_DOC_COMMENT, T_INLINE_HTML], true)) {
                    continue;
                }

                if ($token[0] === T_STRING) {
                    self::assertNotContains(strtolower($token[1]), self::NETWORK_FUNCTIONS, "$file usa {$token[1]}");
                }

                if (in_array($token[0], [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
                    self::assertDoesNotMatchRegularExpression('/^\\\\?(Anthropic|GuzzleHttp|Psr\\\\Http|Http\\\\Discovery)\\\\/', $token[1], "$file usa {$token[1]}");
                }

                self::assertDoesNotMatchRegularExpression('#https?://#i', $token[1], "$file tem um endereço de rede: {$token[1]}");
            }
        }
    }

    public function testTheApiSdkAndItsKeyAreGoneFromTheProject(): void
    {
        $root = dirname(__DIR__, 3);

        foreach (['composer.json', 'composer.lock'] as $file) {
            $text = (string) file_get_contents("$root/$file");

            self::assertStringNotContainsString('anthropic-ai/sdk', $text, $file);
            self::assertStringNotContainsString('guzzlehttp/guzzle', $text, $file);
        }

        self::assertDirectoryDoesNotExist("$root/vendor/anthropic-ai");
        self::assertDirectoryDoesNotExist("$root/vendor/guzzlehttp");
        self::assertStringNotContainsString('ANTHROPIC', (string) file_get_contents("$root/.env.example"));

        foreach (['src', 'bin', 'app', 'public', 'config'] as $directory) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$directory", RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
                if (!$file->isFile() || str_contains($file->getPathname(), '/assets/')) {
                    continue;
                }

                $text = (string) file_get_contents($file->getPathname());

                // O executor do agente cita a variável só para RECUSAR rodar com chave de API (usa o plano do claude.ai).
                if ($file->getPathname() === "$root/bin/run-ai-agente") {
                    self::assertStringContainsString('Recuso rodar: há uma chave de API no ambiente', $text);
                    $text = str_replace(['ANTHROPIC_API_KEY', 'ANTHROPIC_AUTH_TOKEN'], '', $text);
                }

                self::assertStringNotContainsString('ANTHROPIC', $text, $file->getPathname());
            }
        }
    }

    public function testNothingFromTheOtherFoldersReachesTheExportNorIsTouched(): void
    {
        $base = $this->makeBase(['sard-42' => [
            'index.php' => "<?php\n\$x = \$_GET['a'];\necho \$x;\n",
            'NOTAS.txt' => 'SENTINELA-TXT-FORA-DO-FILTRO',
            'vendor/lib.php' => '<?php // SENTINELA-VENDOR',
        ]]);
        $forbidden = [
            'saidas/algoritmo/sard-42.json' => 'SENTINELA-SAIDA-DO-ALGORITMO {"abordagem":"ALGORITMO"}',
            'registros/algoritmo/sard-42.json' => 'SENTINELA-REGISTRO-DO-ALGORITMO',
            'gabaritos/sard-42.json' => 'SENTINELA-GABARITO {"vulnerabilidades":[]}',
            'gabaritos/CHANGELOG.md' => 'SENTINELA-CHANGELOG',
            'mapeamentos/sard-42.json' => 'SENTINELA-MAPEAMENTO nome original do caso',
            'metricas/padrao/resumo.md' => 'SENTINELA-METRICAS',
            'projetos/FONTES.md' => 'SENTINELA-FONTES',
            'README.md' => 'SENTINELA-README',
            'docs/escopo.md' => 'SENTINELA-DOCS',
        ];
        self::writeFiles($base, $forbidden);
        $watched = ['gabaritos', 'mapeamentos', 'metricas', 'saidas/algoritmo', 'registros/algoritmo', 'projetos', 'README.md', 'docs'];
        $before = $this->snapshot($base, $watched);

        $export = (new PromptExporter("$base/projetos", $this->prompt($base)))->build('sard-42');
        $this->importer($base)->import($this->request('sard-42', self::responseJson()));

        self::assertDoesNotMatchRegularExpression('/SENTINELA|ALGORITMO|sard-42/i', $export->text);
        self::assertSame(
            "Regras de teste.\n\n<projeto>\n=== arquivo: index.php ===\n   1| <?php\n   2| \$x = \$_GET['a'];\n   3| echo \$x;\n</projeto>\n\nResponda somente com o JSON.\n",
            $export->text,
            'só o prompt e o código dos arquivos do filtro, numerado',
        );
        self::assertSame($before, $this->snapshot($base, $watched), 'o executor não altera o que não é dele');
        self::assertFileExists("$base/saidas/ia/claude-opus-5-5/sard-42/execucao-1.json");
        self::assertFileExists("$base/registros/ia/claude-opus-5-5/sard-42/execucao-1.json");
        self::assertDirectoryDoesNotExist("$base/saidas/algoritmo/ia");
        self::assertDirectoryDoesNotExist("$base/metricas/ia");
    }

    public function testTheOutputFoldersOfTheAiAreSeparateFromTheOnesOfTheAlgorithm(): void
    {
        $base = $this->makeBase();

        $this->importer($base)->import($this->request('alfa', self::responseJson()));

        self::assertDirectoryExists("$base/saidas/ia/claude-opus-5-5/alfa");
        self::assertDirectoryExists("$base/registros/ia/claude-opus-5-5/alfa");
        self::assertDirectoryDoesNotExist("$base/saidas/algoritmo");
        self::assertDirectoryDoesNotExist("$base/registros/algoritmo");
        self::assertDirectoryDoesNotExist("$base/metricas");
    }

    /** @return list<string> */
    private function executorFiles(): array
    {
        $root = dirname(__DIR__, 3);
        $files = [$root . '/bin/run-ai'];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/src/Evaluation/Ai', RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    /**
     * @param list<string> $paths
     * @return array<string, string> caminho => SHA-256 do conteúdo
     */
    private function snapshot(string $base, array $paths): array
    {
        $snapshot = [];

        foreach ($paths as $path) {
            if (is_file("$base/$path")) {
                $snapshot[$path] = hash_file('sha256', "$base/$path");

                continue;
            }

            if (!is_dir("$base/$path")) {
                continue;
            }

            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$base/$path", RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
                $snapshot[substr($file->getPathname(), strlen($base) + 1)] = hash_file('sha256', $file->getPathname());
            }
        }

        ksort($snapshot);

        return $snapshot;
    }
}
