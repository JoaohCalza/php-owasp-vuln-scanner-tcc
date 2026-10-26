<?php
/*
 * Relatório de uma análise: score, resumo por severidade, categoria e detector, e a lista de achados
 * (arquivo:linha, origem → sink, descrição e recomendação), com filtros no navegador.
 */

use App\View;
use Tcc\Enum\Confidence;
use Tcc\Enum\Severity;
use Tcc\SecurityScore;

/** @var array $analysis */

$findings = $analysis['achados'];
$failed = $analysis['status'] === 'ERRO';
$versions = json_decode($analysis['versoes_ferramentas'] ?? 'null', true) ?? [];
$score = $analysis['score'] === null ? null : (int) round((float) $analysis['score']);

$bySeverity = array_fill_keys(array_keys(View::SEVERITY_LABELS), 0);
$byCategory = array_fill_keys(array_keys(View::CATEGORY_LABELS), 0);
$byDetector = array_fill_keys(array_keys(View::DETECTOR_LABELS), 0);
$byConfidence = array_fill_keys(array_keys(View::CONFIDENCE_LABELS), 0);
$penalty = 0.0;

foreach ($findings as $f) {
    $bySeverity[$f['severidade']]++;
    $byCategory[$f['categoria']]++;
    $byDetector[$f['detector']]++;
    $byConfidence[$f['confianca']]++;
    $penalty += SecurityScore::severityWeight(Severity::from($f['severidade']))
        * SecurityScore::confidenceWeight(Confidence::from($f['confianca']));
}

$maxCategory = max(1, ...array_values($byCategory));
$circumference = 2 * M_PI * 52;

// Cor do anel por faixa de score
$scoreLevel = match (true) {
    $score === null => '',
    $score >= 80 => 'score-ok',
    $score >= 50 => 'score-media',
    $score >= 25 => 'score-alta',
    default => 'score-critica',
};
?>
<nav class="crumbs">
    <a href="/analises"><i class="bi bi-clock-history"></i> Histórico</a>
    <i class="bi bi-chevron-right"></i>
    <span>Análise #<?= (int) $analysis['id'] ?></span>
</nav>

<header class="d-flex flex-column flex-md-row align-items-md-end gap-3 mb-4">
    <div class="me-auto">
        <p class="eyebrow mb-1"><span class="pulse-dot <?= $failed ? 'pulse-danger' : '' ?>"></span>relatório de análise</p>
        <h1 class="page-title"><?= View::e($analysis['nome_projeto']) ?></h1>
        <div class="meta-row">
            <span><i class="bi bi-calendar3"></i> <?= View::date($analysis['criado_em']) ?></span>
            <span><i class="bi bi-stopwatch"></i> <?= View::duration($analysis['duracao_ms']) ?></span>
            <?php if (!$failed): ?>
                <span><i class="bi bi-files"></i> <?= View::number($analysis['total_arquivos']) ?> arquivos PHP</span>
                <span><i class="bi bi-text-left"></i> <?= View::number($analysis['total_linhas']) ?> linhas</span>
                <span><i class="bi bi-diagram-3"></i> <?= View::number($analysis['fluxos_entre_arquivos']) ?> fluxos entre arquivos</span>
            <?php endif ?>
        </div>
    </div>
    <div class="d-flex gap-2">
        <?php if (!$failed): ?>
            <a class="btn btn-ghost" href="/analises/<?= (int) $analysis['id'] ?>/json">
                <i class="bi bi-filetype-json"></i> Baixar JSON
            </a>
        <?php endif ?>
        <a class="btn btn-accent" href="/"><i class="bi bi-plus-lg"></i> Nova análise</a>
    </div>
</header>

<?php if ($failed): ?>
    <div class="panel panel-danger">
        <div class="d-flex gap-3">
            <i class="bi bi-x-octagon fs-3 text-sev-critica"></i>
            <div>
                <h2 class="panel-title mb-1">A análise falhou</h2>
                <p class="mb-0 mono-text"><?= View::e($analysis['mensagem_erro']) ?></p>
            </div>
        </div>
    </div>
<?php else: ?>

