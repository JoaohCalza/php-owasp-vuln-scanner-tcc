<?php

declare(strict_types=1);

namespace Tcc\PhpStan;

use PhpParser\NodeTraverser;
use Tcc\Ast\PhpFile;
use Tcc\Rule\Config\PhpConfigArray;

/**
 * REGRA PRÓPRIA (categoria 7, parte sintática): lê o código de um arquivo .php como árvore (nikic/php-parser) e
 * devolve os FileFacts. Roda dentro do PHPStan, chamada pela regra de arquivo HardcodedLiteralRule e pelas regras de
 * chamada (que consultam o índice de definições e os contextos de senha). Nada aqui usa tipos: o que depende do valor
 * resolvido pelo PHPStan (cifra, IV, senha de conexão) fica nas regras de chamada.
 *
 * Padrões (docs/escopo-vulnerabilidades.md, seção 7), sempre na linha do LITERAL:
 *  - string literal não vazia, que não é marcador nem frase (Placeholder), atribuída a algo cujo NOME indica segredo
 *    (SecretName): variável ($dbPassword = 'x'), propriedade ($this->token = 'x', ou declarada com valor padrão),
 *    chave de array ($cfg['pass'] = 'x' e ['password' => 'x']), constante (const X = 'x' e define('X', 'x')), parâmetro
 *    com valor padrão (function f($senha = 'x')) e variável estática;
 *  - literal num formato conhecido de segredo (SecretFormat), em qualquer string do arquivo.
 * Não reporta comparações, leituras (getenv, $_ENV), chamadas com literal ou valores que não são literais puros.
 *
 * Os arrays devolvidos por um arquivo de configuração (config.php que faz `return [...]`) pertencem ao scanner de
 * arquivos de configuração e são ignorados aqui (PhpConfigArray).
 */
final class SourceScanner
{
    /**
     * @param string|null $relativePath caminho do arquivo dentro do projeto, ou null se desconhecido
     */
    public static function scan(string $code, ?string $relativePath = null): FileFacts
    {
        $file = PhpFile::parse($code);

        if ($file === null) {
            return new FileFacts();
        }

        $configArray = $relativePath !== null && PhpConfigArray::looksLikeConfig($relativePath)
            ? PhpConfigArray::returnedArray($file->statements)
            : null;
        $visitor = new ScanVisitor($configArray);

        (new NodeTraverser($visitor))->traverse($file->statements);

        return new FileFacts($visitor->occurrences, $visitor->definitions, $visitor->passwordHashes);
    }
}
