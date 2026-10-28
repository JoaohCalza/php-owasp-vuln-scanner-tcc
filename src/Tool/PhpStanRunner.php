<?php

declare(strict_types=1);

namespace Tcc\Tool;

use FilesystemIterator;
use JsonException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Tcc\Ast\SyntaxCheck;
use Tcc\PhpStan\Evidence;
use Tcc\ProjectFiles;

/**
 * Executa o PHPStan (ferramenta de APOIO) sobre o projeto com as regras PRÓPRIAS das categorias 7 e 8 (src/PhpStan) e
 * devolve a saída bruta, já decodificada: uma lista de erros {file, line, message, identifier, ignorable}. Só os erros
 * de identificador "tcc." vêm das regras do TCC; interpretar a mensagem (JSON) e classificar o achado é papel do
 * algoritmo próprio (PhpStanIssueMapper), não deste runner.
 *
 * Segurança: o código do projeto analisado nunca é executado nem configura a ferramenta.
 * - O diretório de trabalho do processo é uma pasta temporária VAZIA, fora do projeto. O PHPStan (bin/phpstan do phar)
 *   faz require_once de <diretório de trabalho>/vendor/autoload.php (ou do vendor-dir do composer.json de lá), mesmo em
 *   `--version`, e procura phpstan.neon nesse diretório. Com ele vazio, nada do projeto é lido.
 * - A configuração é gerada aqui a partir de config/phpstan.neon (nunca o phpstan.neon do projeto), em outra pasta
 *   temporária, e passada por -c. Não há bootstrapFiles nem --autoload-file; as regras são classes deste repositório,
 *   carregadas pelo autoload do Composer daqui.
 * - O projeto só é LIDO pelo PHPStan: os arquivos entram em `paths`, um a um (a lista do ProjectFiles, o mesmo filtro do
 *   upload, sem vendor/ e sem links simbólicos).
 *
 * Robustez: o PHPStan abandona TODO o resultado se um arquivo tiver erro de sintaxe ou der erro interno ("Result is
 * incomplete because of severe errors"). Por isso os arquivos com erro de sintaxe nem entram na lista, e, se um arquivo
 * ainda causar um erro grave, ele sai da lista e a análise roda de novo (até MAX_ATTEMPTS vezes). Cada exclusão aparece
 * na saída bruta como um aviso de identificador "tcc.runner.*", que o mapeador registra no log de depuração.
 */
final class PhpStanRunner implements ToolInterface
{
    private const TEMPLATE = __DIR__ . '/../../config/phpstan.neon';
    private const MAX_ATTEMPTS = 3;

    /** Aviso do runner: arquivo que não foi analisado por erro de sintaxe (o Analyzer já avisa o usuário). */
    public const SYNTAX_ERROR = 'tcc.runner.syntaxError';

    /** Aviso do runner: arquivo que não foi analisado por outro motivo (nome inválido, erro grave do PHPStan). */
    public const EXCLUDED_FILE = 'tcc.runner.excludedFile';

    public function __construct(
        private readonly string $binary = __DIR__ . '/../../vendor/bin/phpstan',
        private readonly string $memoryLimit = '2G',
    ) {
    }

    public function name(): string
    {
        return 'phpstan';
    }

    public function version(): string
    {
        // O PHPStan carrega o vendor/autoload.php do diretório de trabalho antes de tratar o --version: por isso ele é a
        // raiz deste repositório, e não o diretório de onde a CLI foi chamada (que pode ser a pasta de um projeto analisado).
        return trim(ProcessRunner::run([PHP_BINARY, $this->binary, '--version'], self::repositoryRoot())['stdout']);
    }

    public function run(string $projectDir): array
    {
        $project = realpath($projectDir);

        if ($project === false || !is_dir($project)) {
            throw new RuntimeException("Pasta do projeto não encontrada: $projectDir");
        }

        $notes = [];
        $files = $this->files($project, $notes);

        if ($files === []) {
            return $notes;
        }

        $workDir = self::createWorkDir();

        try {
            $cwd = "$workDir/cwd";

            if (!mkdir($cwd, 0700)) {
                throw new RuntimeException('Não foi possível preparar a pasta de trabalho do PHPStan.');
            }

            for ($attempt = 1; ; $attempt++) {
                $report = $this->analyse($project, $files, $workDir, $cwd, $attempt);
                $severe = self::severeFiles($report, $project);

                if ($severe === []) {
                    return self::flatten($report, $notes);
                }

                if ($attempt >= self::MAX_ATTEMPTS) {
                    throw new RuntimeException('O PHPStan terminou com erros graves mesmo depois de excluir arquivos: ' . implode(' | ', array_slice(array_values($severe), 0, 3)));
                }

                foreach ($severe as $relative => $message) {
                    $notes[] = self::note(self::EXCLUDED_FILE, "$project/$relative", "erro grave do PHPStan: $message");
                }

                $files = array_values(array_diff($files, array_keys($severe)));

                if ($files === []) {
                    return $notes;
                }
            }
        } finally {
            self::removeDir($workDir);
        }
    }

