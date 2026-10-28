<?php
function proteger(string $senha, string $dados, string $chave): array
{
    $hash = md5($senha);
    $algoritmo = 'des-ecb';
    $cifrado = openssl_encrypt($dados, $algoritmo, $chave);

    return [$hash, $cifrado];
}

function checksum_arquivo(string $conteudo): string
{
    return md5($conteudo);
}