<section class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="panel score-panel h-100 <?= $scoreLevel ?>">
            <div class="score-wrap">
                <svg class="score-ring" viewBox="0 0 120 120" aria-hidden="true">
                    <circle class="score-track" cx="60" cy="60" r="52"></circle>
                    <circle class="score-value" cx="60" cy="60" r="52"
                            stroke-dasharray="<?= $circumference ?>"
                            stroke-dashoffset="<?= $circumference * (1 - ($score ?? 0) / 100) ?>"></circle>
                </svg>
                <div class="score-center">
                    <span class="score-number"><?= $score ?? '—' ?></span>
                    <span class="score-label">score de segurança</span>
                </div>
            </div>
            <?php if ($score !== null): ?>
                <p class="score-caption mono-text"
                   title="P = soma de (peso da severidade × peso da confiança). Severidade: Crítica 10, Alta 5, Média 2, Baixa 1. Confiança: Alta ×1, Média ×0,5.">
                    P = <?= View::e(rtrim(rtrim(number_format($penalty, 1, ',', ''), '0'), ',')) ?>
                    · 100·e<sup>−P/<?= SecurityScore::SCALE ?></sup>
                </p>
            <?php endif ?>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="row g-3 h-100">
            <?php foreach (View::SEVERITY_LABELS as $code => $label): ?>
                <div class="col-6 col-md-3">
                    <div class="stat-card sev-border-<?= strtolower($code) ?> <?= $bySeverity[$code] === 0 ? 'is-zero' : '' ?>">
                        <span class="stat-label"><span class="sev-dot sev-<?= strtolower($code) ?>"></span><?= $label ?></span>
                        <span class="stat-value"><?= $bySeverity[$code] ?></span>
                    </div>
                </div>
            <?php endforeach ?>
            <div class="col-12">
                <div class="panel h-100 d-flex flex-wrap gap-4 align-items-center">
                    <div class="mini-stat">
                        <span class="mini-label">Total de achados</span>
                        <span class="mini-value"><?= count($findings) ?></span>
                    </div>
                    <?php foreach (View::DETECTOR_LABELS as $code => $label): ?>
                        <div class="mini-stat">
                            <span class="mini-label"><?= $label ?></span>
                            <span class="mini-value"><?= $byDetector[$code] ?></span>
                        </div>
                    <?php endforeach ?>
                    <?php foreach (View::CONFIDENCE_LABELS as $code => $label): ?>
                        <div class="mini-stat">
                            <span class="mini-label">Confiança <?= mb_strtolower($label) ?></span>
                            <span class="mini-value"><?= $byConfidence[$code] ?></span>
                        </div>
                    <?php endforeach ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="panel mb-4">
    <div class="panel-header">
        <h2 class="panel-title"><i class="bi bi-bar-chart"></i> Achados por categoria</h2>
        <?php if ($versions !== []): ?>
            <span class="d-none d-md-flex gap-2">
                <?php foreach ($versions as $tool => $version): ?>
                    <span class="mono-tag" title="<?= View::e($version) ?>">
                        <?= View::e(View::DETECTOR_LABELS[strtoupper($tool)] ?? $tool) ?>
                        <?= View::e(preg_match('/\d+\.\d+\.\d+/', $version, $v) ? $v[0] : '') ?>
                    </span>
                <?php endforeach ?>
            </span>
        <?php endif ?>
    </div>
    <div class="category-bars">
        <?php foreach (View::categories() as $c): ?>
            <div class="bar-row <?= $byCategory[$c['code']] === 0 ? 'is-zero' : '' ?>">
                <span class="bar-label"><i class="bi <?= $c['icon'] ?>"></i> <?= View::e($c['label']) ?></span>
                <span class="mono-tag mono-tag-accent"><?= $c['owasp'] ?></span>
                <span class="bar-track"><span class="bar-fill" style="width: <?= 100 * $byCategory[$c['code']] / $maxCategory ?>%"></span></span>
                <span class="bar-count"><?= $byCategory[$c['code']] ?></span>
            </div>
        <?php endforeach ?>
    </div>
</section>

