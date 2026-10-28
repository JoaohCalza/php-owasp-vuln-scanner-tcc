<?php

declare(strict_types=1);

/**
 * Proteção simples da área administrativa. Exige uma sessão de operador ativa.
 * Incluído logo após o bootstrap em cada página de public/admin/.
 */

if ((int) ($_SESSION['admin_id'] ?? 0) === 0) {
    http_response_code(403);
    exit('Acesso restrito à administração.');
}
