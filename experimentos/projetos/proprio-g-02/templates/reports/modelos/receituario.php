<?php

declare(strict_types=1);

$itensReceita = $paciente['receitas'] ?? [];
?>
<div class="documento-impressao">
    <h2 class="text-center mb-4">RECEITUÁRIO</h2>
    <p><strong>Paciente:</strong> <?= e($paciente['nome']) ?></p>
    <ol class="mt-4">
        <?php foreach ($itensReceita as $item): ?>
            <li class="mb-3">
                <strong><?= e($item['medicamento']) ?></strong><br>
                <span><?= e($item['posologia']) ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
    <?php if ($itensReceita === []): ?>
        <p class="text-muted">Nenhuma prescrição ativa.</p>
    <?php endif; ?>
    <p class="mt-5"><?= e($cidade) ?>, <?= e($dataExtenso) ?>.</p>
    <div class="assinatura mt-5 text-center">
        ______________________________________<br>
        <?= e($medico['nome']) ?> · CRM <?= e($medico['crm']) ?>
    </div>
</div>
