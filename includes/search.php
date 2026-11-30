<?php
declare(strict_types=1);
require_once __DIR__.'/functions.php';

/**
 * Search public content and, only for approved members/admins, the private member community.
 * Results are normalized for both the live-search overlay and the full results page.
 */
function searchSiteContent(string $query, string $type = 'all', int $limitPerType = 12): array
{
    $query = trim($query);
    if ($query === '' || mb_strlen($query, 'UTF-8') < 2) return [];

    $allowedTypes = ['all', 'projects', 'news', 'events', 'gallery', 'members'];
    if (!in_array($type, $allowedTypes, true)) $type = 'all';
    $limit = max(1, min(30, $limitPerType));
    $like = '%'.$query.'%';
    $languages = ['en']; // English-only public search.
    $titleExpr = static function (array $codes): string {
        $parts = array_map(static fn(string $code): string => "NULLIF(title_{$code}, '')", $codes);
        return 'COALESCE('.implode(', ', $parts).')';
    };
    $bodyExpr = static function (string $base, array $codes): string {
        $parts = array_map(static fn(string $code): string => "NULLIF({$base}_{$code}, '')", $codes);
        return 'COALESCE('.implode(', ', $parts).')';
    };
    $titleColumns = static function (array $codes): array {
        return array_map(static fn(string $code): string => "title_{$code} LIKE ?", $codes);
    };
    $bodyColumns = static function (string $base, array $codes): array {
        return array_map(static fn(string $code): string => "{$base}_{$code} LIKE ?", $codes);
    };
    $results = [];

    $append = static function (array $rows, string $kind, string $label, callable $urlBuilder) use (&$results): void {
        foreach ($rows as $row) {
            $id = (int)($row['id'] ?? 0);
            if ($id <= 0) continue;
            $results[] = [
                'id' => $id,
                'type' => $kind,
                'type_label' => $label,
                'title' => trim((string)($row['title'] ?? '')),
                'excerpt' => trim((string)($row['excerpt'] ?? '')),
                'image' => trim((string)($row['image'] ?? '')),
                'url' => $urlBuilder($id),
                'meta' => trim((string)($row['meta'] ?? '')),
            ];
        }
    };

    if ($type === 'all' || $type === 'projects') {
        $where = array_merge($titleColumns($languages), $bodyColumns('description', $languages), ['category LIKE ?']);
        $params = array_fill(0, count($where), $like);
        $sql = 'SELECT id, '.$titleExpr($languages).' AS title, '.$bodyExpr('description', $languages).' AS excerpt, featured_image AS image, category AS meta FROM projects WHERE '.visibleSql('projects').' AND ('.implode(' OR ', $where).') ORDER BY (status = \'active\') DESC, id DESC LIMIT '.$limit;
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $append($stmt->fetchAll(), 'project', 'Project', static fn(int $id): string => APP_URL.'/project?id='.$id);
    }

    if ($type === 'all' || $type === 'news') {
        $where = array_merge($titleColumns($languages), $bodyColumns('body', $languages), ['category LIKE ?']);
        $params = array_fill(0, count($where), $like);
        $sql = 'SELECT id, '.$titleExpr($languages).' AS title, '.$bodyExpr('body', $languages).' AS excerpt, featured_image AS image, category AS meta FROM news WHERE '.visibleSql('news').' AND ('.implode(' OR ', $where).') ORDER BY published_at DESC, id DESC LIMIT '.$limit;
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $append($stmt->fetchAll(), 'news', 'News', static fn(int $id): string => APP_URL.'/story?id='.$id);
    }

    if ($type === 'all' || $type === 'events') {
        $where = array_merge($titleColumns($languages), $bodyColumns('description', $languages), ['location LIKE ?']);
        $params = array_fill(0, count($where), $like);
        $sql = 'SELECT id, '.$titleExpr($languages).' AS title, '.$bodyExpr('description', $languages).' AS excerpt, featured_image AS image, CONCAT(location, \' · \', DATE_FORMAT(event_date, \'%b %e, %Y\')) AS meta FROM events WHERE is_published = 1 AND ('.implode(' OR ', $where).') ORDER BY (event_date >= CURDATE()) DESC, event_date ASC, id DESC LIMIT '.$limit;
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $append($stmt->fetchAll(), 'event', 'Event', static fn(int $id): string => APP_URL.'/event?id='.$id);
    }

    if ($type === 'all' || $type === 'gallery') {
        $sql = 'SELECT a.id, a.title, COALESCE(a.description, \'\') AS excerpt, i.image_path AS image, a.category AS meta FROM gallery_albums a LEFT JOIN gallery_items i ON i.id = a.featured_item_id WHERE a.title LIKE ? OR a.description LIKE ? OR a.category LIKE ? ORDER BY a.created_at DESC, a.id DESC LIMIT '.$limit;
        $stmt = db()->prepare($sql);
        $stmt->execute([$like, $like, $like]);
        $append($stmt->fetchAll(), 'gallery', 'Gallery', static fn(int $id): string => APP_URL.'/photo-gallery#album-'.$id);
    }

    $user = currentUser();
    if (($type === 'all' || $type === 'members') && $user && in_array((string)($user['role'] ?? ''), ['member', 'admin'], true)) {
        $searchFields = ['full_name'];
        foreach (['username', 'bio', 'occupation'] as $optional) {
            if (dbHasColumn('users', $optional)) $searchFields[] = $optional;
        }
        $where = array_map(static fn(string $field): string => "`{$field}` LIKE ?", $searchFields);
        $selectOccupation = dbHasColumn('users', 'occupation') ? 'occupation AS meta' : 'NULL AS meta';
        $selectBio = dbHasColumn('users', 'bio') ? 'bio' : 'NULL AS bio';
        $selectPhoto = dbHasColumn('users', 'profile_photo') ? 'profile_photo AS image' : 'NULL AS image';
        $sql = 'SELECT id, full_name AS title, '.$selectBio.' AS excerpt, '.$selectPhoto.', '.$selectOccupation.' FROM users WHERE role = \'member\' AND is_active = 1 AND is_banned = 0 AND ('.implode(' OR ', $where).') ORDER BY full_name ASC LIMIT '.$limit;
        $stmt = db()->prepare($sql);
        $stmt->execute(array_fill(0, count($where), $like));
        $append($stmt->fetchAll(), 'member', 'Member', static fn(int $id): string => APP_URL.'/member/view.php?id='.$id);
    }

    return $results;
}
