<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

use InvalidArgumentException;
use JsonException;
use Tcc\Evaluation\Files;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * O protocolo da IA lido de experimentos/ia/config.json (docs/metodologia-avaliacao.md, seções 5.3 e 5.4): a IA é
 * consultada à mão, pelo chat do claude.ai, e este arquivo guarda só o que o executor precisa saber dessa consulta:
 * o modelo padrão (o texto que o usuário digita em --modelo, por padrão), a versão do prompt, quantas novas tentativas
 * de formato valem e a pasta padrão dos exports (fora do repositório). O SHA-256 do arquivo vai no registro de cada
 * execução.
 *
 * Há UMA execução por projeto em todo o fluxo: não é configurável.
 */
final readonly class AiConfig
{
    /** Execuções da IA por projeto (decisão de 27/10/2026): a variância da IA não é medida. */
    public const EXECUTIONS_PER_PROJECT = 1;

    /** Entrada do protocolo v1: o código inteiro vai no texto do prompt, colado no chat. */
    public const INPUT_CODE = 'codigo';

    /**
     * Entrada do protocolo v2 (revisão de 14/11/2026): o prompt traz só a lista de arquivos, e o agente lê o código numa
     * cópia isolada da pasta do projeto (agentWorkspaceDir).
     */
    public const INPUT_FOLDER = 'pasta';

    private function __construct(
        public string $protocol,
        public string $access,
        public string $defaultModel,
        public string $promptVersion,
        public int $formatRetries,
        public string $exportDir,
        public string $sha256,
        public string $input = self::INPUT_CODE,
        public ?string $agentWorkspaceDir = null,
    ) {
    }

    public function readsFolder(): bool
    {
        return $this->input === self::INPUT_FOLDER;
    }

    /**
     * @throws InvalidArgumentException arquivo ausente, JSON inválido ou valor fora do esperado
     */
    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            throw new InvalidArgumentException("Configuração da IA não encontrada: $path");
        }

        $raw = Files::read($path);

        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException("$path não é um JSON válido: " . $e->getMessage(), 0, $e);
        }

        if (!is_array($data) || array_is_list($data)) {
            throw new InvalidArgumentException("$path deve conter um objeto JSON");
        }

        $retries = $data['novas_tentativas_formato'] ?? null;

        if (!is_int($retries) || $retries < 0) {
            throw new InvalidArgumentException('"novas_tentativas_formato" deve ser um inteiro maior ou igual a 0');
        }

        $exportDir = self::string($data, 'pasta_exports');

        if (!str_starts_with($exportDir, '/')) {
            throw new InvalidArgumentException('"pasta_exports" deve ser um caminho absoluto (fora do repositório)');
        }

        $input = $data['entrada'] ?? self::INPUT_CODE;

        if (!in_array($input, [self::INPUT_CODE, self::INPUT_FOLDER], true)) {
            throw new InvalidArgumentException('"entrada" deve ser "' . self::INPUT_CODE . '" ou "' . self::INPUT_FOLDER . '"');
        }

        $workspace = null;

        if ($input === self::INPUT_FOLDER) {
            $workspace = self::string($data, 'pasta_agente');

            if (!str_starts_with($workspace, '/')) {
                throw new InvalidArgumentException('"pasta_agente" deve ser um caminho absoluto (fora do repositório)');
            }

            $workspace = rtrim($workspace, '/');
        }

        return new self(
            self::string($data, 'protocolo'),
            self::string($data, 'acesso'),
            self::string($data, 'modelo_padrao'),
            self::string($data, 'prompt_versao'),
            $retries,
            rtrim($exportDir, '/'),
            hash('sha256', $raw),
            $input,
            $workspace,
        );
    }

    /** Respostas que valem por projeto: a original e as novas tentativas de formato (1 + 2 = 3). */
    public function maxAttempts(): int
    {
        return 1 + $this->formatRetries;
    }

    /** @param array<array-key, mixed> $data */
    private static function string(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException("\"$key\" deve ser um texto não vazio");
        }

        return $value;
    }
}
