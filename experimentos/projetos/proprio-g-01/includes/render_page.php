<?php

declare(strict_types=1);






$templatesBase = BASE_PATH . '/templates/pages/';

echo '<article class="institutional">';

include $templatesBase . $tpl . '.php';

echo '</article>';
