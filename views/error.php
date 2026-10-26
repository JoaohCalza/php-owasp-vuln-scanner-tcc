<?php
/*
 * Página de erro genérica (ex.: página não encontrada, erro interno). Mostra $message.
 */

use App\View;

/** @var string $title */
/** @var string $message */
?>
<div class="panel empty-state error-state mx-auto">
    <i class="bi bi-exclamation-triangle"></i>
    <h1 class="h3"><?= View::e($title ?? 'Erro') ?></h1>
    <p><?= View::e($message) ?></p>
    <a class="btn btn-accent mt-2" href="/"><i class="bi bi-house"></i> Voltar ao início</a>
</div>
