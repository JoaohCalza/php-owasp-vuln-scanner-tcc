<?php
function cabecalho(string $titulo): void
{
    echo '<html><head><title>' . $titulo . '</title></head><body>';
}

function rodape(): void
{
    echo '</body></html>';
}
