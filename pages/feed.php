<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

$items = db()->query('SELECT id, title_en, body_en, published_at FROM news WHERE is_published = 1 AND published_at <= NOW() ORDER BY published_at DESC, id DESC LIMIT 20')->fetchAll();
$x = static fn(string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');

header('Content-Type: application/rss+xml; charset=utf-8');
header('Cache-Control: public, max-age=900');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
  <title><?=$x(APP_NAME . ' — Latest news')?></title>
  <link><?=$x(APP_URL . '/latest-news')?></link>
  <atom:link href="<?=$x(APP_URL . '/feed.xml')?>" rel="self" type="application/rss+xml"/>
  <description>News and stories from ATACJL, Hammam Sousse, Tunisia.</description>
  <language>en</language>
<?php foreach ($items as $it): $title = trim((string)$it['title_en']); if ($title === '') continue; ?>
  <item>
    <title><?=$x($title)?></title>
    <link><?=$x(APP_URL . '/story?id=' . (int)$it['id'])?></link>
    <guid isPermaLink="true"><?=$x(APP_URL . '/story?id=' . (int)$it['id'])?></guid>
    <pubDate><?=gmdate('D, d M Y H:i:s', (int)strtotime((string)$it['published_at'])) . ' GMT'?></pubDate>
    <description><?=$x(mb_strimwidth(trim(strip_tags((string)$it['body_en'])), 0, 300, '…', 'UTF-8'))?></description>
  </item>
<?php endforeach; ?>
</channel>
</rss>
