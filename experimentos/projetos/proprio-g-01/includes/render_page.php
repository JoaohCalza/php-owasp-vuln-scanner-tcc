<?php

declare(strict_types=1);

/**
 * Renderiza um bloco de conteúdo institucional dentro do layout padrão. O nome do bloco
 * ($tpl) é definido pela página chamadora (public/page.php) e resolvido na pasta de templates.
 */

$templatesBase = BASE_PATH . '/templates/pages/';

echo '<article class="institutional">';

include $templatesBase . $tpl . '.php';

echo '</article>';
