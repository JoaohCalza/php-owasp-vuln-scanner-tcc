<header class="boletim-cabecalho border-bottom pb-2 mb-3">
    <?php include __DIR__ . '/../partials/escola.php'; ?>
    <div class="row small">
        <div class="col-md-6">
            <span class="text-muted">Aluno(a):</span>
            <strong><?= e($boletim['aluno']['nome'] ?? '') ?></strong>
        </div>
        <div class="col-md-3">
            <span class="text-muted">Matrícula:</span>
            <?= e($boletim['aluno']['matricula'] ?? '') ?>
        </div>
        <div class="col-md-3">
            <span class="text-muted">Turma:</span>
            <?= e($boletim['turma']['nome'] ?? '') ?>
        </div>
    </div>
    <p class="small mb-0">
        <span class="text-muted">Período de referência:</span>
        <?= $periodo ?>
    </p>
</header>
