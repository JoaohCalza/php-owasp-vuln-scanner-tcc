<?php

declare(strict_types=1);

namespace Tcc\PhpStan;

/**
 * Serviço do PHPStan (registrado na configuração gerada pelo PhpStanRunner) que entrega os FileFacts de um arquivo.
 * Lê o arquivo do disco e o interpreta uma vez; as regras de arquivo e de chamada que passam pelo mesmo arquivo
 * reaproveitam o resultado. Guarda só os últimos arquivos, para o uso de memória não crescer com o projeto.
 *
 * Lê o código como árvore, nunca o executa.
 */
final class FileFactsProvider
{
    private const KEPT_FILES = 6;

    /** @var array<string, FileFacts> */
    private array $cache = [];

    public function __construct(private readonly ProjectContext $project)
    {
    }

    public function forFile(string $path): FileFacts
    {
        if (isset($this->cache[$path])) {
            return $this->cache[$path];
        }

        $code = is_file($path) ? file_get_contents($path) : false;
        $facts = $code === false ? new FileFacts() : SourceScanner::scan($code, $this->project->relative($path));

        if (count($this->cache) >= self::KEPT_FILES) {
            array_shift($this->cache);
        }

        return $this->cache[$path] = $facts;
    }
}
