<?php

declare(strict_types=1);

use Loja\Service\SearchSuggester;

require dirname(__DIR__) . '/includes/bootstrap.php';

/** @var SearchSuggester $suggester */
$suggester = app(SearchSuggester::class);

$term = (string) ($_GET['q'] ?? '');
$suggestions = $suggester->suggest($term);

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['term' => $term, 'suggestions' => $suggestions], JSON_UNESCAPED_UNICODE);
