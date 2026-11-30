<?php
declare(strict_types=1);

require_once __DIR__ . '/visibility.php';

/**
 * Content tools (V18.7.0): visibility rule, safe rich text, summaries / SEO text, thumbnails.
 * New database columns are optional: until "Repair database" adds them (flag content_tools_ready),
 * every function falls back to the previous behaviour so the site keeps working.
 */

function canPreviewContent(): bool
{
    try { $u = currentUser(); return $u && ($u['role'] ?? '') === 'admin'; } catch (Throwable $e) { return false; }
}
function previewNoticeFor(string $type, array $row): string
{
    if (rowIsVisible($type, $row)) return '';
    $at = (string)($row['published_at'] ?? '');
    $why = (int)($row['is_published'] ?? 1) !== 1 ? 'a draft' : 'scheduled for ' . date('j M Y, H:i', (int)strtotime($at));
    return '<div role="status" class="inline-flash notice preview-banner"><strong>Preview.</strong> This is ' . e($why) . ' — visitors cannot see it yet. Only administrators can.</div>';
}

/** ['Draft'|'Scheduled'|'Published', css-class] for the admin lists. */
function publicationBadge(string $type, array $row): array
{
    if (!array_key_exists('is_published', $row)) return ['Published', 'status-ok'];
    if ((int)$row['is_published'] !== 1) return ['Draft', 'status-warn'];
    if (!empty($row['published_at']) && strtotime((string)$row['published_at']) > time()) return ['Scheduled ' . date('j M H:i', (int)strtotime((string)$row['published_at'])), 'status-warn'];
    return ['Published', 'status-ok'];
}

/* ------------------------------------------------------------------ rich text */

const RICH_IMAGE_HOST = '~^https://(?:[a-z0-9-]+\.)*ibb\.co/[^\s)"<>]+$~i';

function richInline(string $line): string
{
    $s = e($line);   // escape first: nothing the author types can become HTML
    $s = preg_replace_callback('~\[([^\]\n]{1,200})\]\((https?://[^\s)]{1,500}|mailto:[^\s)]{1,200})\)~i',
        static fn(array $m): string => '<a href="' . $m[2] . '" rel="noopener noreferrer nofollow" target="_blank">' . $m[1] . '</a>', $s) ?? $s;
    $s = preg_replace('~\*\*(?=\S)(.+?)(?<=\S)\*\*~s', '<strong>$1</strong>', $s) ?? $s;
    $s = preg_replace('~(?<![*\w])\*(?=[^\s*])(.+?)(?<=[^\s*])\*(?![*\w])~s', '<em>$1</em>', $s) ?? $s;
    return $s;
}

/** Safe formatting: paragraphs, ## / ### headings, - bullet lists, 1. numbered lists, **bold**, *italic*, [link](url), ![alt](ibb.co image). */
function richText(string $raw): string
{
    $text = trim(str_replace(["\r\n", "\r"], "\n", $raw));
    if ($text === '') return '';
    $html = '';
    foreach (preg_split('~\n{2,}~', $text) ?: [] as $block) {
        $lines = array_values(array_filter(array_map('rtrim', explode("\n", $block)), static fn(string $l): bool => trim($l) !== ''));
        if (!$lines) continue;
        if (count($lines) === 1 && preg_match('~^(#{2,3})\s+(.+)$~', $lines[0], $m)) {
            $tag = strlen($m[1]) === 2 ? 'h2' : 'h3';
            $html .= "<$tag>" . richInline($m[2]) . "</$tag>";
        } elseif (count($lines) === 1 && preg_match('~^!\[([^\]]{0,200})\]\((https://[^\s)]+)\)$~', $lines[0], $m) && preg_match(RICH_IMAGE_HOST, $m[2])) {
            $html .= '<figure class="rich-figure"><img src="' . e($m[2]) . '" alt="' . e($m[1]) . '" loading="lazy" decoding="async">' . ($m[1] !== '' ? '<figcaption>' . e($m[1]) . '</figcaption>' : '') . '</figure>';
        } elseif (!array_filter($lines, static fn(string $l): bool => !preg_match('~^\s*[-*•]\s+\S~', $l))) {
            $html .= '<ul>' . implode('', array_map(static fn(string $l): string => '<li>' . richInline(preg_replace('~^\s*[-*•]\s+~', '', $l)) . '</li>', $lines)) . '</ul>';
        } elseif (!array_filter($lines, static fn(string $l): bool => !preg_match('~^\s*\d+[.)]\s+\S~', $l))) {
            $html .= '<ol>' . implode('', array_map(static fn(string $l): string => '<li>' . richInline(preg_replace('~^\s*\d+[.)]\s+~', '', $l)) . '</li>', $lines)) . '</ol>';
        } else {
            $html .= '<p>' . implode('<br>', array_map('richInline', $lines)) . '</p>';
        }
    }
    return '<div class="rich-text">' . $html . '</div>';
}

