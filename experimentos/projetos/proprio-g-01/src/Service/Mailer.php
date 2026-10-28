<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Model\Order;

/**
 * Composição e envio de e-mails transacionais da loja (confirmação de pedido, redefinição
 * de senha). O transporte real é injetado; por padrão as mensagens são apenas enfileiradas.
 */
final class Mailer
{
    private string $fromName;
    private string $fromAddress;

    /** @var array<int, array{to:string, subject:string, body:string}> */
    private array $queue = [];

    public function __construct(string $fromName, string $fromAddress)
    {
        $this->fromName = $fromName;
        $this->fromAddress = $fromAddress;
    }

    public function orderConfirmation(string $to, Order $order): void
    {
        $subject = 'Pedido ' . $order->reference . ' confirmado';
        $body = $this->render('order', [
            'reference' => $order->reference,
            'total' => $order->total()->format(),
            'status' => $order->statusLabel(),
        ]);

        $this->queue($to, $subject, $body);
    }

    public function passwordReset(string $to, string $link): void
    {
        $subject = 'Redefinição de senha';
        $body = $this->render('reset', ['link' => $link]);

        $this->queue($to, $subject, $body);
    }

    public function contactMessage(string $to, string $subject, string $senderName, string $senderEmail, string $message): void
    {
        $body = $this->render('contact', [
            'name' => $senderName,
            'email' => $senderEmail,
            'message' => $message,
        ]);

        $this->queue($to, '[Contato] ' . $subject, $body);
    }

    /** @param array<string, string> $vars */
    private function render(string $template, array $vars): string
    {
        $templates = [
            'order' => "Olá!\n\nSeu pedido {reference} foi confirmado.\nTotal: {total}\nStatus: {status}\n\nObrigado por comprar conosco.",
            'reset' => "Recebemos um pedido de redefinição de senha.\nAcesse o link para continuar:\n{link}\n\nSe não foi você, ignore este e-mail.",
            'contact' => "Nova mensagem pelo formulário de contato.\n\nNome: {name}\nE-mail: {email}\n\n{message}",
        ];

        $body = $templates[$template] ?? '';

        foreach ($vars as $key => $value) {
            $body = str_replace('{' . $key . '}', $value, $body);
        }

        return $body;
    }

    private function queue(string $to, string $subject, string $body): void
    {
        $this->queue[] = ['to' => $to, 'subject' => $subject, 'body' => $body];
    }

    /** @return array<int, array{to:string, subject:string, body:string}> */
    public function pending(): array
    {
        return $this->queue;
    }

    public function fromLine(): string
    {
        return sprintf('%s <%s>', $this->fromName, $this->fromAddress);
    }
}
