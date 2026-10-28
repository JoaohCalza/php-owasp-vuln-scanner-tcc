<?php

declare(strict_types=1);

namespace Tcc\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tcc\Psalm\HttpInputSources;
use Tcc\Psalm\MysqliEscapeFlows;
use Tcc\Psalm\TaintPlugin;
use Tcc\Tool\PsalmIssueMapper;

/**
 * As regras próprias ficam em três lugares que precisam concordar: os stubs (config/psalm/stubs), o plugin
 * (src/Psalm) e o mapeador (src/Tool/PsalmIssueMapper).
 */
final class PsalmRulesConsistencyTest extends TestCase
{
    private const STUBS = __DIR__ . '/../../config/psalm/stubs';

    public function testPartialProtectionStubsUseThePluginMarker(): void
    {
        $stub = (string) file_get_contents(self::STUBS . '/protections.phpstub');

        // Cada função de proteção parcial declarada no stub acrescenta o marcador do plugin
        foreach (['mysqli_real_escape_string', 'mysqli_escape_string', 'addslashes', 'quote', 'escapeshellcmd', 'basename'] as $function) {
            self::assertMatchesRegularExpression(
                '/@psalm-taint-unescape ' . preg_quote(TaintPlugin::PARTIAL_PROTECTION_TAINT, '/') . '\s+\*\/\s+(public )?function ' . $function . '\(/',
                $stub,
                $function,
            );
        }
    }

    /** filter_input (plugin) e filter_var (stub) aplicam a mesma regra a cada filtro (decisões 1 e 3 de 27/10/2026). */
    public function testFilterInputAndFilterVarFollowTheSameFilterRules(): void
    {
        $stub = (string) file_get_contents(self::STUBS . '/protections.phpstub');
        preg_match_all("/@psalm-taint-escape \\(\\\$filter is (\\d+) \\? '(\\w+)' : null\\)/", $stub, $matches, PREG_SET_ORDER);

        $escapes = [];

        foreach ($matches as [, $filter, $kind]) {
            $escapes[(int) $filter][] = $kind;
        }

        ksort($escapes);
        $inScope = ['sql', 'html', 'has_quotes', 'shell', 'eval', 'callable', 'include', 'file'];
        $pluginFilters = array_merge(HttpInputSources::NEUTRALIZING_FILTERS, HttpInputSources::HTML_ONLY_FILTERS);
        sort($pluginFilters);

        self::assertSame($pluginFilters, array_keys($escapes), 'os mesmos filtros no stub e no plugin');

        foreach (HttpInputSources::NEUTRALIZING_FILTERS as $filter) {
            self::assertSame([], array_diff($inScope, $escapes[$filter]), "filtro $filter neutraliza todas as categorias");
        }

        foreach (HttpInputSources::HTML_ONLY_FILTERS as $filter) {
            self::assertSame(['html'], $escapes[$filter], "filtro $filter só remove html");
        }
    }

    public function testEveryPartialProtectionOfTheMapperIsImplementedByAStubOrThePlugin(): void
    {
        $stubs = (string) file_get_contents(self::STUBS . '/protections.phpstub');

        foreach (PsalmIssueMapper::PARTIAL_PROTECTIONS as $category => $functions) {
            foreach ($functions as $function) {
                $method = str_contains($function, '::') ? explode('::', $function)[1] : $function;
                $inPlugin = str_starts_with($function, 'mysqli::') && in_array($method, MysqliEscapeFlows::METHODS, true);
                $inStub = preg_match('/function ' . preg_quote($method, '/') . '\(/', $stubs) === 1;
                $psalmBuiltIn = $function === 'strip_tags'; // o próprio Psalm já remove só "html"

                self::assertTrue($inPlugin || $inStub || $psalmBuiltIn, "$category: $function");
            }
        }
    }
}