    /**
     * Config da análise: o modelo config/phpstan.neon com os valores preenchidos (strings NEON entre aspas).
     *
     * @param list<string> $files caminhos relativos à raiz, com "/"
     */
    public function config(string $projectDir, array $files, string $tmpDir): string
    {
        $template = file_get_contents(self::TEMPLATE);

        if ($template === false) {
            throw new RuntimeException('Modelo config/phpstan.neon não encontrado.');
        }

        $root = rtrim(str_replace('\\', '/', $projectDir), '/');
        $paths = implode("\n", array_map(static fn (string $file) => '        - ' . self::neon("$root/$file"), $files));

        return strtr($template, [
            '{{TMP_DIR}}' => self::neon($tmpDir),
            '{{PROJECT_ROOT}}' => self::neon($root),
            '{{PATHS}}' => $paths,
        ]);
    }

    /**
     * Arquivos PHP que o PHPStan vai analisar: os do filtro do projeto (ProjectFiles), menos os com erro de sintaxe e os
     * de nome que não é UTF-8 válido (a configuração NEON exige UTF-8). Os excluídos viram avisos em $notes.
     *
     * @param list<array<string, mixed>> $notes
     * @return list<string> caminhos relativos, ordenados
     */
    private function files(string $project, array &$notes): array
    {
        $syntaxErrors = SyntaxCheck::errors($project);
        $files = [];

        foreach (ProjectFiles::list($project) as $relative) {
            if (!ProjectFiles::isPhp($relative)) {
                continue;
            }

            if (isset($syntaxErrors[$relative])) {
                $notes[] = self::note(self::SYNTAX_ERROR, "$project/$relative", 'erro de sintaxe: ' . $syntaxErrors[$relative]);
            } elseif (!mb_check_encoding($relative, 'UTF-8')) {
                $notes[] = self::note(self::EXCLUDED_FILE, "$project/" . mb_convert_encoding($relative, 'UTF-8', 'ISO-8859-1'), 'o nome do arquivo não é UTF-8 válido');
            } else {
                $files[] = $relative;
            }
        }

        return $files;
    }

