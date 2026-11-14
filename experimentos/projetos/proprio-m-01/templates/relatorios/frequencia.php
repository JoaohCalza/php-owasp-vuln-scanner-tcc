<?php $minima = (int) ($config['frequencia_minima'] ?? 75); ?>
<p class="text-muted small">Alunos com frequência abaixo de <?= $minima ?>% no período.</p>
<table class="table table-sm">
    <thead>
    <tr>
        <th>Aluno</th>
        <th>Turma</th>
        <th class="text-end">Aulas</th>
        <th class="text-end">Faltas</th>
        <th class="text-end">Frequência</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($dados['frequencia'] ?? [] as $linha): ?>
        <tr class="<?= $linha['percentual'] < $minima ? 'table-danger' : '' ?>">
            <td><?= e($linha['aluno']) ?></td>
            <td><?= e($linha['turma']) ?></td>
            <td class="text-end"><?= (int) $linha['aulas'] ?></td>
            <td class="text-end"><?= (int) $linha['faltas'] ?></td>
            <td class="text-end"><?= e(format_percent((float) $linha['percentual'])) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (empty($dados['frequencia'])): ?>
        <tr><td colspan="5" class="text-center text-muted">Nenhum aluno abaixo do mínimo.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
