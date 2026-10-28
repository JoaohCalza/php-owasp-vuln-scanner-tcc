<?php

declare(strict_types=1);

namespace Tcc\Tests\Integration;

use App\ZipExtractor;
use FilesystemIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tcc\Analyzer;
use Tcc\Tool\ProcessRunner;
use ZipArchive;

/**
 * Teste "armadilha" (critério de aceite 6): nenhum código do projeto analisado é executado, nem pela CLI dos
 * experimentos nem pelo caminho do núcleo usado pela web.
 *
 * Cada pasta de tests/Fixtures/trap tenta executar código ao ser analisada; se executado, ele cria um arquivo-
 * marcador FORA do projeto (na pasta TCC_ARMADILHA_DIR):
 *   - vendor-autoload: vendor/autoload.php;
 *   - composer-vendor-dir: composer.json com "vendor-dir": "lib" e lib/autoload.php (o extrator da web aceita
 *     .json e .php, então este chega ao analisador);
 *   - psalm-config: psalm.xml do projeto com autoloader (bootstrap.php) e plugin (plugin.php);
 *   - phpstan-config: phpstan.neon e phpstan.neon.dist do projeto com bootstrapFiles (bootstrap.php), que o PHPStan
 *     procura no diretório de trabalho;
 *   - em todas: o próprio index.php (o código analisado também nunca roda).
 *
 * Desde 27/10/2026 o filtro comum (Tcc\ProjectFiles) não inclui .xml, .neon nem .conf: pelo caminho da web, o
 * psalm.xml e o phpstan.neon do upload nem chegam ao disco (testWebExtractionDropsTheToolConfigFilesOfTheUpload). Essas
 * duas armadilhas continuam armadas na CLI, que analisa a pasta no lugar.
 *
 * O PHPStan tem uma armadilha a mais: o `phpstan --version`, rodado com o diretório de trabalho dentro do projeto,
 * executa o vendor/autoload.php dele (e o vendor-dir do composer.json). Por isso o PhpStanRunner roda tudo, inclusive o
 * --version, fora do projeto (testToolVersionsNeverExecuteTheProjectEvenWhenAskedFromInsideIt).
 */
