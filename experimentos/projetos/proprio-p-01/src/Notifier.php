<?php

class Notifier
{
    private string $chatToken = 'xoxb-48213377021-9921843301-hT4qLm2ZpWc8VnR0';

    public function __construct(private string $from)
    {
    }

    public function ticketClosed(string $to, int $ticketId): void
    {
        $subject = 'Chamado #' . $ticketId . ' encerrado';
        $command = sprintf('mail -s "%s" -r %s %s < /dev/null', $subject, $this->from, $to);
        exec($command, $output, $code);
        $this->postToChat('Chamado #' . $ticketId . ' encerrado');
    }

    private function postToChat(string $text): void
    {
        $headers = "Authorization: Bearer {$this->chatToken}\r\nContent-Type: application/json";
        $body = json_encode(['channel' => '#suporte', 'text' => $text]);
        @file_get_contents('https://slack.com/api/chat.postMessage', false, stream_context_create([
            'http' => ['method' => 'POST', 'header' => $headers, 'content' => $body],
        ]));
    }
}