    /**
     * Uma execução do PHPStan. Devolve o relatório JSON decodificado.
     *
     * @param list<string> $files
     * @return array{files: array<string, array{messages: list<array<string, mixed>>}>, errors: list<mixed>}
     */
    private function analyse(string $project, array $files, string $workDir, string $cwd, int $attempt): array
    {
        $tmpDir = "$workDir/tmp-$attempt";
        $config = "$workDir/phpstan-$attempt.neon";

        if (!mkdir($tmpDir, 0700) || file_put_contents($config, $this->config($project, $files, $tmpDir)) === false) {
            throw new RuntimeException('Não foi possível preparar a configuração temporária do PHPStan.');
        }

        $result = ProcessRunner::run([
            PHP_BINARY,
            $this->binary,
            'analyse',
            '--error-format=json',
            '--no-progress',
            '--memory-limit=' . $this->memoryLimit,
            '--configuration=' . $config,
        ], $cwd);

        // 0 = sem erros, 1 = há erros (as evidências são erros); qualquer outro código é falha do PHPStan
        if ($result['exitCode'] !== 0 && $result['exitCode'] !== 1) {
            throw new RuntimeException(
                "O PHPStan terminou com erro (código {$result['exitCode']}): " . self::excerpt($result['stderr'] !== '' ? $result['stderr'] : $result['stdout']),
            );
        }

        try {
            $report = json_decode($result['stdout'], true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException(
                'Saída do PHPStan não é um JSON válido: ' . $e->getMessage() . ' ' . self::excerpt($result['stderr'] !== '' ? $result['stderr'] : $result['stdout']),
                0,
                $e,
            );
        }

        if (!is_array($report) || !is_array($report['files'] ?? null) || !is_array($report['errors'] ?? null)) {
            throw new RuntimeException('Saída do PHPStan fora do formato esperado (files e errors).');
        }

        return $report;
    }

    /**
     * Arquivos com erro grave neste relatório (parse, erro interno, reflexão): erros que não são do TCC e não são
     * ignoráveis. Qualquer outro erro "geral" (sem arquivo) aborta: não há o que excluir.
     *
     * @param array<string, mixed> $report
     * @return array<string, string> caminho relativo => mensagem
     */
    private static function severeFiles(array $report, string $project): array
    {
        if ($report['errors'] !== []) {
            throw new RuntimeException('O PHPStan reportou erros gerais: ' . self::excerpt(json_encode($report['errors'], JSON_INVALID_UTF8_SUBSTITUTE) ?: ''));
        }

        $severe = [];

        foreach ($report['files'] as $file => $data) {
            foreach (is_array($data['messages'] ?? null) ? $data['messages'] : [] as $message) {
                $identifier = is_string($message['identifier'] ?? null) ? $message['identifier'] : '';

                if (str_starts_with($identifier, Evidence::IDENTIFIER_PREFIX) || ($message['ignorable'] ?? true) !== false) {
                    continue;
                }

                $relative = self::relative(self::stripContext((string) $file), $project);

                if ($relative === null) {
                    throw new RuntimeException("O PHPStan reportou um erro grave fora do projeto ($file): " . self::excerpt((string) ($message['message'] ?? '')));
                }

                $severe[$relative] ??= self::excerpt((string) ($message['message'] ?? $identifier));
            }
        }

        ksort($severe, SORT_STRING);

        return $severe;
    }

    /**
     * A lista plana de erros {file, line, message, identifier, ignorable}, em ordem determinística.
     *
     * @param array<string, mixed> $report
     * @param list<array<string, mixed>> $notes avisos do próprio runner, que vão depois dos erros
     * @return list<array<string, mixed>>
     */
    private static function flatten(array $report, array $notes): array
    {
        $issues = [];

        foreach ($report['files'] as $file => $data) {
            foreach (is_array($data['messages'] ?? null) ? $data['messages'] : [] as $message) {
                if (!is_array($message)) {
                    continue;
                }

                $issues[] = [
                    'file' => (string) $file,
                    'line' => is_int($message['line'] ?? null) ? $message['line'] : null,
                    'message' => (string) ($message['message'] ?? ''),
                    'identifier' => is_string($message['identifier'] ?? null) ? $message['identifier'] : null,
                    'ignorable' => ($message['ignorable'] ?? true) === true,
                ];
            }
        }

        usort($issues, static fn (array $a, array $b) => [$a['file'], $a['line'] ?? 0, $a['identifier'] ?? '', $a['message']]
            <=> [$b['file'], $b['line'] ?? 0, $b['identifier'] ?? '', $b['message']]);

        return array_merge($issues, $notes);
    }

    /** @return array<string, mixed> */
    private static function note(string $identifier, string $file, string $message): array
    {
        return ['file' => $file, 'line' => null, 'message' => $message, 'identifier' => $identifier, 'ignorable' => false];
    }

    /** Tira o sufixo " (in context of class X)" que o PHPStan põe no arquivo de erros de código de trait. */
    public static function stripContext(string $file): string
    {
        return (string) preg_replace('/ \(in context of (?:class|trait|enum|interface) [^)]*\)$/', '', $file);
    }

    private static function relative(string $path, string $project): ?string
    {
        $root = rtrim(str_replace('\\', '/', $project), '/');
        $path = str_replace('\\', '/', $path);

        return str_starts_with($path, $root . '/') ? substr($path, strlen($root) + 1) : null;
    }

    /** Valor como string NEON entre aspas (as aspas e as barras invertidas são escapadas; "%" vira "%%"). */
    private static function neon(string $value): string
    {
        return json_encode(str_replace('%', '%%', $value), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private static function excerpt(string $text): string
    {
        return mb_substr(trim($text), 0, 1500);
    }

    private static function createWorkDir(): string
    {
        $dir = sys_get_temp_dir() . '/tcc-phpstan-' . bin2hex(random_bytes(8));

        if (!mkdir($dir, 0700)) {
            throw new RuntimeException('Não foi possível criar a pasta temporária do PHPStan.');
        }

        return $dir;
    }

    private static function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            $item->isDir() && !$item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($dir);
    }

    private static function repositoryRoot(): string
    {
        return dirname(__DIR__, 2);
    }
}
