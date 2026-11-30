<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
// Same-origin browser requests need no CORS headers. Native clients are not
// governed by browser CORS; do not advertise wildcard cross-origin access.

function apiRespond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function apiOk(array $data = [], int $status = 200): void
{
    apiRespond($status, ['success' => true, 'data' => $data]);
}

function apiError(int $status, string $message, string $code = 'request_failed'): void
{
    apiRespond($status, ['success' => false, 'error' => ['code' => $code, 'message' => $message]]);
}

// Load the website configuration/database inside a catchable block. On shared
// hosting this ensures bootstrap failures are returned as JSON, not HTML.
try {
    require_once dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/visibility.php';
} catch (Throwable $bootstrapError) {
    error_log('[ATACJL mobile API bootstrap] ' . $bootstrapError);
    apiError(503, 'ATACJL API could not initialize. Check the PHP error log.', 'api_bootstrap_failed');
}

function apiInput(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $value = json_decode($raw, true);
    return is_array($value) ? $value : [];
}

function apiText(array $row, string $base): string
{
    return trim((string)($row[$base . '_en'] ?? ''));
}

function apiExcerpt(string $text, int $length = 220): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
    if (function_exists('mb_strlen') && mb_strlen($text, 'UTF-8') > $length) {
        return mb_substr($text, 0, $length, 'UTF-8') . '…';
    }
    return strlen($text) > $length ? substr($text, 0, $length) . '…' : $text;
}

function apiPageParams(): array
{
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(30, (int)($_GET['per_page'] ?? 12)));
    return [$page, $perPage, ($page - 1) * $perPage];
}

function apiPublicUser(array $user): array
{
    return [
        'id' => (int)$user['id'],
        'username' => (string)($user['username'] ?? ''),
        'full_name' => (string)$user['full_name'],
        'email' => (string)$user['email'],
        'role' => (string)$user['role'],
        'email_verified' => (bool)$user['email_verified'],
        'occupation' => (string)($user['occupation'] ?? ''),
        'bio' => (string)($user['bio'] ?? ''),
        'profile_photo' => (string)($user['profile_photo'] ?? ''),
        'created_at' => (string)$user['created_at'],
    ];
}

function apiBearerToken(): string
{
    $header = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? '');
    if ($header === '' && function_exists('getallheaders')) {
        $headers = getallheaders();
        $header = (string)($headers['Authorization'] ?? $headers['authorization'] ?? '');
    }
    return preg_match('/^Bearer\s+([A-Za-z0-9_-]{40,100})$/i', trim($header), $m) ? $m[1] : '';
}

function apiCurrentUser(): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) return $user;
    $loaded = true;
    $token = apiBearerToken();
    if ($token === '') return null;
    $hash = hash('sha256', $token);
    $stmt = db()->prepare(
        'SELECT u.id,u.username,u.full_name,u.email,u.role,u.email_verified,u.occupation,u.bio,u.profile_photo,u.created_at,t.id AS api_token_id '
        . 'FROM app_api_tokens t INNER JOIN users u ON u.id=t.user_id '
        . 'WHERE t.token_hash=? AND t.expires_at>NOW() AND u.is_active=1 AND u.is_banned=0 LIMIT 1'
    );
    $stmt->execute([$hash]);
    $row = $stmt->fetch();
    if ($row) {
        db()->prepare('UPDATE app_api_tokens SET last_used_at=NOW() WHERE id=?')->execute([(int)$row['api_token_id']]);
        unset($row['api_token_id']);
        $user = $row;
    }
    return $user;
}

function apiRequireUser(): array
{
    $user = apiCurrentUser();
    if (!$user) apiError(401, 'Please sign in to continue.', 'unauthorized');
    return $user;
}

function apiRequireMember(): array
{
    $user = apiRequireUser();
    if (!in_array((string)$user['role'], ['member', 'admin'], true)) {
        apiError(403, 'This area is available to approved members.', 'member_access_required');
    }
    return $user;
}

