<?php

declare(strict_types=1);
?>
<div class="impressao-a4">
    <h1 class="h4">Agenda de <?= e(date_br($dia)) ?></h1>
    <table class="table table-bordered table-sm">
        <thead><tr><th style="width: 15%">Horário</th><th>Paciente</th><th>Profissional</th><th style="width: 20%">Assinatura</th></tr></thead>
        <tbody>
        <?php foreach ($agendamentos as $agendamento): ?>
            <tr>
                <td><?= e($agendamento->timeLabel()) ?></td>
                <td><?= e($agendamento->patientName) ?></td>
                <td><?= e($agendamento->doctorName) ?></td>
                <td></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="small text-muted">Total de atendimentos: <?= count($agendamentos) ?></p>
</div>
