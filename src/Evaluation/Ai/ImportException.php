<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Ai;

use RuntimeException;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * O import não pode seguir e nada foi gravado (a mensagem diz o que fazer): execução já importada, export que mudou,
 * estado das tentativas incoerente com o prompt ou o código atuais.
 */
final class ImportException extends RuntimeException
{
}
