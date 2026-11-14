<?php

declare(strict_types=1);
?>
<div class="documento-impressao">
    <h2 class="text-center mb-4">DECLARAÇÃO DE COMPARECIMENTO</h2>
    <p>
        Declaro que <strong><?= e($paciente['nome']) ?></strong> compareceu a esta clínica na data de hoje
        para atendimento com <?= e($medico['nome']) ?>, permanecendo no local pelo período necessário
        à realização da consulta.
    </p>
    <p>Esta declaração não substitui atestado médico para fins de abono.</p>
    <p class="mt-5"><?= e($cidade) ?>, <?= e($dataExtenso) ?>.</p>
    <div class="assinatura mt-5 text-center">
        ______________________________________<br>
        Recepção · <?= e(config('name')) ?>
    </div>
</div>
