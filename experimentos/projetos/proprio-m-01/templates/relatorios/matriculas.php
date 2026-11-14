<table class="table table-sm w-auto">
    <thead>
    <tr>
        <th>Situação</th>
        <th class="text-end">Quantidade</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($dados['matriculas']['por_status'] ?? [] as $status => $quantidade): ?>
        <tr>
            <td><?= status_badge((string) $status) ?></td>
            <td class="text-end"><?= (int) $quantidade ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
    <tr>
        <th>Total</th>
        <th class="text-end"><?= (int) ($dados['matriculas']['total'] ?? 0) ?></th>
    </tr>
    </tfoot>
</table>
<p class="small text-muted">Taxa de evasão no ano: <?= e(format_percent((float) ($dados['matriculas']['evasao'] ?? 0))) ?></p>
