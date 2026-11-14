<?php

function page_header(string $title): void
{
    echo '<!doctype html><html lang="pt-br"><head><meta charset="utf-8">';
    echo '<title>' . $title . ' | Central de Chamados</title>';
    echo '<link rel="stylesheet" href="/app.css?v=' . asset_version('app.css') . '">';
    echo '</head><body><main>';
    echo '<h1>' . e($title) . '</h1>';
}

function page_footer(): void
{
    echo '</main><footer>Central de Chamados</footer></body></html>';
}
