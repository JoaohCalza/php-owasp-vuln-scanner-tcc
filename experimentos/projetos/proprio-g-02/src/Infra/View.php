<?php

declare(strict_types=1);

namespace Clinica\Infra;

use RuntimeException;

final class View
{
    private string $base;

    private array $shared = [];

    public function __construct(string $base)
    {
        $this->base = rtrim($base, '/');
    }

    public function share(string $key, $value): void
    {
        $this->shared[$key] = $value;
    }

    public function render(string $template, array $data = []): string
    {
        $file = $this->base . '/' . $template . '.php';

        if (!is_file($file)) {
            throw new RuntimeException('Template não encontrado: ' . $template);
        }

        $vars = array_merge($this->shared, $data);

        ob_start();
        (static function (string $__file, array $__vars): void {
            extract($__vars, EXTR_SKIP);
            require $__file;
        })($file, $vars);

        return (string) ob_get_clean();
    }

    public function display(string $template, array $data = []): void
    {
        echo $this->render($template, $data);
    }

    public function partial(string $name, array $data = []): void
    {
        extract(array_merge($this->shared, $data), EXTR_SKIP);

        include $this->base . '/' . $name . '.php';
    }

    public function exists(string $template): bool
    {
        return is_file($this->base . '/' . $template . '.php');
    }
}
