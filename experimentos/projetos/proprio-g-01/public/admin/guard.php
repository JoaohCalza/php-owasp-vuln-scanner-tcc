<?php

declare(strict_types=1);






if ((int) ($_SESSION['admin_id'] ?? 0) === 0) {
    http_response_code(403);
    exit('Acesso restrito à administração.');
}
