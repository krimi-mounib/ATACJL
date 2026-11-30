<?php
declare(strict_types=1);

/**
 * Additive schema alignment.
 *
 * The code expects a few tables/columns that older database exports do not contain.
 * Everything here only ADDS what is missing (CREATE TABLE IF NOT EXISTS / ADD COLUMN).
 * Nothing is dropped, renamed or rewritten, so existing content, likes and URLs are untouched.
 */

function schemaTableExists(PDO $pdo, string $table): bool
{
    $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $s->execute([$table]);
    return (int)$s->fetchColumn() > 0;
}
function schemaColumn(PDO $pdo, string $table, string $column): ?array
{
    $s = $pdo->prepare('SELECT column_default, is_nullable FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
    $s->execute([$table, $column]);
    $row = $s->fetch();
    return $row ?: null;
}

/** The list of repairs. Each item: label, a check callable, SQL statements to apply. */
function schemaItems(): array
{
    $now = 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP';
    $items = [];
    $tableItem = static function (string $table, string $label, string $ddl) use (&$items): void {
        $items[] = ['label' => $label, 'detail' => "table `$table`", 'sql' => [$ddl],
            'ok' => static fn(PDO $p): bool => schemaTableExists($p, $table)];
    };
    $columnItem = static function (string $table, string $column, string $label, array $sql) use (&$items): void {
        $items[] = ['label' => $label, 'detail' => "column `$table.$column`", 'sql' => $sql,
            'ok' => static fn(PDO $p): bool => !schemaTableExists($p, $table) || schemaColumn($p, $table, $column) !== null];
    };

    $tableItem('team', 'Team members (admin “Team” page)',
        "CREATE TABLE IF NOT EXISTS team (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(150) NOT NULL, role VARCHAR(100) NOT NULL, bio TEXT NULL,
          created_at $now, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX idx_team_name (full_name))
          ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $tableItem('volunteer_applications', 'Volunteer applications (public form + admin list)',
        "CREATE TABLE IF NOT EXISTS volunteer_applications (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(150) NOT NULL, email VARCHAR(190) NOT NULL,
          phone VARCHAR(40) NOT NULL, age INT NOT NULL, area_of_interest VARCHAR(120) NOT NULL, availability VARCHAR(120) NOT NULL, motivation TEXT NOT NULL,
          status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending', created_at $now, INDEX idx_volunteer_status_created (status, created_at))
          ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $tableItem('event_members', 'Event assignments (admin event management)',
        "CREATE TABLE IF NOT EXISTS event_members (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, event_id BIGINT UNSIGNED NOT NULL, member_id BIGINT UNSIGNED NOT NULL,
          assigned_by BIGINT UNSIGNED NULL, assigned_at $now, UNIQUE KEY uniq_event_member (event_id, member_id))
          ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $tokenTable = static fn(string $t): string => "CREATE TABLE IF NOT EXISTS $t (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT(11) NOT NULL, token_hash VARCHAR(255) NOT NULL,
          expires_at DATETIME NOT NULL, used_at DATETIME NULL DEFAULT NULL, created_at $now, INDEX idx_{$t}_user (user_id))
          ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $tableItem('email_verification_tokens', 'Email verification links', $tokenTable('email_verification_tokens'));
    $tableItem('password_reset_tokens', 'Password reset links', $tokenTable('password_reset_tokens'));

    $tableItem('mail_log', 'Email delivery log (admin “Email log” page)',
        "CREATE TABLE IF NOT EXISTS mail_log (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, recipient VARCHAR(190) NOT NULL, subject VARCHAR(200) NOT NULL DEFAULT '',
          transport VARCHAR(10) NOT NULL DEFAULT 'smtp', status ENUM('sent','failed') NOT NULL DEFAULT 'sent', detail VARCHAR(400) NOT NULL DEFAULT '',
          created_at $now, INDEX idx_mail_log_created (created_at), INDEX idx_mail_log_status (status, created_at))
          ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $columnItem('audit_logs', 'created_at', 'Activity log timestamps', ["ALTER TABLE audit_logs ADD COLUMN created_at DATETIME NULL DEFAULT NULL"]);
    $columnItem('contact_submissions', 'created_at', 'Contact inbox timestamps', [
        "ALTER TABLE contact_submissions ADD COLUMN created_at $now",
        "UPDATE contact_submissions SET created_at = submitted_at WHERE submitted_at IS NOT NULL",
    ]);
    $columnItem('events', 'created_at', 'Event creation date', ["ALTER TABLE events ADD COLUMN created_at $now"]);
    $columnItem('projects', 'created_at', 'Project creation date', ["ALTER TABLE projects ADD COLUMN created_at $now"]);
    $columnItem('projects', 'updated_at', 'Project update date', ["ALTER TABLE projects ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"]);

    // V18.7.0 content tools
    foreach (['news' => 'News', 'projects' => 'Projects', 'events' => 'Events'] as $t => $label) {
        $columnItem($t, 'summary', "$label: short summary", ["ALTER TABLE $t ADD COLUMN summary VARCHAR(400) NULL"]);
        $columnItem($t, 'meta_description', "$label: search-engine description", ["ALTER TABLE $t ADD COLUMN meta_description VARCHAR(200) NULL"]);
    }
    $columnItem('projects', 'is_published', 'Projects: draft / published switch', ['ALTER TABLE projects ADD COLUMN is_published TINYINT(1) NOT NULL DEFAULT 1']);
    $columnItem('projects', 'published_at', 'Projects: scheduled publication date', ['ALTER TABLE projects ADD COLUMN published_at DATETIME NULL DEFAULT NULL']);
    $columnItem('gallery_items', 'thumb_path', 'Gallery: thumbnail address', ['ALTER TABLE gallery_items ADD COLUMN thumb_path VARCHAR(1000) NULL']);

    $items[] = ['label' => 'Contact form saves without an IP value', 'detail' => 'column `contact_submissions.ip_address` default',
        'sql' => ["ALTER TABLE contact_submissions MODIFY ip_address VARCHAR(64) NOT NULL DEFAULT ''"],
        'ok' => static function (PDO $p): bool {
            if (!schemaTableExists($p, 'contact_submissions')) return true;
            $c = schemaColumn($p, 'contact_submissions', 'ip_address');
            return $c === null || strtoupper((string)$c['is_nullable']) === 'YES' || $c['column_default'] !== null;
        }];
    return $items;
}

/** @return array<int,array{label:string,detail:string,ok:bool}> */
function schemaStatus(PDO $pdo): array
{
    $out = [];
    foreach (schemaItems() as $item) {
        try { $ok = (bool)($item['ok'])($pdo); } catch (Throwable $e) { error_log('ATACJL schema check failed: ' . $e->getMessage()); $ok = false; }
        $out[] = ['label' => $item['label'], 'detail' => $item['detail'], 'ok' => $ok];
    }
    return $out;
}
function schemaIssueCount(PDO $pdo): int
{
    return count(array_filter(schemaStatus($pdo), static fn(array $i): bool => !$i['ok']));
}
/** Same answer, but information_schema is slow on shared hosting, so remember it for 10 minutes per session. */
function schemaIssueCountCached(PDO $pdo): int
{
    $cache = $_SESSION['schema_issue_cache'] ?? null;
    if (is_array($cache) && (time() - (int)$cache['at']) < 600) return (int)$cache['count'];
    $count = schemaIssueCount($pdo);
    $_SESSION['schema_issue_cache'] = ['at' => time(), 'count' => $count];
    return $count;
}
function schemaForgetCache(): void { unset($_SESSION['schema_issue_cache']); }

/** Switch the content tools on/off depending on whether every column they need exists. */
function schemaSyncContentFlag(PDO $pdo): bool
{
    $need = [['news','summary'],['news','meta_description'],['projects','summary'],['projects','meta_description'],['events','summary'],['events','meta_description'],['projects','is_published'],['projects','published_at'],['gallery_items','thumb_path']];
    $ready = true;
    foreach ($need as [$t, $c]) if (schemaColumn($pdo, $t, $c) === null) { $ready = false; break; }
    try {
        $pdo->prepare('INSERT INTO site_settings(setting_key, setting_value) VALUES(?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)')->execute(['content_tools_ready', $ready ? '1' : '0']);
    } catch (Throwable $e) { error_log('ATACJL could not store content_tools_ready: ' . $e->getMessage()); }
    return $ready;
}

/** Apply every missing item. Returns a log of "ok"/"failed" lines. */
function schemaRepair(PDO $pdo): array
{
    $log = [];
    foreach (schemaItems() as $item) {
        try { if ((bool)($item['ok'])($pdo)) continue; } catch (Throwable $e) { /* try to repair anyway */ }
        try {
            foreach ($item['sql'] as $sql) $pdo->exec($sql);   // DDL auto-commits; statements are additive and idempotent
            $log[] = ['ok' => true, 'text' => 'Added: ' . $item['detail']];
        } catch (Throwable $e) {
            error_log('ATACJL schema repair failed for ' . $item['detail'] . ': ' . $e->getMessage());
            $log[] = ['ok' => false, 'text' => 'Could not add ' . $item['detail'] . ' — ' . $e->getMessage()];
        }
    }
    schemaSyncContentFlag($pdo);
    return $log;
}
