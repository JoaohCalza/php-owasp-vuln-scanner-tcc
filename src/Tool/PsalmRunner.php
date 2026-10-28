<?php

declare(strict_types=1);

namespace Tcc\Tool;

use FilesystemIterator;
use JsonException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * Executa o Psalm (ferramenta de APOIO) em modo --taint-analysis sobre o projeto e devolve a saída bruta, já
 * decodificada do JSON: a lista de issues com o fluxo source -> sink (taint_trace). Interpretar e classificar essa
 * saída é papel do algoritmo próprio (PsalmIssueMapper), não deste runner.
 *
 * Segurança: o código do projeto analisado nunca é executado nem configura a ferramenta.
 * - O "--root" do Psalm é uma pasta temporária vazia, criada a cada análise: o Psalm faz require_once de
 *   <root>/<vendor-dir>/autoload.php (com o vendor-dir lido do composer.json do root) e de
 *   dirname(<root>, 2)/autoload.php, e lê o composer.json do root. Com o root vazio e de profundidade 2 dentro da
 *   pasta temporária, nenhum desses arquivos existe.
 * - O projeto entra só em <projectFiles>, pelo caminho absoluto, numa config gerada aqui a partir de
 *   config/psalm.xml (nunca o psalm.xml do projeto). Os plugins e stubs são só os deste repositório.
 * - O diretório de trabalho do processo também é a pasta temporária, fora do projeto.
 */
final class PsalmRunner implements ToolInterface
{
    private const TEMPLATE = __DIR__ . '/../../config/psalm.xml';
    private const STUBS_DIR = __DIR__ . '/../../config/psalm/stubs';

    public function __construct(
        private readonly string $binary = __DIR__ . '/../../vendor/bin/psalm',
    ) {
    }

    public function name(): string
    {
        return 'psalm';
    }

    public function version(): string
    {
        // O Psalm carrega os autoloaders da pasta de trabalho antes de tratar o --version: por isso ela é a raiz
        // deste repositório, e não a pasta de onde a CLI foi chamada (que pode estar dentro de um projeto analisado).
        $result = ProcessRunner::run([PHP_BINARY, $this->binary, '--version'], self::repositoryRoot());

        return trim($result['stdout']);
    }

    public function run(string $projectDir): array
    {
        $project = realpath($projectDir);

        if ($project === false || !is_dir($project)) {
            throw new RuntimeException("Pasta do projeto não encontrada: $projectDir");
        }

        if (str_contains($project, '*')) {
            // No <directory name> o Psalm trata "*" como curinga (glob); um caminho assim poderia abranger outras pastas.
            throw new RuntimeException('O caminho do projeto não pode conter "*".');
        }

        $workDir = self::createWorkDir();

        try {
            $emptyRoot = "$workDir/root/empty";
            $config = "$workDir/psalm.xml";

            if (!mkdir($emptyRoot, 0700, true) || file_put_contents($config, $this->config($project)) === false) {
                throw new RuntimeException('Não foi possível preparar a configuração temporária do Psalm.');
            }

            $result = ProcessRunner::run([
                PHP_BINARY,
                $this->binary,
                '--config=' . $config,
                '--root=' . $emptyRoot,
                '--taint-analysis',
                '--output-format=json',
                '--no-cache',
                '--no-progress',
            ], $workDir);

            // 0 = sem issues, 2 = há issues; qualquer outro código é erro (de configuração, de memória...)
            if ($result['exitCode'] !== 0 && $result['exitCode'] !== 2) {
                $details = trim($result['stderr']) !== '' ? $result['stderr'] : $result['stdout'];

                throw new RuntimeException(
                    "O Psalm terminou com erro (código {$result['exitCode']}): " . mb_substr(trim($details), 0, 2000),
                );
            }

            return self::decode($result['stdout']);
        } finally {
            self::removeDir($workDir);
        }
    }

    /** Config da análise: o modelo config/psalm.xml com os caminhos preenchidos (e escapados para XML). */
    public function config(string $projectDir): string
    {
        $template = file_get_contents(self::TEMPLATE);

        if ($template === false) {
            throw new RuntimeException('Modelo config/psalm.xml não encontrado.');
        }

        $stubs = realpath(self::STUBS_DIR);

        if ($stubs === false) {
            throw new RuntimeException('Pasta config/psalm/stubs não encontrada.');
        }

        return strtr($template, [
            '{{DIRETORIO}}' => self::xml($projectDir),
            '{{STUBS}}' => self::xml($stubs),
        ]);
    }

    /** @return list<array<string, mixed>> */
    private static function decode(string $stdout): array
    {
        try {
            $issues = json_decode(trim($stdout) === '' ? '[]' : $stdout, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Saída do Psalm não é um JSON válido: ' . $e->getMessage(), 0, $e);
        }

        if (!is_array($issues) || !array_is_list($issues)) {
            throw new RuntimeException('Saída do Psalm fora do formato esperado (lista de issues).');
        }

        return array_values(array_filter($issues, 'is_array'));
    }

    private static function createWorkDir(): string
    {
        $dir = sys_get_temp_dir() . '/tcc-psalm-' . bin2hex(random_bytes(8));

        if (!mkdir($dir, 0700)) {
            throw new RuntimeException('Não foi possível criar a pasta temporária do Psalm.');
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

    private static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
