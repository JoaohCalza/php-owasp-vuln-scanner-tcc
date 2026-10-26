<?php
/*
 * Página inicial: envio do projeto PHP em .zip ou .rar para análise. Mostra também as 8 categorias do escopo
 * e as etapas do pipeline. Enquanto a análise (síncrona) roda, um overlay de progresso cobre a tela.
 */

use App\View;

/** @var string|null $error */

$steps = [
    ['bi-file-earmark-zip', 'Extração segura', 'Proteção contra Zip Slip'],
    ['bi-diagram-3', 'Psalm', 'Taint analysis · fluxo entre arquivos'],
    ['bi-search', 'PHPStan', 'Análise estrutural'],
    ['bi-cpu', 'Regras próprias', 'Whitelist, severidade e confiança'],
    ['bi-clipboard-data', 'Relatório', 'Achados, recomendações e score'],
];
?>
<section class="row g-4 g-lg-5 align-items-start">
    <div class="col-lg-7">
        <p class="eyebrow"><span class="pulse-dot"></span>análise estática · PHP 7.4+ e 8.x</p>
        <h1 class="hero-title">Encontre vulnerabilidades no seu <span class="text-gradient">projeto PHP</span></h1>
        <p class="hero-lead">
            Envie o projeto em .zip ou .rar. O analisador rastreia o fluxo de dados entre arquivos, classifica cada achado
            segundo o OWASP Top 10:2025 e indica arquivo, linha, severidade e como corrigir.
        </p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-app alert-app-danger d-flex gap-2" role="alert">
                <i class="bi bi-exclamation-octagon"></i>
                <div><?= View::e($error) ?></div>
            </div>
        <?php endif ?>

        <form method="post" action="/analisar" enctype="multipart/form-data" data-upload-form>
            <label class="dropzone" data-dropzone>
                <input type="file" name="projeto" accept=".zip,.rar,application/zip,application/vnd.rar,application/x-rar-compressed" required data-file-input>
                <span class="dropzone-icon"><i class="bi bi-file-earmark-zip"></i></span>
                <span class="dropzone-title" data-file-name>Arraste o .zip ou .rar aqui ou clique para escolher</span>
                <span class="dropzone-hint" data-file-hint>Até 100 MB · arquivos .php e de configuração</span>
            </label>

            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 mt-3">
                <button type="submit" class="btn btn-accent btn-lg" data-submit disabled>
                    <i class="bi bi-play-fill"></i> Analisar projeto
                </button>
                <span class="safety-note">
                    <i class="bi bi-shield-check"></i> O código enviado <strong>nunca é executado</strong>
                </span>
            </div>
        </form>

        <div class="pipeline mt-5">
            <?php foreach ($steps as $i => [$icon, $name, $desc]): ?>
                <div class="pipeline-step">
                    <span class="pipeline-icon"><i class="bi <?= $icon ?>"></i></span>
                    <span class="pipeline-name"><?= $i + 1 ?>. <?= View::e($name) ?></span>
                    <span class="pipeline-desc"><?= View::e($desc) ?></span>
                </div>
            <?php endforeach ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header">
                <h2 class="panel-title"><i class="bi bi-bullseye"></i> O que é analisado</h2>
                <span class="mono-tag">8 categorias</span>
            </div>
            <ul class="category-list">
                <?php foreach (View::categories() as $c): ?>
                    <li>
                        <span class="category-icon"><i class="bi <?= $c['icon'] ?>"></i></span>
                        <span class="category-name"><?= View::e($c['label']) ?></span>
                        <span class="mono-tag">CWE-<?= $c['cwe'] ?></span>
                        <span class="mono-tag mono-tag-accent"><?= $c['owasp'] ?></span>
                        <span class="sev-dot sev-<?= strtolower($c['severity']) ?>"
                              title="Severidade base: <?= View::SEVERITY_LABELS[$c['severity']] ?>"></span>
                    </li>
                <?php endforeach ?>
            </ul>
            <p class="panel-footnote">
                Fontes de dados não confiáveis: superglobais HTTP (<code>$_GET</code>, <code>$_POST</code>,
                <code>$_COOKIE</code>…). A cor indica a severidade base da categoria.
            </p>
        </div>
    </div>
</section>

<div class="scan-overlay" data-scan-overlay hidden>
    <div class="scan-loader" role="status">
        <div class="spinner-border scan-spinner" aria-hidden="true"></div>
        <p class="scan-title">Analisando…</p>
    </div>
</div>
