<?php
/*
 * Página de erro genérica (ex.: página não encontrada, upload inválido). Mostra $message.
 */
?>
<h2>Erro</h2>
<p><?= htmlspecialchars($message, ENT_QUOTES) ?></p>
