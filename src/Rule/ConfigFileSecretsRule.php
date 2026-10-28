<?php

declare(strict_types=1);

namespace Tcc\Rule;

use InvalidArgumentException;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use Tcc\Ast\LiteralString;
use Tcc\Ast\PhpFile;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\Detector;
use Tcc\Finding;
use Tcc\Location;
use Tcc\ProjectFiles;
use Tcc\Recommendation;
use Tcc\Rule\Config\ConfigEntry;
use Tcc\Rule\Config\EnvParser;
use Tcc\Rule\Config\IniParser;
use Tcc\Rule\Config\JsonParser;
use Tcc\Rule\Config\PhpConfigArray;
use Tcc\Rule\Config\YamlParser;
use Tcc\Rule\Secret\Placeholder;
use Tcc\Rule\Secret\SecretFormat;
use Tcc\Rule\Secret\SecretName;

/**
 * REGRA PRÓPRIA (categoria 7, arquivos de configuração), SEM PHPStan: segredos versionados em `.env`, `.env.*`, `*.ini`,
 * `*.yml`/`*.yaml`, `*.json` e `config.php` que retorna array (docs/escopo-vulnerabilidades.md, seção 7). Cada achado é
 * CREDENCIAL_HARDCODED, CWE-260 (A02), severidade ALTA, detector REGRA_PROPRIA, na linha do VALOR:
 *
 *  - chave cujo NOME indica segredo (SecretName, mesma regra do código .php) com valor preenchido que não é marcador
 *    nem frase (Placeholder: "changeme", "Informe a senha") -> confiança MÉDIA;
 *  - valor em formato conhecido de segredo (SecretFormat), em qualquer chave, ou uma chave PEM em qualquer linha do
 *    arquivo -> confiança ALTA.
 *
 * Cada formato tem um leitor simples e tolerante (src/Rule/Config), que informa a linha do valor. Referências a
 * variáveis de ambiente (`${DB_PASSWORD}`, `%env(...)%`) e marcadores (`changeme`) não são reportados.
 * package.json, package-lock.json, composer.json e tsconfig.json são manifestos de ferramentas e ficam de fora.
 * .xml, .neon e .conf não fazem parte do conjunto de arquivos do projeto (Tcc\ProjectFiles), então nem o upload nem a
 * entrada da IA os incluem.
 */
final class ConfigFileSecretsRule implements RuleInterface
{
    private const IGNORED_JSON = ['package.json', 'package-lock.json', 'npm-shrinkwrap.json', 'composer.json', 'tsconfig.json'];

    public function apply(string $projectDir): array
    {
        $root = realpath($projectDir);

        if ($root === false || !is_dir($root)) {
            throw new InvalidArgumentException("Pasta do projeto não encontrada: $projectDir");
        }

        $findings = [];

        foreach (ProjectFiles::list($root) as $relative) {
            $contents = self::kind($relative) === null ? false : file_get_contents("$root/$relative");

            if ($contents === false) {
                continue;
            }

            foreach ($this->findingsOf($relative, $contents) as $finding) {
                $findings[] = $finding;
            }
        }

        return $findings;
    }

    /** @return 'env'|'ini'|'yaml'|'json'|'php'|null o tipo de arquivo de configuração, ou null se não é lido por esta regra */
    private static function kind(string $relative): ?string
    {
        $file = strtolower(basename($relative));
        $extension = pathinfo($file, PATHINFO_EXTENSION);

        return match (true) {
            str_starts_with($file, '.env') || $extension === 'env' => 'env',
            $extension === 'ini' => 'ini',
            $extension === 'yml' || $extension === 'yaml' => 'yaml',
            $extension === 'json' && !in_array($file, self::IGNORED_JSON, true) => 'json',
            ProjectFiles::isPhp($relative) && PhpConfigArray::looksLikeConfig($relative) => 'php',
            default => null,
        };
    }

    /** @return list<Finding> */
    private function findingsOf(string $relative, string $contents): array
    {
        $kind = self::kind($relative);
        $lines = [];

        if ($kind === 'php') {
            $entries = self::phpEntries($contents);

            if ($entries === null) {
                return []; // não devolve um array de configuração: o arquivo é código, das regras do PHPStan
            }
        } else {
            $entries = match ($kind) {
                'env' => EnvParser::parse($contents),
                'ini' => IniParser::parse($contents),
                'yaml' => YamlParser::parse($contents),
                default => JsonParser::parse($contents),
            };

            // Formatos conhecidos valem em qualquer linha (inclusive no corpo de um bloco PEM)
            foreach (ProjectFiles::splitLines($contents) as $index => $text) {
                $format = SecretFormat::detect($text);

                if ($format !== null) {
                    $lines[$index + 1] = ['format' => $format, 'key' => null];
                }
            }
        }

        foreach ($entries as $entry) {
            $format = SecretFormat::detect($entry->value);

            if ($format !== null) {
                $lines[$entry->line] = ['format' => $format, 'key' => $entry->key];
            } elseif ($entry->key !== null && !isset($lines[$entry->line]) && SecretName::classify($entry->key) !== null
                && !Placeholder::is($entry->value) && !Placeholder::isSentence($entry->value)
            ) {
                $lines[$entry->line] = ['format' => null, 'key' => $entry->key];
            }
        }

        ksort($lines);
        $findings = [];

        foreach ($lines as $line => $hit) {
            $findings[] = new Finding(
                Category::HARDCODED_CREDENTIAL,
                260,
                new Location($relative, $line),
                Category::HARDCODED_CREDENTIAL->baseSeverity(),
                $hit['format'] !== null ? Confidence::HIGH : Confidence::MEDIUM,
                $hit['format'] !== null
                    ? sprintf('Segredo versionado em arquivo de configuração: valor no formato de %s.', SecretFormat::label($hit['format']))
                    : sprintf("Segredo versionado em arquivo de configuração: a chave '%s' tem valor preenchido.", self::shorten((string) $hit['key'])),
                Recommendation::forCategory(Category::HARDCODED_CREDENTIAL),
                Detector::OWN_RULE,
            );
        }

        return $findings;
    }

    /**
     * Os valores de texto do `return [...]` de um arquivo de configuração em PHP (de qualquer profundidade), na linha do
     * literal; null se o arquivo não devolve um array.
     *
     * @return list<ConfigEntry>|null
     */
    private static function phpEntries(string $contents): ?array
    {
        $file = PhpFile::parse($contents);
        $array = $file === null ? null : PhpConfigArray::returnedArray($file->statements);

        if ($array === null) {
            return null;
        }

        $entries = [];

        /** @var ArrayItem $item */
        foreach ((new NodeFinder())->findInstanceOf($array, ArrayItem::class) as $item) {
            $value = LiteralString::of($item->value);

            if ($value !== null && !$item->unpack) {
                $entries[] = new ConfigEntry($item->value->getStartLine(), $item->key instanceof String_ ? $item->key->value : null, $value);
            }
        }

        return $entries;
    }

    private static function shorten(string $text): string
    {
        return strlen($text) > 60 ? substr($text, 0, 60) . '...' : $text;
    }
}
