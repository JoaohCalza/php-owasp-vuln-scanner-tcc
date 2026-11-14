<?php

declare(strict_types=1);
?>
<p class="text-muted small">Resultados recebidos do laboratório e ainda não vinculados a um exame.</p>
<?php if ($filaPendente === []): ?>
    <div class="alert alert-success">Nenhum resultado aguardando conferência.</div>
<?php else: ?>
    <ul class="list-group">
        <?php foreach ($filaPendente as $item): ?>
            <li class="list-group-item d-flex justify-content-between">
                <span><?= e($item['arquivo']) ?></span>
                <span class="small text-muted"><?= e(date_br($item['recebido_em'], true)) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
