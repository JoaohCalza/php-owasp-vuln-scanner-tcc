<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;

$usuario = require_role('admin', 'medico', 'recepcao');
$request = Request::fromArrays($_GET);

$paciente = app_patient_service()->get(max(1, $request->int('paciente', 1)));
$dadosPaciente = ['nome' => $paciente->name, 'cpf' => mask_cpf($paciente->cpf)];
$dadosMedico = ['nome' => $usuario['nome'], 'crm' => (string) ($usuario['crm'] ?? '-')];
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Documento</title>
    <link rel="stylesheet" href="/assets/impressao.css">
</head>
<body>
<?php app_report_controller()->document($request, $dadosPaciente, $dadosMedico); ?>
</body>
</html>
