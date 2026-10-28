<?php

declare(strict_types=1);

namespace Tcc\Psalm;

use Psalm\Plugin\PluginEntryPointInterface;
use Psalm\Plugin\RegistrationInterface;
use SimpleXMLElement;

/**
 * Plugin do Psalm com REGRAS PRÓPRIAS do algoritmo que não cabem em stubs (config/psalm/stubs):
 * - HttpInputSources: sources HTTP do escopo que o Psalm não conhece;
 * - MysqliEscapeFlows: proteção parcial de mysqli::real_escape_string / mysqli::escape_string.
 *
 * Roda dentro do processo do Psalm (registrado no config/psalm.xml gerado pelo PsalmRunner). Usa classes internas
 * do Psalm (Psalm\Internal\...), por isso depende da versão fixada no composer.lock (6.20.1); os testes de
 * integração (grupo "psalm") verificam esse comportamento.
 */
final class TaintPlugin implements PluginEntryPointInterface
{
    /**
     * Tipo de taint marcador acrescentado pelas proteções parciais (stubs e MysqliEscapeFlows). Nenhum sink o
     * verifica: ele só impede que um caminho com proteção parcial se funda com um caminho sem proteção.
     */
    public const PARTIAL_PROTECTION_TAINT = 'tcc_protecao_parcial';

    public function __invoke(RegistrationInterface $registration, ?SimpleXMLElement $config = null): void
    {
        foreach ([HttpInputSources::class, MysqliEscapeFlows::class] as $handler) {
            class_exists($handler); // o Psalm exige a classe já carregada antes do registro
            $registration->registerHooksFromClass($handler);
        }
    }
}
