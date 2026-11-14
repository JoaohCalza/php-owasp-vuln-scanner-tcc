<?php

declare(strict_types=1);

$entradas = $dados['entradas'];
$alergias = $dados['alergias'];
$receitas = $dados['receitas'];
$sinais = $dados['sinais'];
?>
<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <h1 class="h3 mb-1"><?= e($paciente->name) ?></h1>
        <div class="text-muted small">
            <?= e($paciente->age()) ?> anos · CPF <?= e(mask_cpf($paciente->cpf)) ?>
            <?php if ($dados['imc'] !== null): ?> · IMC <?= e(number_format($dados['imc'], 1, ',', '')) ?><?php endif; ?>
        </div>
    </div>
    <?php if ($podeEditar): ?>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/prontuario/evolucao.php', ['paciente' => $paciente->id])) ?>">Nova evolução</a>
    <?php endif; ?>
</div>

<?php if ($alergias !== []): ?>
    <div class="alert alert-danger py-2">
        <strong>Alergias:</strong>
        <?= e(implode(', ', array_column($alergias, 'substancia'))) ?>
    </div>
<?php endif; ?>

<ul class="nav nav-pills mb-3" data-active-tab="<?= $abaAtiva ?>">
    <?php foreach ($abas as $chave => $rotulo): ?>
        <li class="nav-item">
            <a class="nav-link" data-tab="<?= e($chave) ?>" href="<?= e(url('/prontuario/ver.php', ['paciente' => $paciente->id, 'aba' => $chave])) ?>"><?= e($rotulo) ?></a>
        </li>
    <?php endforeach; ?>
</ul>

<section data-tab-panel="evolucao">
    <?php foreach ($entradas as $entrada): ?>
        <article class="border-start border-3 ps-3 mb-3">
            <div class="small text-muted">
                <?= e(date_br($entrada['registrado_em'], true)) ?> · <?= e($entrada['medico']) ?> · <?= e(ucfirst(str_replace('_', ' ', $entrada['tipo']))) ?>
                <?php if ($entrada['cid10']): ?> · CID <?= e($entrada['cid10']) ?><?php endif; ?>
            </div>
            <p class="mb-0"><?= nl2br(e($entrada['texto'])) ?></p>
        </article>
    <?php endforeach; ?>
</section>

<section data-tab-panel="receitas">
    <table class="table table-sm">
        <thead><tr><th>Medicamento</th><th>Posologia</th><th>Início</th><th>Profissional</th></tr></thead>
        <tbody>
        <?php foreach ($receitas as $receita): ?>
            <tr>
                <td><?= e($receita['medicamento']) ?></td>
                <td><?= e($receita['posologia']) ?></td>
                <td><?= e(date_br($receita['inicio'])) ?></td>
                <td><?= e($receita['medico']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section data-tab-panel="sinais">
    <table class="table table-sm">
        <thead><tr><th>Data</th><th>PA</th><th>FC</th><th>Temp.</th><th>Peso</th></tr></thead>
        <tbody>
        <?php foreach ($sinais as $sinal): ?>
            <tr>
                <td><?= e(date_br($sinal['medido_em'], true)) ?></td>
                <td><?= e($sinal['pressao']) ?></td>
                <td><?= (int) $sinal['frequencia'] ?> bpm</td>
                <td><?= e(number_format((float) $sinal['temperatura'], 1, ',', '')) ?> °C</td>
                <td><?= e(number_format((float) $sinal['peso_kg'], 1, ',', '')) ?> kg</td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
