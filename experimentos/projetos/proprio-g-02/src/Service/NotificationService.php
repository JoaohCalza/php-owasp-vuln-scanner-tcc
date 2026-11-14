<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Entity\Appointment;
use Clinica\Infra\Logger;
use Clinica\Infra\Mail\Mailer;
use Clinica\Infra\View;

final class NotificationService
{
    private Mailer $mailer;

    private View $view;

    private Logger $logger;

    public function __construct(Mailer $mailer, View $view, Logger $logger)
    {
        $this->mailer = $mailer;
        $this->view = $view;
        $this->logger = $logger;
    }

    public function appointmentBooked(Appointment $appointment, ?string $email = null): void
    {
        if ($email === null) {
            return;
        }

        $body = $this->view->render('emails/confirmacao', [
            'paciente' => $appointment->patientName,
            'medico' => $appointment->doctorName,
            'quando' => $appointment->start()->format('d/m/Y \à\s H:i'),
            'tipo' => $appointment->type,
        ]);

        if (!$this->mailer->send($email, 'Confirmação de agendamento', $body)) {
            $this->logger->warning('Falha no envio de confirmação', ['agendamento' => $appointment->id]);
        }
    }

    public function appointmentCancelled(Appointment $appointment, ?string $email = null): void
    {
        if ($email === null) {
            return;
        }

        $body = '<p>Olá, ' . e($appointment->patientName) . '.</p>'
            . '<p>Sua consulta de ' . e($appointment->start()->format('d/m/Y H:i'))
            . ' com ' . e($appointment->doctorName) . ' foi cancelada.</p>'
            . '<p>Para remarcar, ligue para (54) 3333-0000.</p>';

        $this->mailer->send($email, 'Consulta cancelada', $body);
    }
}
