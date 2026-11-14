<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Entity\Appointment;
use Clinica\Repository\AppointmentRepository;
use Clinica\Repository\DoctorRepository;
use Clinica\Support\Collection;
use Clinica\Support\DateRange;
use Clinica\Support\Validator;
use DateTimeImmutable;
use DomainException;

final class ScheduleService
{
    private AppointmentRepository $appointments;

    private DoctorRepository $doctors;

    private NotificationService $notifications;

    private int $slotMinutes;

    public function __construct(
        AppointmentRepository $appointments,
        DoctorRepository $doctors,
        NotificationService $notifications,
        int $slotMinutes
    ) {
        $this->appointments = $appointments;
        $this->doctors = $doctors;
        $this->notifications = $notifications;
        $this->slotMinutes = $slotMinutes;
    }

    public function dayAgenda(string $day, int $doctorId, string $room): array
    {
        $conditions = ["DATE(a.inicio) = '" . $day . "'", "a.situacao <> 'cancelada'"];

        if ($doctorId > 0) {
            $conditions[] = 'a.medico_id = ' . $doctorId;
        }

        if ($room !== '') {
            $conditions[] = "a.sala = '" . $room . "'";
        }

        return $this->appointments->listByFilter(implode(' AND ', $conditions));
    }

    public function week(DateTimeImmutable $reference, $order): array
    {
        $range = DateRange::week($reference);
        $items = $this->appointments->between($range->startDateTime(), $range->endDateTime());

        $comparator = $order !== '' ? $order : [self::class, 'compareByTime'];

        $sorted = Collection::of($items)->sortWith($comparator)->all();

        $byDay = array_fill_keys($range->days(), []);
        foreach ($sorted as $appointment) {
            $byDay[$appointment->start()->format('Y-m-d')][] = $appointment;
        }

        return $byDay;
    }

    public static function compareByTime(Appointment $a, Appointment $b): int
    {
        return strcmp($a->startsAt, $b->startsAt);
    }

    public static function compareByDoctor(Appointment $a, Appointment $b): int
    {
        return [$a->doctorName, $a->startsAt] <=> [$b->doctorName, $b->startsAt];
    }

    public static function compareByPatient(Appointment $a, Appointment $b): int
    {
        return strcasecmp($a->patientName, $b->patientName);
    }

    public function freeSlots(int $doctorId, string $day): array
    {
        $doctor = $this->doctors->find($doctorId);
        if ($doctor === null) {
            return [];
        }

        $date = new DateTimeImmutable($day);
        if (!$doctor->attendsOn((int) $date->format('N'))) {
            return [];
        }

        $opening = new DateTimeImmutable($day . ' ' . config('schedule.opening', '07:00'));
        $closing = new DateTimeImmutable($day . ' ' . config('schedule.closing', '19:00'));
        $busy = $this->appointments->between($opening->format('Y-m-d H:i:s'), $closing->format('Y-m-d H:i:s'), $doctorId);

        $slots = [];
        for ($slot = $opening; $slot < $closing; $slot = $slot->modify('+' . $this->slotMinutes . ' minutes')) {
            $taken = false;
            foreach ($busy as $appointment) {
                if ($slot >= $appointment->start() && $slot < $appointment->end()) {
                    $taken = true;
                    break;
                }
            }
            if (!$taken) {
                $slots[] = $slot->format('H:i');
            }
        }

        return $slots;
    }

    public function book(array $data, int $userId): int
    {
        $validator = (new Validator($data))
            ->required('paciente_id', 'Paciente')
            ->required('medico_id', 'Profissional')
            ->required('data', 'Data')
            ->date('data', 'Data')
            ->required('hora', 'Horário')
            ->time('hora', 'Horário')
            ->oneOf('tipo', ['consulta', 'retorno', 'procedimento', 'teleconsulta'], 'Tipo')
            ->maxLength('observacao', 500, 'Observação');

        if (!$validator->passes()) {
            throw new DomainException((string) $validator->firstError());
        }

        $doctorId = (int) $data['medico_id'];
        if (!in_array($data['hora'], $this->freeSlots($doctorId, $data['data']), true)) {
            throw new DomainException('O horário escolhido não está disponível.');
        }

        $id = $this->appointments->create([
            'paciente_id' => (int) $data['paciente_id'],
            'medico_id' => $doctorId,
            'inicio' => $data['data'] . ' ' . $data['hora'] . ':00',
            'duracao_min' => $this->slotMinutes,
            'tipo' => $data['tipo'] ?: 'consulta',
            'observacao' => $data['observacao'] ?? '',
            'criado_por' => $userId,
        ]);

        $appointment = $this->appointments->find($id);
        if ($appointment !== null) {
            $this->notifications->appointmentBooked($appointment);
        }

        return $id;
    }

    public function cancel(int $appointmentId, string $reason, int $userId): void
    {
        $appointment = $this->appointments->find($appointmentId);
        if ($appointment === null || !$appointment->canBeCancelled()) {
            throw new DomainException('Este agendamento não pode mais ser cancelado.');
        }

        $this->appointments->cancel($appointmentId, mb_substr($reason, 0, 200), $userId);
        $this->notifications->appointmentCancelled($appointment);
    }

    public function markStatus(int $appointmentId, string $status): void
    {
        if (!in_array($status, Appointment::STATUSES, true)) {
            throw new DomainException('Situação inválida.');
        }

        $this->appointments->updateStatus($appointmentId, $status);
    }

    public function statusSummary(string $day): array
    {
        return $this->appointments->countByStatus($day . ' 00:00:00', $day . ' 23:59:59');
    }

    public function doctorOptions(): array
    {
        return $this->doctors->options();
    }
}
