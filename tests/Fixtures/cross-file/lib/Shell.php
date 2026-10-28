<?php
// Método estático em outro arquivo.
class Shell
{
    public static function executar(string $comando): void
    {
        system($comando);
    }
}
