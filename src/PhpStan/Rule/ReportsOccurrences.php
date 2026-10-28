<?php

declare(strict_types=1);

namespace Tcc\PhpStan\Rule;

use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\RuleErrorBuilder;
use Tcc\PhpStan\Occurrence;

/**
 * Transforma as ocorrências de uma regra em erros do PHPStan, no formato que o PhpStanIssueMapper lê
 * (veja Tcc\PhpStan\Evidence): identificador "tcc.<tipo>", mensagem em JSON e a linha do sink.
 *
 * Os erros são "não ignoráveis": um comentário `// @phpstan-ignore-line` no código analisado não pode esconder um achado.
 */
trait ReportsOccurrences
{
    /**
     * @param list<Occurrence> $occurrences
     * @return list<IdentifierRuleError>
     */
    private function errors(array $occurrences): array
    {
        $errors = [];

        foreach ($occurrences as $occurrence) {
            /** @var IdentifierRuleError $error */
            $error = RuleErrorBuilder::message($occurrence->evidence->toMessage())
                ->identifier($occurrence->evidence->identifier())
                ->line($occurrence->line)
                ->nonIgnorable()
                ->build();
            $errors[] = $error;
        }

        return $errors;
    }
}
