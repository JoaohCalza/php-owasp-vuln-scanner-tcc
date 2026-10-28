<?php

declare(strict_types=1);

namespace Tcc\PhpStan;

use InvalidArgumentException;
use JsonException;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\CryptoSubgroup;
use Tcc\Enum\Severity;

/**
 * Uma evidência das categorias 7 e 8 encontrada por uma regra PRÓPRIA que roda dentro do PHPStan: o que foi achado
 * (kind), a classificação (categoria, CWE, severidade, confiança, subgrupo da criptografia) e os detalhes que o mapeador
 * usa para escrever a descrição (nome da variável, função, cifra...).
 *
 * É o contrato entre as regras (src/PhpStan/Rule) e o PhpStanIssueMapper. O PHPStan só devolve mensagem, linha e
 * identificador de cada erro (o formato JSON dele descarta o resto), então a evidência viaja assim:
 *
 *   identificador  "tcc." + kind                      ex.: tcc.credential.namedLiteral
 *   mensagem       JSON em ASCII, uma linha           {"v":1,"kind":"credential.namedLiteral","category":...}
 *   linha          a linha do sink (docs/metodologia-avaliacao.md, seção 1): a do literal, na categoria 7, e a da
 *                  chamada insegura, na categoria 8
 *
 * O prefixo "tcc." é o filtro do mapeador: tudo que o PHPStan reportar fora dele é descartado. A mensagem nunca leva
 * o valor do segredo, só nomes (variável, função), para a saída bruta guardada no banco não duplicar credenciais.
 */
final readonly class Evidence
{
    public const VERSION = 1;
    public const IDENTIFIER_PREFIX = 'tcc.';

    /** Literal com nome de segredo atribuído a variável, constante, propriedade ou chave de array. */
    public const NAMED_LITERAL = 'credential.namedLiteral';

    /** Literal num formato conhecido de segredo (AKIA..., PEM, ghp_...). */
    public const KNOWN_FORMAT = 'credential.knownFormat';

    /** Literal que é a senha de uma conexão de banco (new PDO, new mysqli, mysqli_connect, pg_connect). */
    public const CONNECTION_PASSWORD = 'credential.connectionPassword';

    /** Literal que é a chave de cifra de openssl_encrypt. */
    public const CIPHER_KEY = 'credential.cipherKey';

    /** md5, sha1, hash() ou crypt() aplicados a uma senha. */
    public const WEAK_PASSWORD_HASH = 'crypto.weakPasswordHash';

    /** Cifra ou modo fraco (DES, RC2, RC4, Blowfish, ECB, mcrypt_*, RSA com padding PKCS#1). */
    public const WEAK_CIPHER = 'crypto.weakCipher';

    /** IV literal, constante ou vazio em openssl_encrypt. */
    public const FIXED_IV = 'crypto.fixedIv';

    /** Categoria e subgrupo que cada tipo de evidência pode ter. */
    private const KINDS = [
        self::NAMED_LITERAL => [Category::HARDCODED_CREDENTIAL, null],
        self::KNOWN_FORMAT => [Category::HARDCODED_CREDENTIAL, null],
        self::CONNECTION_PASSWORD => [Category::HARDCODED_CREDENTIAL, null],
        self::CIPHER_KEY => [Category::HARDCODED_CREDENTIAL, null],
        self::WEAK_PASSWORD_HASH => [Category::INSECURE_CRYPTO, CryptoSubgroup::WEAK_PASSWORD_HASH],
        self::WEAK_CIPHER => [Category::INSECURE_CRYPTO, CryptoSubgroup::WEAK_ALGORITHM],
        self::FIXED_IV => [Category::INSECURE_CRYPTO, CryptoSubgroup::FIXED_IV_OR_KEY],
    ];

    private const MAX_TEXT = 120;

    /** @var array<string, string|int|bool|null> */
    public array $details;

    /**
     * @param array<string, string|int|bool|null> $details
     */
    public function __construct(
        public string $kind,
        public Category $category,
        public int $cwe,
        public Severity $severity,
        public Confidence $confidence,
        public ?CryptoSubgroup $subgroup = null,
        array $details = [],
    ) {
        if (!isset(self::KINDS[$kind])) {
            throw new InvalidArgumentException("Tipo de evidência desconhecido: $kind");
        }

        [$expectedCategory, $expectedSubgroup] = self::KINDS[$kind];

        if ($category !== $expectedCategory || $subgroup !== $expectedSubgroup) {
            throw new InvalidArgumentException("Categoria ou subgrupo incoerente com o tipo $kind");
        }

        if (!in_array($cwe, $category->acceptedCwes(), true)) {
            throw new InvalidArgumentException("CWE-$cwe não pertence a {$category->value}");
        }

        $this->details = array_map(
            static fn (string|int|bool|null $value) => is_string($value) ? self::clean($value) : $value,
            $details,
        );
    }

    /** Identificador do erro no PHPStan: tcc.credential.namedLiteral etc. (só letras, dígitos e pontos). */
    public function identifier(): string
    {
        return self::IDENTIFIER_PREFIX . $this->kind;
    }

    /** JSON em ASCII (sem acentos nem barras escapadas), uma linha, que vai na mensagem do erro. */
    public function toMessage(): string
    {
        return json_encode([
            'v' => self::VERSION,
            'kind' => $this->kind,
            'category' => $this->category->value,
            'cwe' => $this->cwe,
            'severity' => $this->severity->value,
            'confidence' => $this->confidence->value,
            'subgroup' => $this->subgroup?->name,
            'details' => $this->details,
        ], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }

    /**
     * Lê a evidência de um erro do PHPStan. Devolve null se a mensagem não for uma evidência válida desta versão
     * (JSON inválido, versão diferente, identificador que não bate com o tipo, enum ou CWE inválidos...).
     */
    public static function fromMessage(string $message, string $identifier): ?self
    {
        try {
            $data = json_decode($message, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        if (!is_array($data) || ($data['v'] ?? null) !== self::VERSION || !is_string($data['kind'] ?? null)
            || $identifier !== self::IDENTIFIER_PREFIX . $data['kind'] || !isset(self::KINDS[$data['kind']])
        ) {
            return null;
        }

        $category = is_string($data['category'] ?? null) ? Category::tryFrom($data['category']) : null;
        $severity = is_string($data['severity'] ?? null) ? Severity::tryFrom($data['severity']) : null;
        $confidence = is_string($data['confidence'] ?? null) ? Confidence::tryFrom($data['confidence']) : null;
        $subgroup = null;

        if (is_string($data['subgroup'] ?? null)) {
            foreach (CryptoSubgroup::cases() as $case) {
                if ($case->name === $data['subgroup']) {
                    $subgroup = $case;
                }
            }
        }

        $details = $data['details'] ?? null;

        if ($category === null || $severity === null || $confidence === null || !is_int($data['cwe'] ?? null)
            || !is_array($details)
        ) {
            return null;
        }

        foreach ($details as $key => $value) {
            if (!is_string($key) || !(is_string($value) || is_int($value) || is_bool($value) || $value === null)) {
                return null;
            }
        }

        try {
            return new self($data['kind'], $category, $data['cwe'], $severity, $confidence, $subgroup, $details);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /** Texto curto e imprimível: um nome vindo do código analisado não pode levar a mensagem a passar de uma linha. */
    private static function clean(string $text): string
    {
        $text = (string) preg_replace('/[\x00-\x1f\x7f]+/', ' ', $text);

        return strlen($text) > self::MAX_TEXT ? substr($text, 0, self::MAX_TEXT) . '...' : $text;
    }
}
