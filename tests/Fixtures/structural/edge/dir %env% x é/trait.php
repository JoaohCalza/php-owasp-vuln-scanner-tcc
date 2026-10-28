<?php
// Código de trait é analisado no contexto de cada classe que o usa; o achado, porém, é um só (mesmo arquivo e linha).
// O nome desta pasta tem espaços, "%" e acento de propósito: o caminho passa pela configuração NEON do PHPStan.
trait Cifra
{
    public function cifrar($dados)
    {
        return openssl_encrypt($dados, 'des-ecb', getenv('CHAVE')); // +327
    }
}

class UsaUm
{
    use Cifra;
}

class UsaDois
{
    use Cifra;
}
