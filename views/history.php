<?php
/*
 * Histórico: todas as análises feitas pela interface, da mais recente para a mais antiga.
 * Cada linha abre o relatório correspondente.
 */

use App\View;

/** @var list<array> $analyses */
?>
<header class="d-flex flex-column flex-md-row align-items-md-end gap-3 mb-4">
    <div class="me-auto">
        <p class="eyebrow mb-1"><span class="pulse-dot"></span>análises anteriores</p>
        <h1 class="page-title">Histórico</h1>
    </div>
    <a class="btn btn-accent" href="/"><i class="bi bi-plus-lg"></i> Nova análise</a>
</header>

<?php if ($analyses === []): ?>
    <div class="panel empty-state">
        <i class="bi bi-inbox"></i>
        <h3>Nenhuma análise ainda</h3>
        <p>Envie um projeto PHP em .zip para gerar o primeiro relatório.</p>
        <a class="btn btn-accent mt-2" href="/"><i class="bi bi-cloud-arrow-up"></i> Enviar projeto</a>
    </div>
<?php else: ?>
    <div class="panel p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-app align-middle mb-0">
                <thead>
                    <tr>
                        <th>Projeto</th>
                        <th>Data</th>
                        <th class="text-center">Score</th>
                        <th>Achados por severidade</th>
                        <th class="text-end">Arquivos</th>
                        <th class="text-end">Duração</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($analyses as $a): ?>
                        <tr class="row-link" data-href="/analises/<?= (int) $a['id'] ?>">
                            <td>
                                <a class="project-link" href="/analises/<?= (int) $a['id'] ?>">
                                    <i class="bi bi-folder2-open"></i> <?= View::e($a['nome_projeto']) ?>
                                </a>
                                <span class="row-id">#<?= (int) $a['id'] ?></span>
                            </td>
                            <td class="text-nowrap text-body-secondary"><?= View::date($a['criado_em']) ?></td>
                            <td class="text-center mono-text"><?= $a['score'] === null ? '—' : View::e(round((float) $a['score'])) ?></td>
                            <td>
                                <?php if ($a['status'] === 'ERRO'): ?>
                                    <span class="text-body-secondary">—</span>
                                <?php elseif ((int) $a['total'] === 0): ?>
                                    <span class="text-ok"><i class="bi bi-shield-check"></i> nenhum</span>
                                <?php else: ?>
                                    <span class="sev-counts">
                                        <?php foreach (View::SEVERITY_LABELS as $code => $label):
                                            $n = (int) $a[strtolower($code)];
                                        ?>
                                            <span class="sev-count sev-bg-<?= strtolower($code) ?> <?= $n === 0 ? 'is-zero' : '' ?>"
                                                  title="<?= $label ?>"><?= $n ?></span>
                                        <?php endforeach ?>
                                    </span>
                                <?php endif ?>
                            </td>
                            <td class="text-end mono-text"><?= View::number($a['total_arquivos']) ?></td>
                            <td class="text-end mono-text text-nowrap"><?= View::duration($a['duracao_ms']) ?></td>
                            <td>
                                <?php if ($a['status'] === 'ERRO'): ?>
                                    <span class="status-pill status-error"><i class="bi bi-x-circle"></i> Erro</span>
                                <?php else: ?>
                                    <span class="status-pill status-ok"><i class="bi bi-check-circle"></i> Concluída</span>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif ?>
