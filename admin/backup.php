<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Method not allowed.'); }
verifyCsrf();
adminAudit('database_backup_download', 'database');
$pdo = db();
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_NUM);
$filename = 'atacjl-database-' . date('Y-m-d-His') . '.sql';
header('Content-Type: application/sql; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Content-Transfer-Encoding: binary');
header('X-Content-Type-Options: nosniff');
@set_time_limit(0);
echo "-- ATACJL database backup\n-- Generated: " . date(DATE_ATOM) . "\n\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
$tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
    $safe = str_replace('`', '``', (string)$table);
    $create = $pdo->query('SHOW CREATE TABLE `' . $safe . '`')->fetch(PDO::FETCH_NUM);
    if (!$create || !isset($create[1])) continue;
    echo "\nDROP TABLE IF EXISTS `{$safe}`;\n" . $create[1] . ";\n";
    // Generated columns are recreated by the table definition and must not be inserted.
    $columnRows = $pdo->query('SHOW COLUMNS FROM `' . $safe . '`')->fetchAll(PDO::FETCH_ASSOC);
    $insertColumns = [];
    foreach ($columnRows as $column) {
        if (stripos((string)($column['Extra'] ?? ''), 'GENERATED') !== false) continue;
        $insertColumns[] = (string)$column['Field'];
    }
    if ($insertColumns) {
        $quotedColumns = array_map(static fn(string $column): string => '`' . str_replace('`', '``', $column) . '`', $insertColumns);
        $selectSql = 'SELECT ' . implode(', ', $quotedColumns) . ' FROM `' . $safe . '`';
        $stmt = $pdo->query($selectSql);
        $columnSql = implode(', ', $quotedColumns);
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $values = [];
            foreach ($row as $value) $values[] = $value === null ? 'NULL' : $pdo->quote((string)$value);
            echo 'INSERT INTO `' . $safe . '` (' . $columnSql . ') VALUES (' . implode(', ', $values) . ");\n";
        }
    }
    echo "\n";
}
echo "SET FOREIGN_KEY_CHECKS=1;\n";
exit;
