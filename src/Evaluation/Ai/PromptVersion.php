<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

use InvalidArgumentException;
use JsonException;
use RuntimeException;
use Tcc\Evaluation\Files;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Uma versão do prompt da IA, em experimentos/ia/prompts/<versão>/:
 * - prompt.md: o texto inteiro que vai na primeira mensagem de um chat novo (o chat do claude.ai não tem mensagem de
 *   sistema): as regras do escopo, o formato da resposta e, no lugar de {{PROJETO}}, o código do projeto;
 * - sha256.json: o SHA-256 do prompt (`sha256sum prompt.md`).
 *
 * Uma versão é imutável depois de usada. O carregamento recusa uma pasta cujo prompt.md não bate com o sha256.json:
 * quem precisa de outro prompt cria a versão seguinte (v2...). O hash da versão vai no registro de toda execução.
 * O prompt não recebe nada do algoritmo, do gabarito nem dos projetos (exceto o código do projeto analisado, que entra
 * só no lugar de {{PROJETO}}).
 */
final readonly class PromptVersion
{
    public const PROMPT_FILE = 'prompt.md';
    public const MANIFEST_FILE = 'sha256.json';
    public const PLACEHOLDER = '{{PROJETO}}';

    /**
     * @param string $template o conteúdo do prompt.md, byte a byte, com o marcador {{PROJETO}}
     * @param array<string, string> $fileHashes nome do arquivo => SHA-256
     */
    private function __construct(
        public string $version,
        public string $template,
        public string $sha256,
        public array $fileHashes,
    ) {
    }

    public static function load(string $promptsDir, string $version): self
    {
        [$directory, $template] = self::read($promptsDir, $version);
        $hash = hash('sha256', $template);
        $manifestPath = "$directory/" . self::MANIFEST_FILE;

        if (!is_file($manifestPath)) {
            throw new RuntimeException(
                "O prompt $version não tem $manifestPath. Gere-o uma única vez, antes do primeiro uso: "
                . "php bin/run-ai --prompt $version --gerar-manifesto",
            );
        }

        try {
            $manifest = json_decode(Files::read($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException("$manifestPath não é um JSON válido: " . $e->getMessage(), 0, $e);
        }

        $expectedFiles = is_array($manifest) && is_array($manifest['arquivos'] ?? null) ? $manifest['arquivos'] : [];

        if (($manifest['sha256'] ?? null) !== $hash || $expectedFiles !== [self::PROMPT_FILE => $hash]) {
            throw new RuntimeException(
                "O " . self::PROMPT_FILE . " do prompt $version não bate com o $manifestPath. Uma versão do prompt nunca é "
                . 'editada depois de usada: crie a versão seguinte (v2...) em vez de alterar a ' . $version . '.',
            );
        }

        if (substr_count($template, self::PLACEHOLDER) !== 1) {
            throw new RuntimeException(
                'O ' . self::PROMPT_FILE . " do prompt $version precisa ter " . self::PLACEHOLDER . ' exatamente uma vez.',
            );
        }

        return new self($version, $template, $hash, [self::PROMPT_FILE => $hash]);
    }

    /**
     * Grava o sha256.json de uma versão nova. Recusa sobrescrever: o manifesto de uma versão já gerada não muda.
     *
     * @return string o caminho do manifesto
     */
    public static function writeManifest(string $promptsDir, string $version): string
    {
        [$directory, $template] = self::read($promptsDir, $version);
        $manifestPath = "$directory/" . self::MANIFEST_FILE;

        if (is_file($manifestPath)) {
            throw new RuntimeException(
                "$manifestPath já existe e não é sobrescrito: uma versão do prompt é imutável. Crie a versão seguinte.",
            );
        }

        $hash = hash('sha256', $template);
        Files::writeAtomically($manifestPath, Files::encodeJson([
            'versao' => $version,
            'algoritmo' => 'sha256',
            'arquivos' => [self::PROMPT_FILE => $hash],
            'sha256' => $hash,
            'como_conferir' => 'sha256sum ' . self::PROMPT_FILE,
        ]));

        return $manifestPath;
    }

    /**
     * O texto para colar no chat: o prompt com o código do projeto no lugar de {{PROJETO}} (uma única vez, sem reexaminar
     * o código). Só depende do prompt e do código, então a mesma entrada gera sempre os mesmos bytes.
     */
    public function render(string $projectText): string
    {
        $position = (int) strpos($this->template, self::PLACEHOLDER);

        return substr($this->template, 0, $position) . $projectText
            . substr($this->template, $position + strlen(self::PLACEHOLDER));
    }

    /**
     * @return array{0: string, 1: string} a pasta da versão e o conteúdo do prompt.md
     */
    private static function read(string $promptsDir, string $version): array
    {
        if (preg_match('/^v[1-9][0-9]*$/', $version) !== 1) {
            throw new InvalidArgumentException("Versão de prompt inválida: $version (esperado v1, v2...)");
        }

        $directory = rtrim($promptsDir, '/') . "/$version";

        if (!is_dir($directory)) {
            throw new RuntimeException("Prompt $version não encontrado: $directory");
        }

        return [$directory, Files::read("$directory/" . self::PROMPT_FILE)];
    }
}
