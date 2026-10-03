<?php
/*
 * Página inicial: formulário para o usuário enviar o projeto PHP em .zip para análise.
 */
?>
<h2>Nova análise</h2>
<p>Envie um projeto PHP compactado em .zip.</p>

<form method="post" action="/analisar" enctype="multipart/form-data">
    <input type="file" name="projeto" accept=".zip" required>
    <button type="submit">Analisar</button>
</form>
