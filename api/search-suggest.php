<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/search.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

try {
    $query = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100, 'UTF-8');
    $type = (string)($_GET['type'] ?? 'all');
    if (!in_array($type, ['all', 'projects', 'news', 'events', 'gallery', 'members'], true)) $type = 'all';

    $results = searchSiteContent($query, $type, 5);
    $counts = [];
    foreach ($results as $result) {
        $key = (string)$result['type'];
        $counts[$key] = ($counts[$key] ?? 0) + 1;
    }

    echo json_encode([
        'success' => true,
        'query' => $query,
        'type' => $type,
        'results' => $results,
        'counts' => $counts,
        'total' => count($results),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $error) {
    error_log('ATACJL live search failed: '.$error->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Search is temporarily unavailable. Please try the full search page.',
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}
