<?php

declare(strict_types=1);
?>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card text-center h-100">
            <div class="card-body">
                <div class="display-6"><?= (int) $total ?></div>
                <div class="text-muted">pacientes ativos</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header">Cadastros recentes</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($recentes as $paciente): ?>
                    <li class="list-group-item">
                        <a href="<?= e(url('/pacientes/ver.php', ['id' => $paciente->id])) ?>"><?= e($paciente->name) ?></a>
                        <span class="small text-muted float-end"><?= e(date_br($paciente->createdAt)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header">Aniversariantes do dia</div>
            <ul class="list-group list-group-flush">
                <?php if ($aniversariantes === []): ?>
                    <li class="list-group-item text-muted">Nenhum aniversariante hoje.</li>
                <?php endif; ?>
                <?php foreach ($aniversariantes as $aniversariante): ?>
                    <li class="list-group-item">
                        <?= e($aniversariante['nome']) ?>
                        <span class="small text-muted d-block"><?= e($aniversariante['telefone'] ?? 'sem telefone') ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
