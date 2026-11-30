<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/includes/sqlsplit.php';
$checks = [];
$check = static function (string $label, bool $ok) use (&$checks): void { $checks[] = [$label, $ok]; };

$dump = "-- backup\nSET NAMES utf8mb4;\nDROP TABLE IF EXISTS `t`;\nCREATE TABLE `t` (`a` text);\n"
      . "INSERT INTO `t` (`a`) VALUES ('semi;colon and -- dashes');\nINSERT INTO `t` (`a`) VALUES ('it\\'s; fine');\nINSERT INTO `t` (`a`) VALUES ('it''s; also fine');\n";
$parts = sqlSplitStatements($dump);
$check('splitter finds 6 statements in a sample dump', count($parts) === 6);
$check('splitter keeps semicolons inside strings', str_contains($parts[3], 'semi;colon and -- dashes'));
$check('splitter honours backslash-escaped quotes', str_contains($parts[4], "it\\'s; fine"));
$check('splitter honours doubled quotes', str_contains($parts[5], "it''s; also fine"));
$check('splitter ignores comment lines', !str_contains($parts[0], 'backup'));

[$okSame] = restoreTargetIsSafe('atacjl_prod', 'atacjl_prod');
[$okProdLike] = restoreTargetIsSafe('atacjl_live', 'atacjl_prod');
[$okTest] = restoreTargetIsSafe('atacjl_restore_test', 'atacjl_prod');
[$okInject] = restoreTargetIsSafe('x`; DROP DATABASE y; --test', 'atacjl_prod');
[$okEmpty] = restoreTargetIsSafe('', 'atacjl_prod');
$check('restore refuses the production database', !$okSame);
$check('restore refuses names that do not look disposable', !$okProdLike);
$check('restore accepts a disposable name', $okTest);
$check('restore rejects unsafe characters in the target name', !$okInject);
$check('restore rejects an empty target', !$okEmpty);

$script = (string)file_get_contents(dirname(__DIR__) . '/scripts/restore-database.php');
$check('restore script is CLI-only', str_contains($script, "PHP_SAPI !== 'cli'"));
$check('restore script requires --confirm', str_contains($script, "--confirm"));

$failures = 0;
foreach ($checks as [$label, $ok]) { echo ($ok ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL; if (!$ok) $failures++; }
echo count($checks) . ' restore-guard checks, ' . $failures . ' failure(s).' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
