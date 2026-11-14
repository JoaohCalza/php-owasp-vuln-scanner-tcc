<?php

declare(strict_types=1);
?>
<div class="documento-impressao">
    <h2 class="text-center mb-4">ATESTADO MÉDICO</h2>
    <p>
        Atesto, para os devidos fins, que <strong><?= e($paciente['nome']) ?></strong>,
        portador(a) do CPF <?= e($paciente['cpf']) ?>, esteve sob meus cuidados profissionais nesta data,
        necessitando de <?= (int) $dias ?> dia(s) de afastamento de suas atividades.
    </p>
    <?php if (!empty($cid)): ?>
        <p>CID-10: <?= e($cid) ?> (informado com autorização do paciente).</p>
    <?php endif; ?>
    <p class="mt-5"><?= e($cidade) ?>, <?= e($dataExtenso) ?>.</p>
    <div class="assinatura mt-5 text-center">
        ______________________________________<br>
        <?= e($medico['nome']) ?><br>
        CRM <?= e($medico['crm']) ?>
    </div>
</div>
