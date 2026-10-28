<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Uma resposta colada do chat para ser importada (uma tentativa): o projeto, o arquivo com o texto, e o que só o usuário
 * sabe e informa à mão: o modelo (texto livre), a data da consulta e se o raciocínio estendido estava ligado.
 */
final readonly class ImportRequest
{
    public const REASONING_ON = 'sim';
    public const REASONING_OFF = 'nao';

    /**
     * @param string $reasoning "sim" ou "nao": o raciocínio estendido do chat estava ligado?
     * @param string|null $consultationDate AAAA-MM-DD; null = a data de hoje (e o registro diz que foi o padrão)
     * @param bool $refusal o modelo recusou a tarefa de forma explícita: a tentativa vale como RECUSA, sem validar o texto
     * @param bool $force descarta o que já existe do projeto e recomeça na tentativa 1
     * @param string|null $exportDir pasta dos exports, para conferir o arquivo exportado (null = não conferir)
     */
    public function __construct(
        public string $project,
        public string $answerFile,
        public string $reasoning,
        public string $model,
        public ?string $consultationDate = null,
        public bool $refusal = false,
        public bool $force = false,
        public ?string $exportDir = null,
    ) {
        if (!in_array($reasoning, [self::REASONING_ON, self::REASONING_OFF], true)) {
            throw new InvalidArgumentException('--raciocinio deve ser "sim" ou "nao" (o raciocínio estendido estava ligado?)');
        }

        if (trim($model) === '') {
            throw new InvalidArgumentException('O modelo informado está vazio.');
        }

        if ($consultationDate !== null) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $consultationDate);

            if ($date === false || $date->format('Y-m-d') !== $consultationDate) {
                throw new InvalidArgumentException("--data deve ser uma data válida no formato AAAA-MM-DD: $consultationDate");
            }
        }
    }
}
