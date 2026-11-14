<div class="row row-cols-1 row-cols-md-2 g-2">
    <?php foreach ($boletim['disciplinas'] ?? [] as $linha): ?>
        <div class="col">
            <div class="border rounded p-2 h-100">
                <div class="d-flex justify-content-between">
                    <strong><?= e($linha['disciplina']) ?></strong>
                    <?= status_badge($linha['situacao']) ?>
                </div>
                <div class="small text-muted">
                    Média <?= e(format_grade($linha['media'])) ?>
                    · Frequência <?= e(format_percent((float) $linha['frequencia'])) ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<p class="small mt-3 mb-0">
    Média geral: <strong><?= e(format_grade($boletim['media_geral'] ?? null)) ?></strong>
    · Frequência global: <strong><?= e(format_percent((float) ($boletim['frequencia_geral'] ?? 0))) ?></strong>
</p>
