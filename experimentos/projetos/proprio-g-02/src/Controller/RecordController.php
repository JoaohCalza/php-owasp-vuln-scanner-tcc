<?php

declare(strict_types=1);

namespace Clinica\Controller;

use Clinica\Infra\Http\Request;
use Clinica\Infra\View;
use Clinica\Service\PatientService;
use Clinica\Service\RecordService;
use DomainException;

final class RecordController
{
    private RecordService $records;

    private PatientService $patients;

    private View $view;

    public function __construct(RecordService $records, PatientService $patients, View $view)
    {
        $this->records = $records;
        $this->patients = $patients;
        $this->view = $view;
    }

    public function show(Request $request, array $viewer): void
    {
        $patientId = $request->int('paciente');

        try {
            $patient = $this->patients->get($patientId);
        } catch (DomainException $error) {
            echo '<div class="alert alert-warning">' . e($error->getMessage()) . '</div>';

            return;
        }

        $tab = $request->get('aba', 'resumo');

        $this->view->partial('prontuario/show', [
            'paciente' => $patient,
            'abas' => $this->records->tabs(),
            'abaAtiva' => $tab,
            'dados' => $this->records->overview($patientId, (int) $viewer['id']),
            'podeEditar' => user_can('prontuario.editar'),
        ]);
    }

    public function addEntry(Request $request, array $viewer): array
    {
        try {
            $id = $this->records->addEntry(
                $request->int('paciente'),
                (int) ($viewer['medico_id'] ?? $viewer['id']),
                $request->get('tipo'),
                $request->get('texto'),
                $request->get('cid10') ?: null
            );
        } catch (DomainException $error) {
            return ['ok' => false, 'erro' => $error->getMessage()];
        }

        return ['ok' => true, 'id' => $id];
    }

    public function addVitals(Request $request, array $viewer): array
    {
        try {
            $id = $this->records->addVitalSigns(
                $request->int('paciente'),
                $request->only('pressao', 'frequencia', 'temperatura', 'peso_kg', 'altura_cm'),
                (int) $viewer['id']
            );
        } catch (DomainException $error) {
            return ['ok' => false, 'erro' => $error->getMessage()];
        }

        return ['ok' => true, 'id' => $id];
    }
}