function apiIssueToken(array $user, string $deviceName): array
{
    $token = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    $hash = hash('sha256', $token);
    $stmt = db()->prepare('INSERT INTO app_api_tokens(user_id,token_hash,device_name,expires_at) VALUES(?,?,?,DATE_ADD(NOW(), INTERVAL 30 DAY))');
    $stmt->execute([(int)$user['id'], $hash, $deviceName !== '' ? substr($deviceName, 0, 120) : null]);
    // Keep token storage bounded; expired tokens are not valid and can be cleaned up on login.
    db()->exec('DELETE FROM app_api_tokens WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY)');
    return ['token' => $token, 'token_type' => 'Bearer', 'expires_in' => 30 * 24 * 60 * 60];
}

function apiListProjects(): array
{
    [$page, $perPage, $offset] = apiPageParams();
    $stmt = db()->prepare('SELECT * FROM projects WHERE '.visibleSql('projects').' ORDER BY (status=\'active\') DESC, id DESC LIMIT ? OFFSET ?');
    $stmt->bindValue(1, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $description = apiText($row, 'description');
        $items[] = ['id' => (int)$row['id'], 'type' => 'project', 'title' => apiText($row, 'title'), 'description' => $description, 'excerpt' => apiExcerpt($description), 'category' => (string)$row['category'], 'status' => (string)$row['status'], 'image' => (string)($row['featured_image'] ?? ''), 'start_date' => $row['start_date'], 'end_date' => $row['end_date']];
    }
    return ['items' => $items, 'page' => $page, 'per_page' => $perPage];
}

function apiListNews(): array
{
    [$page, $perPage, $offset] = apiPageParams();
    $stmt = db()->prepare('SELECT * FROM news WHERE '.visibleSql('news').' ORDER BY published_at DESC, id DESC LIMIT ? OFFSET ?');
    $stmt->bindValue(1, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $body = apiText($row, 'body');
        $items[] = ['id' => (int)$row['id'], 'type' => 'news', 'title' => apiText($row, 'title'), 'body' => $body, 'excerpt' => apiExcerpt($body), 'category' => (string)$row['category'], 'image' => (string)($row['featured_image'] ?? ''), 'published_at' => (string)$row['published_at']];
    }
    return ['items' => $items, 'page' => $page, 'per_page' => $perPage];
}

function apiListEvents(): array
{
    [$page, $perPage, $offset] = apiPageParams();
    $stmt = db()->prepare('SELECT * FROM events WHERE is_published=1 ORDER BY (event_date>=CURDATE()) DESC, event_date ASC, id DESC LIMIT ? OFFSET ?');
    $stmt->bindValue(1, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $description = apiText($row, 'description');
        $items[] = ['id' => (int)$row['id'], 'type' => 'event', 'title' => apiText($row, 'title'), 'description' => $description, 'excerpt' => apiExcerpt($description), 'location' => (string)$row['location'], 'event_date' => (string)$row['event_date'], 'event_time' => (string)$row['event_time'], 'capacity' => $row['capacity'] !== null ? (int)$row['capacity'] : null, 'image' => (string)($row['featured_image'] ?? '')];
    }
    return ['items' => $items, 'page' => $page, 'per_page' => $perPage];
}

