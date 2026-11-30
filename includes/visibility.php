<?php
declare(strict_types=1);

/**
 * What the public may see (draft / scheduled rules). Deliberately dependency-free (needs only db())
 * so both the website and the lightweight mobile API can load it.
 */

function contentToolsReady(): bool
{
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        if (function_exists('setting')) {
            $ready = setting('content_tools_ready') === '1';
        } else {
            $stmt = db()->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'content_tools_ready'");
            $stmt->execute();
            $ready = $stmt->fetchColumn() === '1';
        }
    } catch (Throwable $e) {
        $ready = false;
    }
    return $ready;
}


/** SQL condition (no leading AND) for what the PUBLIC may see. $a is an optional table alias. */
function visibleSql(string $type, string $a = ''): string
{
    $p = $a !== '' ? $a . '.' : '';
    return match ($type) {
        'news' => "{$p}is_published = 1 AND {$p}published_at <= NOW()",
        'events' => "{$p}is_published = 1",
        'projects' => contentToolsReady() ? "{$p}is_published = 1 AND ({$p}published_at IS NULL OR {$p}published_at <= NOW())" : '1 = 1',
        default => '1 = 1',
    };
}

/** Same rule evaluated on an already-loaded row (for the admin preview notice). */
function rowIsVisible(string $type, array $row): bool
{
    $now = time();
    $published = (int)($row['is_published'] ?? 1) === 1;
    $at = (string)($row['published_at'] ?? '');
    $due = $at === '' || strtotime($at) <= $now;
    return match ($type) {
        'news' => $published && $due,
        'events' => $published,
        'projects' => !contentToolsReady() || ($published && $due),
        default => true,
    };
}