/** Plain text without any markup (for cards, search and meta descriptions). */
function plainExcerpt(string $raw, int $len): string
{
    $t = preg_replace('~!\[[^\]]*\]\([^)]*\)~', '', $raw) ?? $raw;
    $t = preg_replace('~\[([^\]]*)\]\([^)]*\)~', '$1', $t) ?? $t;
    $t = preg_replace('~^\s*(#{1,3}\s+|[-*•]\s+|\d+[.)]\s+)~m', '', $t) ?? $t;
    $t = str_replace(['**', '__'], '', $t);
    $t = preg_replace('~(?<![*\w])\*(\S[^*]*?)\*(?![*\w])~', '$1', $t) ?? $t;
    $t = trim(preg_replace('~\s+~u', ' ', strip_tags($t)) ?? $t);
    return mb_strimwidth($t, 0, $len, '…', 'UTF-8');
}
/** Card text: the editor's summary if there is one, otherwise an excerpt of the body. */
function contentSummary(array $row, string $bodyKey, int $len = 220): string
{
    $summary = trim((string)($row['summary'] ?? ''));
    if ($summary !== '') return mb_strimwidth($summary, 0, $len, '…', 'UTF-8');
    return plainExcerpt(localizedBody($row, $bodyKey), $len);
}
function localizedBody(array $row, string $bodyKey): string
{
    return $bodyKey === 'body' ? localBody($row) : localDescription($row);
}
/** <meta name="description">: SEO field → summary → body excerpt (≈155 chars). */
function contentMetaDescription(array $row, string $bodyKey): string
{
    foreach (['meta_description', 'summary'] as $k) {
        $v = trim((string)($row[$k] ?? ''));
        if ($v !== '') return mb_strimwidth($v, 0, 160, '…', 'UTF-8');
    }
    return plainExcerpt(localizedBody($row, $bodyKey), 155);
}

/* ------------------------------------------------------------------- thumbnails */

function thumbUrl(array $row): string
{
    $t = trim((string)($row['thumb_path'] ?? ''));
    return $t !== '' ? $t : (string)($row['image_path'] ?? '');
}

/** Download an existing photo (allow-listed hosts only), shrink it with GD and store the small copy on ImgBB. */
function generateThumbnailFor(int $itemId): array
{
    if (!extension_loaded('gd')) return [false, 'The PHP GD extension is not available on this host.'];
    $s = db()->prepare('SELECT id, image_path FROM gallery_items WHERE id = ?');
    $s->execute([$itemId]);
    $row = $s->fetch();
    if (!$row) return [false, 'Photo not found.'];
    $url = (string)$row['image_path'];
    $parts = parse_url($url);
    $allowHttp = envv('THUMB_ALLOW_HTTP') === '1';
    $hosts = array_filter(array_map('trim', explode(',', envv('THUMB_SOURCE_HOSTS', 'ibb.co'))));
    $host = strtolower((string)($parts['host'] ?? ''));
    $okHost = false;
    foreach ($hosts as $h) if ($host === $h || str_ends_with($host, '.' . $h)) $okHost = true;
    if (!$okHost || (($parts['scheme'] ?? '') !== 'https' && !$allowHttp)) return [false, 'Source host is not allowed.'];

    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 25,
        CURLOPT_PROTOCOLS => $allowHttp ? (CURLPROTO_HTTP | CURLPROTO_HTTPS) : CURLPROTO_HTTPS, CURLOPT_MAXFILESIZE => 12 * 1048576]);
    $bytes = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!is_string($bytes) || $code !== 200 || $bytes === '') return [false, 'Could not download the original (HTTP ' . $code . ').'];
    $src = @imagecreatefromstring($bytes);
    unset($bytes);
    if (!$src) return [false, 'The original is not a readable image.'];
    $w = imagesx($src); $h = imagesy($src);
    $scale = min(1.0, 480 / max($w, $h));
    $dst = imagecreatetruecolor(max(1, (int)round($w * $scale)), max(1, (int)round($h * $scale)));
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
    $tmp = tempnam(sys_get_temp_dir(), 'atacjl_thumb_');
    imagejpeg($dst, $tmp, 80);
    imagedestroy($src); imagedestroy($dst);
    try {
        $up = imgbbUploadDetailed(['error' => UPLOAD_ERR_OK, 'size' => (int)filesize($tmp), 'tmp_name' => $tmp]);
        db()->prepare('UPDATE gallery_items SET thumb_path = ? WHERE id = ?')->execute([$up['url'], $itemId]);
        return [true, 'ok'];
    } catch (Throwable $e) {
        return [false, $e->getMessage()];
    } finally {
        @unlink($tmp);
    }
}
