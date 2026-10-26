<?php

declare(strict_types=1);

namespace Tcc;

use InvalidArgumentException;
use Tcc\Enum\Category;
use Tcc\Enum\Confidence;
use Tcc\Enum\Detector;
use Tcc\Enum\Severity;

/**
 * Representa UMA vulnerabilidade encontrada (achado): categoria, CWE, local do sink, origem do dado,
 * severidade, confiança, descrição, recomendação e quem detectou. Valida se o CWE pertence à categoria e sabe se
 * converter para o formato JSON de saída (docs/formato-saida.md). Um achado = um sink.
 */
final readonly class Finding
{
    public function __construct(
        public Category $category,
        public int $cwe,
        public Location $sink,
        public Severity $severity,
        public Confidence $confidence,
        public string $description,
        public string $recommendation,
        public Detector $detector,
        public ?Location $source = null,
    ) {
        if (!in_array($cwe, $category->acceptedCwes(), true)) {
            throw new InvalidArgumentException("CWE-$cwe não pertence a {$category->value}");
        }
    }

    public function owasp(): string
    {
        return Category::owaspForCwe($this->cwe);
    }

    /** Chave usada para remover duplicatas (mesmo sink, mesma categoria). */
    public function key(): string
    {
        return "{$this->category->value}|{$this->sink->file}|{$this->sink->line}";
    }

    /** Estrutura definida em docs/formato-saida.md (sem o detector, que não faz parte do formato comum). */
    public function toArray(): array
    {
        $data = [
            'categoria' => $this->category->value,
            'cwe' => $this->cwe,
            'owasp' => $this->owasp(),
            'arquivo' => $this->sink->file,
            'linha' => $this->sink->line,
            'severidade' => $this->severity->value,
            'confianca' => $this->confidence->value,
        ];

        if ($this->category->isTaintFlow()) {
            $data['origem'] = $this->source?->toArray();
        }

        $data['descricao'] = $this->description;
        $data['recomendacao'] = $this->recommendation;

        return $data;
    }
}
