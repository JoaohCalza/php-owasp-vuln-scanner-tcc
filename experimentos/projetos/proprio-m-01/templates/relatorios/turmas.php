<table class="table table-striped table-sm">
    <thead>
    <tr>
        <th>Turma</th>
        <th>Série</th>
        <th>Turno</th>
        <th class="text-end">Vagas</th>
        <th class="text-end">Matriculados</th>
        <th class="text-end">Ocupação</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($dados['turmas'] ?? [] as $turma): ?>
        <?php $ocupacao = $turma['vagas'] > 0 ? 100 * $turma['matriculados'] / $turma['vagas'] : 0; ?>
        <tr>
            <td><?= e($turma['nome']) ?></td>
            <td><?= e($turma['serie']) ?></td>
            <td><?= e($config['turnos'][$turma['turno']] ?? $turma['turno']) ?></td>
            <td class="text-end"><?= (int) $turma['vagas'] ?></td>
            <td class="text-end"><?= (int) $turma['matriculados'] ?></td>
            <td class="text-end"><?= e(format_percent($ocupacao)) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
