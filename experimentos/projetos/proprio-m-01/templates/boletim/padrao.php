<table class="table table-bordered table-sm align-middle">
    <thead class="table-light">
    <tr>
        <th>Componente curricular</th>
        <?php for ($b = 1; $b <= 4; $b++): ?>
            <th class="text-center"><?= $b ?>º bim.</th>
        <?php endfor; ?>
        <th class="text-center">Média</th>
        <th class="text-center">Faltas</th>
        <th class="text-center">Frequência</th>
        <th class="text-center">Situação</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($boletim['disciplinas'] ?? [] as $linha): ?>
        <tr>
            <td><?= e($linha['disciplina']) ?></td>
            <?php for ($b = 1; $b <= 4; $b++): ?>
                <td class="text-center"><?= e(format_grade($linha['notas'][$b] ?? null)) ?></td>
            <?php endfor; ?>
            <td class="text-center fw-bold"><?= e(format_grade($linha['media'])) ?></td>
            <td class="text-center"><?= (int) $linha['faltas'] ?></td>
            <td class="text-center"><?= e(format_percent((float) $linha['frequencia'])) ?></td>
            <td class="text-center"><?= status_badge($linha['situacao']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php if (!empty($boletim['observacoes'])): ?>
    <div class="border rounded p-2 small">
        <strong>Observações do conselho de classe</strong>
        <ul class="mb-0">
            <?php foreach ($boletim['observacoes'] as $obs): ?>
                <li><?= e($obs) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
