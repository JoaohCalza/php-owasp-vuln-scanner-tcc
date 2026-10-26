<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

/**
 * Erro no projeto enviado (arquivo ausente, não é .zip, Zip Slip, limite excedido...).
 * A mensagem é mostrada ao usuário na tela de upload, e nada é gravado no banco.
 */
final class UploadException extends RuntimeException
{
}