function apiListGallery(): array
{
    [$page, $perPage, $offset] = apiPageParams();
    $stmt = db()->prepare(
        'SELECT a.id,a.title,a.category,a.description,a.created_at,fi.image_path AS featured_image '
        . 'FROM gallery_albums a LEFT JOIN gallery_items fi ON fi.id=a.featured_item_id '
        . 'ORDER BY a.created_at DESC,a.id DESC LIMIT ? OFFSET ?'
    );
    $stmt->bindValue(1, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $items = [];
    $photos = db()->prepare('SELECT id,image_path,caption_en,category,uploaded_at FROM gallery_items WHERE album_id=? ORDER BY uploaded_at DESC,id DESC');
    foreach ($stmt->fetchAll() as $album) {
        $photos->execute([(int)$album['id']]);
        $images = [];
        foreach ($photos->fetchAll() as $photo) {
            $caption = trim((string)($photo['caption_en'] ?? ''));
            $images[] = ['id' => (int)$photo['id'], 'url' => (string)$photo['image_path'], 'caption' => $caption, 'category' => (string)$photo['category']];
        }
        $items[] = ['id' => (int)$album['id'], 'type' => 'gallery', 'title' => (string)$album['title'], 'description' => (string)($album['description'] ?? ''), 'category' => (string)$album['category'], 'image' => (string)($album['featured_image'] ?? ($images[0]['url'] ?? '')), 'images' => $images, 'photo_count' => count($images)];
    }
    // The website also displays photos that have not been assigned to an album.
    $looseStmt = db()->query('SELECT id,image_path,caption_en,category FROM gallery_items WHERE album_id IS NULL ORDER BY uploaded_at DESC,id DESC');
    $looseImages = [];
    foreach ($looseStmt->fetchAll() as $photo) {
        $caption = trim((string)($photo['caption_en'] ?? ''));
        $looseImages[] = ['id' => (int)$photo['id'], 'url' => (string)$photo['image_path'], 'caption' => $caption, 'category' => (string)$photo['category']];
    }
    if ($looseImages) {
        $items[] = ['id' => 0, 'type' => 'gallery', 'title' => 'More from ATACJL', 'description' => '', 'category' => 'General', 'image' => $looseImages[0]['url'], 'images' => $looseImages, 'photo_count' => count($looseImages)];
    }
    return ['items' => $items, 'page' => $page, 'per_page' => $perPage];
}

function apiGetContent(string $type, int $id): array
{
    $map = [
        'projects' => ['table' => 'projects', 'body' => 'description', 'type' => 'project', 'where' => ''],
        'news' => ['table' => 'news', 'body' => 'body', 'type' => 'news', 'where' => ' AND is_published=1'],
        'events' => ['table' => 'events', 'body' => 'description', 'type' => 'event', 'where' => ' AND is_published=1'],
    ];
    if ($type === 'gallery') {
        if ($id === 0) {
            $album = ['id' => 0, 'title' => 'More from ATACJL', 'description' => '', 'category' => 'General', 'featured_image' => ''];
            $stmt = db()->query('SELECT id,image_path,caption_en,category,uploaded_at FROM gallery_items WHERE album_id IS NULL ORDER BY uploaded_at DESC,id DESC');
        } else {
            $stmtAlbum = db()->prepare('SELECT a.*,i.image_path AS featured_image FROM gallery_albums a LEFT JOIN gallery_items i ON i.id=a.featured_item_id WHERE a.id=? LIMIT 1');
            $stmtAlbum->execute([$id]);
            $album = $stmtAlbum->fetch();
            if (!$album) apiError(404, 'Album not found.', 'not_found');
            $stmt = db()->prepare('SELECT id,image_path,caption_en,category,uploaded_at FROM gallery_items WHERE album_id=? ORDER BY uploaded_at DESC,id DESC');
            $stmt->execute([$id]);
        }
        $album['images'] = array_map(static function (array $row): array {
            $caption = trim((string)($row['caption_en'] ?? ''));
            return ['id' => (int)$row['id'], 'url' => (string)$row['image_path'], 'caption' => $caption];
        }, $stmt->fetchAll());
        $album['id'] = (int)$album['id'];
        $album['type'] = 'gallery';
        if (empty($album['featured_image']) && !empty($album['images'][0]['url'])) $album['featured_image'] = $album['images'][0]['url'];
        $album['image'] = (string)($album['featured_image'] ?? '');
        return $album;
    }
    if (!isset($map[$type])) apiError(404, 'Content type not found.', 'not_found');
    $config = $map[$type];
    $stmt = db()->prepare('SELECT * FROM ' . $config['table'] . ' WHERE id=?' . $config['where'] . ' LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) apiError(404, 'Content not found.', 'not_found');
    $body = apiText($row, $config['body']);
    return [
        'id' => (int)$row['id'],
        'type' => $config['type'],
        'title' => apiText($row, 'title'),
        'body' => $body,
        'description' => $body,
        'excerpt' => apiExcerpt($body, 320),
        'category' => (string)($row['category'] ?? ''),
        'image' => (string)($row['featured_image'] ?? ''),
        'location' => (string)($row['location'] ?? ''),
        'event_date' => (string)($row['event_date'] ?? ''),
        'event_time' => (string)($row['event_time'] ?? ''),
        'published_at' => (string)($row['published_at'] ?? $row['created_at'] ?? ''),
        'status' => (string)($row['status'] ?? ''),
    ];
}

function apiSearch(string $query, string $type): array
{
    $query = trim($query);
    if (function_exists('mb_strlen') && mb_strlen($query, 'UTF-8') < 2) return ['items' => []];
    if (strlen($query) < 2) return ['items' => []];
    $like = '%' . $query . '%';
    $types = ['all', 'projects', 'news', 'events', 'gallery', 'members'];
    if (!in_array($type, $types, true)) $type = 'all';
    $items = [];
    $cap = 8;
    $queries = [
        'projects' => ['SELECT id,title_en,description_en,category,featured_image FROM projects WHERE ' . visibleSql('projects') . ' AND (title_en LIKE ? OR description_en LIKE ? OR category LIKE ?) ORDER BY id DESC LIMIT ' . $cap, 'project'],
        'news' => ['SELECT id,title_en,body_en,category,featured_image,published_at FROM news WHERE ' . visibleSql('news') . ' AND (title_en LIKE ? OR body_en LIKE ? OR category LIKE ?) ORDER BY published_at DESC LIMIT ' . $cap, 'news'],
        'events' => ['SELECT id,title_en,description_en,location,featured_image,event_date FROM events WHERE is_published=1 AND (title_en LIKE ? OR description_en LIKE ? OR location LIKE ?) ORDER BY event_date ASC LIMIT ' . $cap, 'event'],
    ];
    foreach ($queries as $key => [$sql, $kind]) {
        if ($type !== 'all' && $type !== $key) continue;
        $stmt = db()->prepare($sql);
        $stmt->execute(array_fill(0, substr_count($sql, '?'), $like));
        foreach ($stmt->fetchAll() as $row) {
            $base = $kind === 'news' ? 'body' : 'description';
            $body = apiText($row, $base);
            $items[] = ['id' => (int)$row['id'], 'type' => $kind, 'title' => apiText($row, 'title'), 'excerpt' => apiExcerpt($body), 'image' => (string)($row['featured_image'] ?? ''), 'meta' => (string)($row['category'] ?? $row['location'] ?? ''), 'url' => $kind === 'project' ? '/project?id=' . (int)$row['id'] : ($kind === 'news' ? '/story?id=' . (int)$row['id'] : '/event?id=' . (int)$row['id'])];
        }
    }
    if ($type === 'all' || $type === 'gallery') {
        $stmt = db()->prepare('SELECT a.id,a.title,a.description,a.category,i.image_path AS image FROM gallery_albums a LEFT JOIN gallery_items i ON i.id=a.featured_item_id WHERE a.title LIKE ? OR a.description LIKE ? OR a.category LIKE ? ORDER BY a.id DESC LIMIT ' . $cap);
        $stmt->execute([$like, $like, $like]);
        foreach ($stmt->fetchAll() as $row) $items[] = ['id' => (int)$row['id'], 'type' => 'gallery', 'title' => (string)$row['title'], 'excerpt' => apiExcerpt((string)($row['description'] ?? '')), 'image' => (string)($row['image'] ?? ''), 'meta' => (string)$row['category'], 'url' => '/photo-gallery#album-' . (int)$row['id']];
    }
    $user = apiCurrentUser();
    if (($type === 'all' || $type === 'members') && $user && in_array((string)$user['role'], ['member', 'admin'], true)) {
        $stmt = db()->prepare('SELECT id,full_name,occupation,bio,profile_photo FROM users WHERE role=\'member\' AND is_active=1 AND is_banned=0 AND (full_name LIKE ? OR username LIKE ? OR occupation LIKE ? OR bio LIKE ?) ORDER BY full_name LIMIT ' . $cap);
        $stmt->execute([$like, $like, $like, $like]);
        foreach ($stmt->fetchAll() as $row) $items[] = ['id' => (int)$row['id'], 'type' => 'member', 'title' => (string)$row['full_name'], 'excerpt' => apiExcerpt((string)($row['bio'] ?? '')), 'image' => (string)($row['profile_photo'] ?? ''), 'meta' => (string)($row['occupation'] ?? ''), 'url' => '/member/view.php?id=' . (int)$row['id']];
    }
    return ['items' => $items];
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$route = trim((string)($_GET['route'] ?? ''), '/');
if ($route === '' && !empty($_SERVER['PATH_INFO'])) $route = trim((string)$_SERVER['PATH_INFO'], '/');
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

try {
    if ($route === 'health' && $method === 'GET') {
        db()->query('SELECT 1');
        $authTables = (int)db()->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('app_api_tokens','app_api_login_attempts')")->fetchColumn();
        apiOk([
            'service' => 'ATACJL API',
            'version' => '1.0.0',
            'status' => 'ok',
            'authentication_ready' => $authTables === 2,
        ]);
    }

    if ($route === 'auth/login' && $method === 'POST') {
        $input = apiInput();
        $rawIdentifier = trim((string)($input['identifier'] ?? ''));
        $identifier = function_exists('mb_strtolower') ? mb_strtolower($rawIdentifier, 'UTF-8') : strtolower($rawIdentifier);
        $password = (string)($input['password'] ?? '');
        $device = trim((string)($input['device_name'] ?? 'Mobile device'));
        if ($identifier === '' || $password === '') apiError(422, 'Enter your username/email and password.', 'validation_error');
        require_once dirname(__DIR__, 2) . '/includes/login-throttle.php';
        $delayMs = loginThrottleDelayMilliseconds($identifier);
        if ($delayMs > 0) usleep($delayMs * 1000);
        $stmt = db()->prepare('SELECT * FROM users WHERE email=? OR username=? LIMIT 1');
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, (string)$user['password_hash']) || !(int)$user['is_active'] || (int)$user['is_banned']) {
            recordFailedLoginAttempt($identifier);
            apiError(401, 'Invalid username/email or password, or the account is unavailable.', 'invalid_credentials');
        }
        clearLoginAttempts($identifier);
        if (isset($user['last_login'])) db()->prepare('UPDATE users SET last_login=NOW() WHERE id=?')->execute([(int)$user['id']]);
        $token = apiIssueToken($user, $device);
        apiOk(['token' => $token['token'], 'token_type' => $token['token_type'], 'expires_in' => $token['expires_in'], 'user' => apiPublicUser($user)]);
    }

    if ($route === 'auth/logout' && $method === 'POST') {
        $token = apiBearerToken();
        if ($token !== '') db()->prepare('DELETE FROM app_api_tokens WHERE token_hash=?')->execute([hash('sha256', $token)]);
        apiOk(['logged_out' => true]);
    }

    if ($route === 'me' && $method === 'GET') {
        $user = apiRequireUser();
        apiOk(['user' => apiPublicUser($user)]);
    }

    if ($route === 'home' && $method === 'GET') {
        $stats = [
            'members' => (int)db()->query("SELECT COUNT(*) FROM users WHERE role='member' AND is_active=1 AND is_banned=0")->fetchColumn(),
            'projects' => (int)db()->query('SELECT COUNT(*) FROM projects WHERE '.visibleSql('projects'))->fetchColumn(),
            'events' => (int)db()->query('SELECT COUNT(*) FROM events WHERE event_date>=CURDATE() AND is_published=1')->fetchColumn(),
            'news' => (int)db()->query('SELECT COUNT(*) FROM news WHERE '.visibleSql('news'))->fetchColumn(),
        ];
        [$page, $perPage, $offset] = [1, 3, 0];
        $_GET['per_page'] = '3';
        $projects = apiListProjects()['items'];
        $news = apiListNews()['items'];
        $events = apiListEvents()['items'];
        $settingsStmt = db()->prepare('SELECT setting_key,setting_value FROM site_settings WHERE setting_key IN (?,?)');
        $settingsStmt->execute(['home_welcome', 'home_intro']);
        $homeSettings = [];
        foreach ($settingsStmt->fetchAll() as $setting) $homeSettings[(string)$setting['setting_key']] = (string)$setting['setting_value'];
        apiOk([
            'stats' => $stats,
            'projects' => $projects,
            'news' => $news,
            'events' => $events,
            'site_name' => APP_NAME,
            'home_welcome' => $homeSettings['home_welcome'] ?? '',
            'home_intro' => $homeSettings['home_intro'] ?? '',
        ]);
    }

    if ($route === 'projects' && $method === 'GET') apiOk(apiListProjects());
    if ($route === 'news' && $method === 'GET') apiOk(apiListNews());
    if ($route === 'events' && $method === 'GET') apiOk(apiListEvents());
    if ($route === 'gallery' && $method === 'GET') apiOk(apiListGallery());

    if (preg_match('#^(projects|news|events|gallery)/(\d+)$#', $route, $match) && $method === 'GET') {
        apiOk(['item' => apiGetContent($match[1], (int)$match[2])]);
    }

    if ($route === 'search' && $method === 'GET') {
        $query = trim((string)($_GET['q'] ?? ''));
        $type = (string)($_GET['type'] ?? 'all');
        apiOk(apiSearch($query, $type));
    }

    if (preg_match('#^members/(\d+)$#', $route, $memberMatch) && $method === 'GET') {
        apiRequireMember();
        $stmt = db()->prepare("SELECT id,full_name,occupation,bio,profile_photo,created_at FROM users WHERE id=? AND role='member' AND is_active=1 AND is_banned=0 LIMIT 1");
        $stmt->execute([(int)$memberMatch[1]]);
        $member = $stmt->fetch();
        if (!$member) apiError(404, 'Member not found.', 'not_found');
        apiOk(['item' => ['id' => (int)$member['id'], 'type' => 'member', 'title' => (string)$member['full_name'], 'occupation' => (string)($member['occupation'] ?? ''), 'description' => (string)($member['bio'] ?? ''), 'body' => (string)($member['bio'] ?? ''), 'image' => (string)($member['profile_photo'] ?? ''), 'created_at' => (string)$member['created_at']]]);
    }

    if ($route === 'members' && $method === 'GET') {
        apiRequireMember();
        [$page, $perPage, $offset] = apiPageParams();
        $query = trim((string)($_GET['q'] ?? ''));
        $like = '%' . $query . '%';
        $stmt = db()->prepare('SELECT id,full_name,occupation,bio,profile_photo,created_at FROM users WHERE role=\'member\' AND is_active=1 AND is_banned=0 AND (?=\'%%\' OR full_name LIKE ? OR occupation LIKE ? OR bio LIKE ?) ORDER BY full_name ASC LIMIT ? OFFSET ?');
        $stmt->bindValue(1, $query === '' ? '%%' : $like, PDO::PARAM_STR);
        $stmt->bindValue(2, $like, PDO::PARAM_STR);
        $stmt->bindValue(3, $like, PDO::PARAM_STR);
        $stmt->bindValue(4, $like, PDO::PARAM_STR);
        $stmt->bindValue(5, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(6, $offset, PDO::PARAM_INT);
        $stmt->execute();
        apiOk(['items' => array_map(static fn(array $row): array => ['id' => (int)$row['id'], 'full_name' => $row['full_name'], 'occupation' => $row['occupation'], 'bio' => $row['bio'], 'profile_photo' => $row['profile_photo']], $stmt->fetchAll()), 'page' => $page, 'per_page' => $perPage]);
    }

    if ($route === 'member/dashboard' && $method === 'GET') {
        $user = apiRequireMember();
        $id = (int)$user['id'];
        $stmt = db()->prepare("SELECT COUNT(*) FROM participation_claims WHERE member_id=? AND status='verified'");
        $stmt->execute([$id]); $verified = (int)$stmt->fetchColumn();
        $stmt = db()->prepare("SELECT COUNT(*) FROM participation_claims WHERE member_id=? AND status='pending'");
        $stmt->execute([$id]); $pending = (int)$stmt->fetchColumn();
        $stmt = db()->prepare('SELECT COUNT(*) FROM event_rsvps WHERE user_id=?');
        $stmt->execute([$id]); $rsvps = (int)$stmt->fetchColumn();
        $stmt = db()->prepare("SELECT e.id,e.title_en,e.event_date,e.event_time,e.location FROM event_rsvps r JOIN events e ON e.id=r.event_id WHERE r.user_id=? AND e.event_date>=CURDATE() ORDER BY e.event_date ASC LIMIT 5");
        $stmt->execute([$id]);
        apiOk(['stats' => ['verified_participation' => $verified, 'pending_claims' => $pending, 'event_registrations' => $rsvps], 'upcoming_events' => $stmt->fetchAll(), 'user' => apiPublicUser($user)]);
    }

    apiError(404, 'Endpoint not found.', 'not_found');
} catch (Throwable $error) {
    error_log('[ATACJL mobile API] ' . $error);
    apiError(500, 'The service could not complete this request. Please try again later.', 'server_error');
}
