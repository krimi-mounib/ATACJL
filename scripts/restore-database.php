<?php
declare(strict_types=1);
/**
 * Restore-test tool (V18.9.0). Command line only.
 *
 * Replays a backup produced by admin/backup.php into a SEPARATE, DISPOSABLE database and reports
 * which tables were restored and whether row counts match the live database. It never writes to
 * the production database.
 *
 *   php scripts/restore-database.php --file=atacjl-database-2026-11-10-120000.sql --target=atacjl_restore_test --confirm
 *   add --compare to also compare row counts with the live database (read-only SELECT COUNT queries).
 *
 * Create the empty target database first (same MySQL user as DB_USER must have access to it).
 * The backup contains DROP TABLE IF EXISTS statements, which is why the target must look disposable.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/sqlsplit.php';

$options = getopt('', ['file:', 'target:', 'confirm', 'compare']);
$file = (string)($options['file'] ?? '');
$target = (string)($options['target'] ?? '');
$production = requiredEnv('DB_NAME');

[$safe, $why] = restoreTargetIsSafe($target, $production);
if (!$safe) { fwrite(STDERR, "[REFUSED] $why\n"); exit(2); }
if ($file === '' || !is_file($file) || !is_readable($file)) { fwrite(STDERR, "[ERROR] Backup file not found: --file=...\n"); exit(2); }
if (!isset($options['confirm'])) { fwrite(STDERR, "[REFUSED] Add --confirm to restore '$file' into '$target' (existing tables there will be dropped).\n"); exit(2); }

$connect = static function (string $database): PDO {
    $dsn = 'mysql:host=' . requiredEnv('DB_HOST') . ';port=' . envv('DB_PORT', '3306') . ';dbname=' . $database . ';charset=utf8mb4';
    return new PDO($dsn, requiredEnv('DB_USER'), requiredEnv('DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
};

$sql = (string)file_get_contents($file);
$statements = sqlSplitStatements($sql);
$expectedTables = [];
foreach ($statements as $statement) {
    if (preg_match('/^CREATE TABLE `([^`]+)`/i', $statement, $m)) $expectedTables[] = $m[1];
}
if (!$expectedTables) { fwrite(STDERR, "[ERROR] The file contains no CREATE TABLE statements; it does not look like an ATACJL backup.\n"); exit(2); }

$pdo = $connect($target);
$done = 0; $failed = 0;
foreach ($statements as $statement) {
    try { $pdo->exec($statement); $done++; }
    catch (Throwable $error) { $failed++; fwrite(STDERR, '[FAIL] ' . mb_strimwidth($statement, 0, 90, '…', 'UTF-8') . ' — ' . $error->getMessage() . "\n"); }
}
echo "Executed $done statement(s), $failed failure(s) in '$target'.\n";

$restored = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
$restored = array_map('strval', $restored);
$missing = array_values(array_diff($expectedTables, $restored));
echo count($restored) . ' table(s) present; ' . count($expectedTables) . " expected from the backup.\n";
foreach ($missing as $table) echo "[MISSING] $table\n";

$mismatches = 0;
if (isset($options['compare'])) {
    $live = $connect($production);
    foreach ($expectedTables as $table) {
        $quoted = '`' . str_replace('`', '``', $table) . '`';
        try {
            $a = (int)$live->query("SELECT COUNT(*) FROM $quoted")->fetchColumn();
            $b = (int)$pdo->query("SELECT COUNT(*) FROM $quoted")->fetchColumn();
        } catch (Throwable $error) { echo "[SKIP] $table: " . $error->getMessage() . "\n"; continue; }
        // Rows can legitimately be added to the live site after the backup was taken: only report differences.
        if ($a !== $b) { $mismatches++; echo "[DIFF] $table: live=$a restored=$b\n"; }
    }
    echo $mismatches === 0 ? "Row counts match the live database.\n" : "$mismatches table(s) differ (expected if the site changed after the backup).\n";
}

$ok = $failed === 0 && !$missing;
echo $ok ? "RESULT: the backup restored cleanly into '$target'.\n" : "RESULT: the restore had problems. Do not rely on this backup until they are explained.\n";
exit($ok ? 0 : 1);
