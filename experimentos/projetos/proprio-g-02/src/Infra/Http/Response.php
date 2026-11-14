<?php

declare(strict_types=1);

namespace Clinica\Infra\Http;

final class Response
{
    private array $headers = [];

    public function withHeader(string $name, string $value): self
    {
        $clone = clone $this;
        $clone->headers[$name] = $value;

        return $clone;
    }

    public function html(string $body, int $status = 200): void
    {
        http_response_code($status);
        $this->sendHeaders(['Content-Type' => 'text/html; charset=utf-8']);
        echo $body;
    }

    public function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        $this->sendHeaders(['Content-Type' => 'application/json; charset=utf-8']);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    }

    public function attachment(string $content, string $downloadName, string $mime): void
    {
        $this->sendHeaders([
            'Content-Type' => $mime,
            'Content-Length' => (string) strlen($content),
            'Content-Disposition' => 'attachment; filename="' . rawurlencode($downloadName) . '"',
        ]);
        print $content;
    }

    public function notFound(string $message = 'Registro não encontrado.'): void
    {
        $this->html('<div class="alert alert-warning">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</div>', 404);
    }

    private function sendHeaders(array $defaults): void
    {
        if (headers_sent()) {
            return;
        }

        foreach (array_merge($defaults, $this->headers) as $name => $value) {
            header($name . ': ' . $value);
        }

        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
    }
}
