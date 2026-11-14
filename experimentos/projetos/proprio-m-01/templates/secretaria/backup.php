<?php
$lista = $backups->list();
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h2 class="h6">Gerar nova cópia</h2>
                <p class="small text-muted">
                    A cópia inclui os documentos digitalizados, os boletins emitidos e os anexos das matrículas.
                </p>
                <form method="post">
                    <input type="hidden" name="acao" value="backup">
                    <input class="form-control mb-2" name="rotulo" placeholder="Rótulo opcional (ex.: fechamento-1bim)">
                    <button class="btn btn-primary w-100">Gerar cópia agora</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <table class="table table-sm">
            <thead><tr><th>Arquivo</th><th>Tamanho</th><th>Criado em</th></tr></thead>
            <tbody>
            <?php foreach ($lista as $item): ?>
                <tr>
                    <td><code><?= e($item['arquivo']) ?></code></td>
                    <td><?= e($files->humanSize((int) $item['tamanho'])) ?></td>
                    <td><?= e($item['criado_em']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($lista === []): ?>
                <tr><td colspan="3" class="text-muted text-center">Nenhuma cópia encontrada.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
