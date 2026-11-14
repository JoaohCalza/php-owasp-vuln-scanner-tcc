<?php

declare(strict_types=1);

namespace Clinica\Controller;

use Clinica\Infra\Http\Request;
use Clinica\Infra\View;
use Clinica\Service\PatientService;
use Clinica\Service\ScheduleService;
use DomainException;

final class AppointmentController
{
    private ScheduleService $schedule;

    private PatientService $patients;

    private View $view;

    public function __construct(ScheduleService $schedule, PatientService $patients, View $view)
    {
        $this->schedule = $schedule;
        $this->patients = $patients;
        $this->view = $view;
    }

    public function day(Request $request): array
    {
        $day = $request->get('data', date('Y-m-d'));
        $doctorId = $request->int('medico');
        $room = $request->get('sala');

        return [
            'dia' => $day,
            'medico' => $doctorId,
            'sala' => $room,
            'agendamentos' => $this->schedule->dayAgenda($day, $doctorId, $room),
            'resumo' => $this->schedule->statusSummary(date('Y-m-d')),
            'medicos' => $this->schedule->doctorOptions(),
        ];
    }

    public function slots(Request $request): array
    {
        $doctorId = $request->int('medico');
        $day = $request->date('data');

        if ($doctorId <= 0 || $day === null) {
            return [];
        }

        return $this->schedule->freeSlots($doctorId, $day);
    }

    public function book(Request $request, int $userId): array
    {
        $data = $request->only('paciente_id', 'medico_id', 'data', 'hora', 'tipo', 'observacao');

        try {
            $id = $this->schedule->book($data, $userId);
        } catch (DomainException $error) {
            return ['ok' => false, 'erro' => $error->getMessage()];
        }

        return ['ok' => true, 'id' => $id];
    }

    public function cancel(Request $request, int $userId): array
    {
        try {
            $this->schedule->cancel($request->int('id'), $request->get('motivo'), $userId);
        } catch (DomainException $error) {
            return ['ok' => false, 'erro' => $error->getMessage()];
        }

        return ['ok' => true];
    }

    public function changeStatus(Request $request): bool
    {
        try {
            $this->schedule->markStatus($request->int('id'), $request->get('situacao'));
        } catch (DomainException $error) {
            return false;
        }

        return true;
    }

    public function patientLookup(Request $request): array
    {
        $patient = $request->int('paciente');
        if ($patient <= 0) {
            return [];
        }

        try {
            return $this->patients->get($patient)->toArray();
        } catch (DomainException $error) {
            return [];
        }
    }
}
