<?php
declare(strict_types=1);

/** Structured data block (nonce-protected, safe against </script> injection). */
function jsonLdScript(array $data): string
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    return '<script type="application/ld+json" nonce="' . e(CSP_NONCE) . '">' . $json . '</script>';
}

/** Share buttons + optional "add to calendar". $absoluteUrl must be this page's public URL. */
function shareRow(string $absoluteUrl, string $title, string $icsUrl = ''): string
{
    $u = rawurlencode($absoluteUrl);
    $t = rawurlencode($title);
    $html = '<div role="group" aria-label="Share this page" class="share-row"><span class="share-label">Share</span>';
    $html .= '<button type="button" data-share-native data-share-url="' . e($absoluteUrl) . '" data-share-title="' . e($title) . '" hidden class="share-btn">Share…</button>';
    $html .= '<button type="button" data-share-copy data-share-url="' . e($absoluteUrl) . '" class="share-btn">Copy link</button>';
    $html .= '<a target="_blank" rel="noopener noreferrer" href="https://wa.me/?text=' . $t . '%20' . $u . '" class="share-btn">WhatsApp</a>';
    $html .= '<a target="_blank" rel="noopener noreferrer" href="https://www.facebook.com/sharer/sharer.php?u=' . $u . '" class="share-btn">Facebook</a>';
    if ($icsUrl !== '') $html .= '<a href="' . e($icsUrl) . '" class="share-btn share-cal">＋ Add to calendar</a>';
    return $html . '<span role="status" aria-live="polite" class="share-status sr-only"></span></div>';
}

/** Numbered pager for public lists. $query holds the other GET params to keep (e.g. category). */
function publicPager(int $page, int $pages, array $query = []): string
{
    if ($pages < 2) return '';
    $link = static fn(int $p): string => '?' . e(http_build_query(array_filter($query + ['page' => $p > 1 ? $p : null], static fn($v): bool => $v !== null && $v !== '')));
    $html = '<nav aria-label="Pages" class="public-pager">';
    if ($page > 1) $html .= '<a rel="prev" href="' . $link($page - 1) . '" class="share-btn">← Newer</a>';
    for ($p = 1; $p <= $pages; $p++) {
        $html .= $p === $page ? '<span aria-current="page" class="share-btn is-current">' . $p . '</span>' : '<a href="' . $link($p) . '" class="share-btn">' . $p . '</a>';
    }
    if ($page < $pages) $html .= '<a rel="next" href="' . $link($page + 1) . '" class="share-btn">Older →</a>';
    return $html . '</nav>';
}
