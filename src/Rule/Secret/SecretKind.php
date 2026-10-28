<?php

declare(strict_types=1);

namespace Tcc\Rule\Secret;

/**
 * O que o nome de uma variável, constante ou chave indica (docs/escopo-vulnerabilidades.md, seção 7): uma senha
 * (CWE-259) ou outro segredo (CWE-798).
 */
enum SecretKind
{
    /** O nome tem uma palavra de senha: password, passwd, pwd, pass ou senha. */
    case PASSWORD;

    /** O nome tem outra palavra de segredo: secret, apikey, api_key, token, auth, private_key... */
    case OTHER;
}
