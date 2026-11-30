<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/includes/functions.php';
$checks = [];
$check = static function (string $label, bool $passed) use (&$checks): void { $checks[] = [$label, $passed]; };
$check('interface language is English', lang() === 'en');
$check('only English is supported', supportedLanguages() === ['en']);
$check('content field helper always targets English', field('title', 'fr') === 'title_en' && field('title', 'ar') === 'title_en');
$check('English title is returned', localTitle(['title_en' => 'English title', 'title_fr' => 'Titre']) === 'English title');
$check('legacy French/Arabic title is not rendered', localTitle(['title_fr' => 'Titre', 'title_ar' => 'عنوان']) === '');
$check('gallery caption is English-only', localGalleryCaption(['caption_en' => 'Photo', 'caption_fr' => 'Photo FR']) === 'Photo');
$check('legacy gallery caption is not rendered', localGalleryCaption(['caption_fr' => 'Photo FR', 'caption_ar' => 'صورة']) === '');
$failures = 0;
foreach ($checks as [$label, $passed]) { echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL; if (!$passed) $failures++; }
echo count($checks) . ' English-only behavior checks, ' . $failures . ' failure(s).' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
