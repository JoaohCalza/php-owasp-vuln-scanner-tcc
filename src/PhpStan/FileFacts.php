<?php

declare(strict_types=1);

namespace Tcc\PhpStan;

/**
 * O que a leitura SINTÁTICA de um arquivo .php (SourceScanner) descobre e as regras do PHPStan consultam:
 *
 * - as ocorrências de credencial que não dependem de tipos: literal atribuído a algo com nome de segredo e literal num
 *   formato conhecido de segredo (a regra de arquivo HardcodedLiteralRule só as repassa ao PHPStan);
 * - o índice de definições: onde cada literal de string do arquivo é atribuído (a que nome e em que linha). O PHPStan
 *   resolve o VALOR que chega a uma conexão ou a openssl_encrypt, mas não diz de que linha ele veio; o índice liga o
 *   valor ao literal, para o achado ficar na linha do literal (docs/metodologia-avaliacao.md, seção 1);
 * - as chamadas de md5/sha1/hash/crypt que estão em contexto de senha (posição no arquivo => contexto).
 *
 * É imutável e não guarda o valor dos segredos: o índice usa o sha1 do valor como chave.
 */
final class FileFacts
{
    /**
     * @param list<Occurrence> $occurrences
     * @param array<string, list<array{key: string, line: int}>> $definitions sha1(valor) => definições do literal
     * @param array<int, array{context: string, name: string}> $passwordHashes posição inicial (bytes) da chamada => contexto
     */
    public function __construct(
        public readonly array $occurrences = [],
        private readonly array $definitions = [],
        private readonly array $passwordHashes = [],
    ) {
    }

    /**
     * Linha do literal que define $value e que está ligado à chave $key do uso (ex.: '$dbPassword', 'DB_PASS'). Com
     * várias definições do mesmo valor, vale a da mesma chave e, entre elas, a mais próxima ANTES de $nearLine (se não
     * houver nenhuma antes, a primeira depois). Null se o arquivo não tem esse literal atribuído a nada.
     */
    public function locate(string $key, string $value, int $nearLine): ?int
    {
        $entries = $this->definitions[sha1($value)] ?? [];

        if ($entries === []) {
            return null;
        }

        $sameKey = array_values(array_filter($entries, static fn (array $entry) => $entry['key'] === $key));
        $candidates = $key !== '' && $sameKey !== [] ? $sameKey : $entries;
        $lines = array_map(static fn (array $entry) => $entry['line'], $candidates);
        $before = array_filter($lines, static fn (int $line) => $line <= $nearLine);

        return $before !== [] ? max($before) : min($lines);
    }

    /** @return array{context: string, name: string}|null contexto de senha da chamada que começa nesta posição */
    public function passwordHashContext(int $position): ?array
    {
        return $this->passwordHashes[$position] ?? null;
    }
}
