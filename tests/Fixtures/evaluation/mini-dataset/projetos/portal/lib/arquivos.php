<?php
function ler_documento(string $nome): string
{
    $caminho = PASTA_DOCUMENTOS . $nome;

    return (string) file_get_contents($caminho);
}
