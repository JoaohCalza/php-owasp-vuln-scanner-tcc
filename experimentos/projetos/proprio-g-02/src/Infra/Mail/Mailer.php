<?php

declare(strict_types=1);

namespace Clinica\Infra\Mail;

final class Mailer
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function send(string $to, string $subject, string $htmlBody, array $attachments = []): bool
    {
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $boundary = 'b' . bin2hex(random_bytes(8));
        $headers = [
            'From: ' . $this->fromHeader(),
            'MIME-Version: 1.0',
            'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
        ];

        $body = '--' . $boundary . "\r\n"
            . "Content-Type: text/html; charset=utf-8\r\n\r\n"
            . $htmlBody . "\r\n";

        foreach ($attachments as $name => $content) {
            $body .= '--' . $boundary . "\r\n"
                . 'Content-Type: application/octet-stream; name="' . addcslashes((string) $name, '"') . "\"\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($content)) . "\r\n";
        }

        $body .= '--' . $boundary . '--';

        return mail($to, $this->encodeSubject($subject), $body, implode("\r\n", $headers));
    }

    private function fromHeader(): string
    {
        $from = (string) ($this->config['from'] ?? 'agenda@localhost');

        return '"Clínica Vida Plena" <' . $from . '>';
    }

    private function encodeSubject(string $subject): string
    {
        return '=?UTF-8?B?' . base64_encode($subject) . '?=';
    }
}
