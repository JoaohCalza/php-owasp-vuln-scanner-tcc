<?php

declare(strict_types=1);

$saude = $indicadores['php'] ?? [];
$disco = $indicadores['disco'] ?? [];
?>
<div class="row g-3">
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header">Servidor</div>
            <div class="card-body small">
                PHP <?= e($saude['versao'] ?? '-') ?><br>
                Memória: <?= e($saude['memoria'] ?? '-') ?><br>
                Upload máximo: <?= e($saude['upload'] ?? '-') ?><br>
                Extensões: <?= e(implode(', ', $saude['extensoes'] ?? [])) ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header">Armazenamento</div>
            <div class="card-body">
                <div class="progress mb-2">
                    <div class="progress-bar" style="width: <?= (float) ($disco['uso'] ?? 0) ?>%"></div>
                </div>
                <span class="small"><?= e(number_format((float) ($disco['uso'] ?? 0), 1, ',', '')) ?>% utilizado</span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header">Cópias do banco</div>
            <div class="card-body small">
                <?= (int) ($indicadores['backups'] ?? 0) ?> cópia(s) disponíveis.
                <a href="/admin/manutencao.php">Gerenciar</a>
            </div>
        </div>
    </div>
</div>
