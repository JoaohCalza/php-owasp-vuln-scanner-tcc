<?php

declare(strict_types=1);
?>
<div style="font-family: Arial, sans-serif; font-size: 14px; color: #222">
    <p>Olá, <?= e($paciente) ?>.</p>
    <p>Sua <?= e($tipo) ?> com <strong><?= e($medico) ?></strong> está agendada para <strong><?= e($quando) ?></strong>.</p>
    <p>Chegue com 15 minutos de antecedência e traga documento com foto e a carteirinha do convênio.</p>
    <p>Se não puder comparecer, avise com pelo menos duas horas de antecedência pelo telefone (54) 3333-0000.</p>
    <p style="color: #777; font-size: 12px">Esta é uma mensagem automática. Não responda a este e-mail.</p>
</div>
