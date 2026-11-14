<?php

declare(strict_types=1);
?>
<table class="table table-hover align-middle">
    <thead class="table-light">
    <tr>
        <th>Horário</th>
        <th>Paciente</th>
        <th>Profissional</th>
        <th>Tipo</th>
        <th>Situação</th>
        <th>Observação</th>
        <th class="text-end">Ações</th>
    </tr>
    </thead>
    <tbody>
    <?php if ($agendamentos === []): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">Nenhum atendimento para os filtros escolhidos.</td></tr>
    <?php endif; ?>
    <?php foreach ($agendamentos as $agendamento): ?>
        <tr>
            <td class="text-nowrap"><?= e($agendamento->timeLabel()) ?></td>
            <td>
                <a href="<?= e(url('/pacientes/ver.php', ['id' => $agendamento->patientId])) ?>"><?= e($agendamento->patientName) ?></a>
            </td>
            <td><?= e($agendamento->doctorName) ?></td>
            <td><?= e(ucfirst($agendamento->type)) ?></td>
            <td><?= status_badge($agendamento->status) ?></td>
            <td class="small"><?= $agendamento->notes ?></td>
            <td class="text-end text-nowrap">
                <?php if ($agendamento->canBeCancelled()): ?>
                    <a class="btn btn-sm btn-outline-danger" href="<?= e(url('/agenda/cancelar.php', ['id' => $agendamento->id])) ?>">Cancelar</a>
                <?php endif; ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/prontuario/ver.php', ['paciente' => $agendamento->patientId])) ?>">Prontuário</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
