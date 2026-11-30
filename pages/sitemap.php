<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
header('Content-Type: application/xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
$base = rtrim(APP_URL, '/');
$urls = [
    $base . '/welcome',
    $base . '/about-atacjl',
    $base . '/our-projects',
    $base . '/latest-news',
    $base . '/upcoming-events',
    $base . '/photo-gallery',
    $base . '/contact-us',
    $base . '/volunteer',
    $base . '/privacy',
    $base . '/terms',
];
foreach (db()->query('SELECT id FROM projects WHERE '.visibleSql('projects').' ORDER BY id DESC')->fetchAll(PDO::FETCH_COLUMN) as $id) {
    $urls[] = $base . '/project?id=' . (int)$id;
}
foreach (db()->query('SELECT id FROM news WHERE is_published=1 AND published_at<=NOW() ORDER BY published_at DESC')->fetchAll(PDO::FETCH_COLUMN) as $id) {
    $urls[] = $base . '/story?id=' . (int)$id;
}
foreach (db()->query('SELECT id FROM events WHERE is_published=1 ORDER BY event_date DESC')->fetchAll(PDO::FETCH_COLUMN) as $id) {
    $urls[] = $base . '/event?id=' . (int)$id;
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach (array_unique($urls) as $url) {
    echo '  <url><loc>' . htmlspecialchars($url, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</loc></url>' . "\n";
}
echo '</urlset>';
