<?php

declare(strict_types=1);

namespace Tcc;

/**
 * Log de depuração de uma análise: o que o algoritmo descartou ou ajustou e por quê (issues fora do escopo, sinks
 * fora da lista, casos seguros reconhecidos...). Não faz parte do JSON de saída. A CLI imprime os avisos sempre
 * (no stderr) e o log inteiro com --debug. Serve para auditar os experimentos (ex.: por que um issue do Psalm não
 * virou achado, ou por que um arquivo ficou sem análise).
 */
final class DebugLog
{
    /** @var list<string> */
    private array $messages = [];

    /** @var list<string> */
    private array $warnings = [];

    public function add(string $message): void
    {
        $this->messages[] = $message;
    }

    /** Algo que pode afetar o resultado (ex.: arquivo que as ferramentas não conseguem ler). */
    public function warn(string $message): void
    {
        $this->warnings[] = $message;
        $this->messages[] = "AVISO: $message";
    }

    /** @return list<string> */
    public function messages(): array
    {
        return $this->messages;
    }

    /** @return list<string> */
    public function warnings(): array
    {
        return $this->warnings;
    }
}
