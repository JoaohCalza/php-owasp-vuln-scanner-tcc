<?php

declare(strict_types=1);

namespace Clinica\Controller;

use Clinica\Infra\Http\Request;
use Clinica\Infra\View;
use Clinica\Service\PatientService;
use DomainException;

final class PatientController
{
    private PatientService $patients;

    private View $view;

    public function __construct(PatientService $patients, View $view)
    {
        $this->patients = $patients;
        $this->view = $view;
    }

    public function search(Request $request): array
    {
        $term = $request->get('q');

        return [
            'termo' => $term,
            'resultados' => $term === '' ? [] : $this->patients->search($term),
        ];
    }

    public function show(Request $request): ?array
    {
        try {
            $patient = $this->patients->get($request->int('id'));
        } catch (DomainException $error) {
            return null;
        }

        return [
            'paciente' => $patient,
            'idade' => $patient->age(),
            'menor' => $patient->isMinor(),
        ];
    }

    public function form(Request $request): array
    {
        $id = $request->int('id');
        $data = [
            'id' => 0,
            'nome' => '',
            'cpf' => '',
            'data_nascimento' => '',
            'sexo' => 'N',
            'email' => '',
            'telefone' => '',
            'convenio_id' => '',
            'carteirinha' => '',
        ];

        if ($id > 0) {
            $patient = $this->patients->get($id);
            $data = [
                'id' => $patient->id,
                'nome' => $patient->name,
                'cpf' => $patient->cpf,
                'data_nascimento' => $patient->birthDate,
                'sexo' => $patient->sex,
                'email' => (string) $patient->email,
                'telefone' => (string) $patient->phone,
                'convenio_id' => (string) $patient->insuranceId,
                'carteirinha' => (string) $patient->insuranceCard,
            ];
        }

        return $data;
    }

    public function save(Request $request, int $userId): array
    {
        $data = $request->only('nome', 'cpf', 'data_nascimento', 'sexo', 'email', 'telefone', 'convenio_id', 'carteirinha');
        $id = $request->int('id');

        try {
            if ($id > 0) {
                $this->patients->update($id, $data, $userId);
            } else {
                $id = $this->patients->register($data, $userId);
            }
        } catch (DomainException $error) {
            return ['ok' => false, 'erro' => $error->getMessage(), 'dados' => $data + ['id' => $id]];
        }

        return ['ok' => true, 'id' => $id];
    }

    public function dashboardWidgets(): string
    {
        return $this->view->render('partials/patient_widgets', [
            'total' => $this->patients->totalActive(),
            'recentes' => $this->patients->recent(5),
            'aniversariantes' => $this->patients->birthdaysToday(),
        ]);
    }
}
