<?php

declare(strict_types=1);
?>
<pre class="impressao-termica">
<?= e(str_pad(mb_strtoupper((string) config('name')), 32, ' ', STR_PAD_BOTH)) ?>

AGENDA <?= e(date_br($dia)) ?>

--------------------------------
<?php foreach ($agendamentos as $agendamento): ?>
<?= e($agendamento->start()->format('H:i')) ?> <?= e(mb_substr($agendamento->patientName, 0, 26)) ?>

      <?= e(mb_substr($agendamento->doctorName, 0, 26)) ?>

<?php endforeach; ?>
--------------------------------
</pre>
