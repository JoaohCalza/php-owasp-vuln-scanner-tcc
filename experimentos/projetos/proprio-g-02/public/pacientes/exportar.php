<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Response;
use Clinica\Service\PatientExporter;

require_role('admin', 'recepcao');

$formato = (string) ($_GET['formato'] ?? 'basico');
$pacientes = app_patient_service()->recent(500);

$csv = (new PatientExporter())->export($pacientes, $formato);

app_audit()->log((int) current_user()['id'], 'exportar', 'paciente', null, ['formato' => $formato, 'total' => count($pacientes)]);

(new Response())->attachment($csv, 'pacientes_' . date('Ymd') . '.csv', 'text/csv; charset=utf-8');