<section>
    <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-3 mb-3">
        <h2 class="section-title me-auto">Achados <span class="count-badge" data-visible-count><?= count($findings) ?></span></h2>
        <?php if ($findings !== []): ?>
            <div class="filters">
                <div class="btn-group severity-filter" role="group" aria-label="Filtrar por severidade">
                    <?php foreach (View::SEVERITY_LABELS as $code => $label): ?>
                        <button type="button" class="btn btn-filter active" data-filter-severity="<?= $code ?>">
                            <span class="sev-dot sev-<?= strtolower($code) ?>"></span><?= $label ?>
                        </button>
                    <?php endforeach ?>
                </div>
                <select class="form-select form-select-sm" data-filter-category aria-label="Filtrar por categoria">
                    <option value="">Todas as categorias</option>
                    <?php foreach (View::CATEGORY_LABELS as $code => $label): ?>
                        <?php if ($byCategory[$code] > 0): ?>
                            <option value="<?= $code ?>"><?= View::e($label) ?></option>
                        <?php endif ?>
                    <?php endforeach ?>
                </select>
                <input type="search" class="form-control form-control-sm" placeholder="Filtrar por arquivo…"
                       data-filter-file aria-label="Filtrar por arquivo">
            </div>
        <?php endif ?>
    </div>

    <?php if ($findings === []): ?>
        <div class="panel empty-state">
            <i class="bi bi-shield-check"></i>
            <h3>Nenhuma vulnerabilidade encontrada</h3>
            <p>Nenhum achado das 8 categorias do escopo foi detectado neste projeto.</p>
        </div>
    <?php else: ?>
        <div class="finding-list">
            <?php foreach ($findings as $i => $f):
                $sev = strtolower($f['severidade']);
                $crossFile = $f['origem_arquivo'] !== null && $f['origem_arquivo'] !== $f['arquivo'];
            ?>
                <article class="finding sev-border-<?= $sev ?>"
                         data-severity="<?= $f['severidade'] ?>" data-category="<?= $f['categoria'] ?>"
                         data-file="<?= View::e(mb_strtolower($f['arquivo'])) ?>">
                    <button class="finding-head" type="button" data-bs-toggle="collapse"
                            data-bs-target="#finding-<?= $i ?>" aria-expanded="false" aria-controls="finding-<?= $i ?>">
                        <span class="sev-badge sev-bg-<?= $sev ?>"><?= View::SEVERITY_LABELS[$f['severidade']] ?></span>
                        <span class="finding-title">
                            <i class="bi <?= View::CATEGORY_ICONS[$f['categoria']] ?>"></i>
                            <?= View::e(View::CATEGORY_LABELS[$f['categoria']]) ?>
                        </span>
                        <span class="finding-location mono-text"><?= View::e($f['arquivo']) ?>:<?= (int) $f['linha'] ?></span>
                        <span class="finding-tags">
                            <span class="mono-tag">CWE-<?= (int) $f['cwe'] ?></span>
                            <span class="mono-tag mono-tag-accent"><?= View::e($f['owasp']) ?></span>
                            <span class="mono-tag <?= $f['detector'] === 'REGRA_PROPRIA' ? 'mono-tag-own' : '' ?>">
                                <?= View::DETECTOR_LABELS[$f['detector']] ?>
                            </span>
                        </span>
                        <i class="bi bi-chevron-down finding-chevron"></i>
                    </button>
                    <div class="collapse" id="finding-<?= $i ?>">
                        <div class="finding-body">
                            <?php if ($f['origem_arquivo'] !== null): ?>
                                <div class="flow">
                                    <span class="flow-node">
                                        <small>origem</small>
                                        <code><?= View::e($f['origem_arquivo']) ?>:<?= (int) $f['origem_linha'] ?></code>
                                    </span>
                                    <span class="flow-arrow"><i class="bi bi-arrow-right"></i></span>
                                    <span class="flow-node flow-sink">
                                        <small>sink</small>
                                        <code><?= View::e($f['arquivo']) ?>:<?= (int) $f['linha'] ?></code>
                                    </span>
                                    <?php if ($crossFile): ?>
                                        <span class="mono-tag mono-tag-accent"><i class="bi bi-diagram-3"></i> entre arquivos</span>
                                    <?php endif ?>
                                </div>
                            <?php endif ?>
                            <dl class="finding-details">
                                <dt>Descrição</dt>
                                <dd><?= View::e($f['descricao']) ?></dd>
                                <dt><i class="bi bi-lightbulb"></i> Recomendação</dt>
                                <dd><?= View::e($f['recomendacao']) ?></dd>
                                <dt>Confiança</dt>
                                <dd><?= View::CONFIDENCE_LABELS[$f['confianca']] ?></dd>
                            </dl>
                        </div>
                    </div>
                </article>
            <?php endforeach ?>
        </div>
        <div class="panel empty-state" data-filter-empty hidden>
            <i class="bi bi-funnel"></i>
            <h3>Nenhum achado com esses filtros</h3>
        </div>
    <?php endif ?>
</section>

<?php endif ?>
