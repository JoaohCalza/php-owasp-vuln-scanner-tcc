<?php

$viewData = $viewData ?? [];
$viewFile = __DIR__ . '/../views/' . $view . '.php';

include $viewFile;