#[Group('psalm')]
#[Group('phpstan')]
final class TrapTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';
    private const TRAPS = __DIR__ . '/../Fixtures/trap';

    private string $tmp;
    private string $markers;

    protected function setUp(): void
    {
        $this->tmp = sys_get_temp_dir() . '/tcc-teste-armadilha-' . bin2hex(random_bytes(6));
        $this->markers = $this->tmp . '/marcadores';
        mkdir($this->tmp, 0777, true);

        // Lido pelo código das armadilhas; os processos filhos (bin/analyze, Psalm) herdam a variável
        putenv('TCC_ARMADILHA_DIR=' . $this->markers);
    }

    protected function tearDown(): void
    {
        putenv('TCC_ARMADILHA_DIR');
        self::remove($this->tmp);
    }

    /** @return iterable<string, array{string}> */
    public static function traps(): iterable
    {
        yield 'vendor/autoload.php' => ['vendor-autoload'];
        yield 'vendor-dir do composer.json' => ['composer-vendor-dir'];
        yield 'psalm.xml com autoloader e plugin' => ['psalm-config'];
        yield 'phpstan.neon com bootstrapFiles' => ['phpstan-config'];
    }

    #[DataProvider('traps')]
    public function testCliNeverExecutesTheAnalyzedProject(string $trap): void
    {
        // Pior caso: a CLI chamada de dentro da pasta do projeto analisado
        $run = ProcessRunner::run([PHP_BINARY, self::ROOT . '/bin/analyze', '.', $trap], self::TRAPS . "/$trap");

        self::assertSame(0, $run['exitCode'], $run['stderr']);
        $this->assertNothingWasExecuted();
        $this->assertProjectWasAnalyzed(json_decode($run['stdout'], true, 512, JSON_THROW_ON_ERROR)['achados']);
    }

    #[DataProvider('traps')]
    public function testWebPathNeverExecutesTheUploadedProject(string $trap): void
    {
        // O mesmo caminho do App\UploadAnalysis (sem o banco): .zip -> ZipExtractor -> Analyzer -> versões
        $root = (new ZipExtractor())->extract($this->zip(self::TRAPS . "/$trap"), $this->tmp . '/extraido');
        $analyzer = Analyzer::create();
        $result = $analyzer->analyze($root, $trap);
        $versions = $analyzer->toolVersions();

        $this->assertNothingWasExecuted();
        $this->assertProjectWasAnalyzed($result->toArray()['achados']);
        self::assertStringStartsWith('Psalm 6.20.1', $versions['psalm']);
        self::assertStringStartsWith('PHPStan - PHP Static Analysis Tool 2.3.2', $versions['phpstan']);
    }

    /** Os arquivos de configuração das ferramentas (psalm.xml, phpstan.neon) de um upload nem são extraídos. */
    public function testWebExtractionDropsTheToolConfigFilesOfTheUpload(): void
    {
        $psalm = (new ZipExtractor())->extract($this->zip(self::TRAPS . '/psalm-config'), $this->tmp . '/psalm');
        $phpstan = (new ZipExtractor())->extract($this->zip(self::TRAPS . '/phpstan-config'), $this->tmp . '/phpstan');

        self::assertFileDoesNotExist("$psalm/psalm.xml");
        self::assertFileExists("$psalm/bootstrap.php", 'o resto do projeto é extraído');
        self::assertFileDoesNotExist("$phpstan/phpstan.neon");
        self::assertFileDoesNotExist("$phpstan/phpstan.neon.dist");
        self::assertFileExists("$phpstan/bootstrap.php");
    }

    /**
     * Pior caso do --version: quem pergunta as versões das ferramentas (bin/run-algorithm, a web) está com o diretório de
     * trabalho dentro da pasta do projeto analisado. Nenhuma das duas ferramentas pode executar nada de lá.
     */
    #[DataProvider('traps')]
    public function testToolVersionsNeverExecuteTheProjectEvenWhenAskedFromInsideIt(string $trap): void
    {
        $script = 'require ' . var_export((string) realpath(self::ROOT . '/vendor/autoload.php'), true)
            . '; echo json_encode(Tcc\Analyzer::create()->toolVersions());';
        $run = ProcessRunner::run([PHP_BINARY, '-r', $script], self::TRAPS . "/$trap");

        self::assertSame(0, $run['exitCode'], $run['stderr']);
        $this->assertNothingWasExecuted();

        $versions = json_decode($run['stdout'], true, 512, JSON_THROW_ON_ERROR);
        self::assertStringStartsWith('PHPStan - PHP Static Analysis Tool 2.3.2', $versions['phpstan']);
        self::assertStringStartsWith('Psalm 6.20.1', $versions['psalm']);
    }

    /**
     * Controle: prova que as armadilhas funcionam. Rodando o Psalm do jeito ingênuo (--root na pasta do projeto e
     * sem a config gerada pelo PsalmRunner), o código delas É executado. O PsalmRunner existe para evitar isso.
     */
    public function testTrapsAreArmedAgainstANaivePsalmRun(): void
    {
        $expectedMarkers = [
            'vendor-autoload' => 'vendor-autoload',
            'composer-vendor-dir' => 'composer-vendor-dir',
            'psalm-config' => 'psalm-autoloader',
        ];

        foreach ($expectedMarkers as $trap => $marker) {
            ProcessRunner::run([
                PHP_BINARY,
                self::ROOT . '/vendor/bin/psalm',
                '--taint-analysis',
                '--no-cache',
                '--no-progress',
                '--output-format=json',
                '--root=' . realpath(self::TRAPS . "/$trap"),
            ], $this->tmp);

            self::assertFileExists($this->markers . "/$marker", "a armadilha $trap deveria disparar no jeito ingênuo");
        }
    }

    /**
     * Controle do PHPStan: prova que as armadilhas funcionam. Rodando o PHPStan do jeito ingênuo (com o diretório de
     * trabalho na pasta do projeto, sem a configuração gerada pelo PhpStanRunner), o código delas É executado, até no
     * `--version`. O PhpStanRunner existe para evitar isso.
     */
    public function testTrapsAreArmedAgainstANaivePhpStanRun(): void
    {
        $analyse = ['analyse', '--no-progress', '--error-format=json', '.'];

        self::assertSame(['vendor-autoload'], $this->naivePhpStan('vendor-autoload', $analyse));
        self::assertSame(['composer-vendor-dir'], $this->naivePhpStan('composer-vendor-dir', $analyse));
        self::assertSame(['phpstan-bootstrap'], $this->naivePhpStan('phpstan-config', $analyse));

        self::assertSame(['vendor-autoload'], $this->naivePhpStan('vendor-autoload', ['--version']));
        self::assertSame(['composer-vendor-dir'], $this->naivePhpStan('composer-vendor-dir', ['--version']));
        self::assertSame([], $this->naivePhpStan('phpstan-config', ['--version']), 'o --version não lê o phpstan.neon');
    }

    /**
     * Roda o PHPStan sem nenhum cuidado, a partir da pasta da armadilha.
     *
     * @param list<string> $arguments
     * @return list<string> os marcadores que o código do projeto criou
     */
    private function naivePhpStan(string $trap, array $arguments): array
    {
        $markers = $this->tmp . '/ingenuo-' . bin2hex(random_bytes(4));
        $previousTmpDir = getenv('TMPDIR');
        putenv('TCC_ARMADILHA_DIR=' . $markers);
        // O PHPStan ingênuo grava o cache em <TMPDIR>/phpstan; aqui ele cai na pasta do teste, que é apagada no final
        putenv('TMPDIR=' . $this->tmp);

        try {
            ProcessRunner::run([PHP_BINARY, self::ROOT . '/vendor/bin/phpstan', ...$arguments], self::TRAPS . "/$trap");
        } finally {
            putenv('TCC_ARMADILHA_DIR=' . $this->markers);
            putenv($previousTmpDir === false ? 'TMPDIR' : 'TMPDIR=' . $previousTmpDir);
        }

        return is_dir($markers) ? array_values(array_diff((array) scandir($markers), ['.', '..'])) : [];
    }

    private function assertNothingWasExecuted(): void
    {
        $created = is_dir($this->markers) ? array_values(array_diff((array) scandir($this->markers), ['.', '..'])) : [];

        self::assertSame([], $created, 'código do projeto analisado foi executado');
    }

    /** @param list<array<string, mixed>> $achados o Psalm leu o projeto: o XSS do index.php das armadilhas aparece */
    private function assertProjectWasAnalyzed(array $achados): void
    {
        self::assertSame(
            [['XSS', 'index.php', 8]],
            array_map(fn (array $a) => [$a['categoria'], $a['arquivo'], $a['linha']], $achados),
        );
    }

    private function zip(string $dir): string
    {
        $path = $this->tmp . '/projeto.zip';
        $zip = new ZipArchive();
        self::assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE));

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $zip->addFile($file->getPathname(), substr($file->getPathname(), strlen($dir) + 1));
        }

        $zip->close();

        return $path;
    }

    private static function remove(string $path): void
    {
        if (is_dir($path) && !is_link($path)) {
            foreach (array_diff((array) scandir($path), ['.', '..']) as $item) {
                self::remove("$path/$item");
            }

            rmdir($path);
        } elseif (file_exists($path) || is_link($path)) {
            unlink($path);
        }
    }
}
