<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$tests = [
 'authorization-smoke.php', 'security-smoke.php', 'english-only-smoke.php', 'workspace-admin-smoke.php',
 'email-onboarding-smoke.php', 'csp-smoke.php', 'mail-log-smoke.php', 'email-check-smoke.php', 'style-switch-smoke.php', 'workspace-cartoon-smoke.php', 'restore-guard-smoke.php',
];
$failures = 0;
foreach ($tests as $test) {
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/' . $test);
    passthru($command, $status);
    if ($status !== 0) $failures++;
}
$lintFiles = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) if ($file->isFile() && $file->getExtension() === 'php' && !str_contains($file->getPathname(), DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR)) $lintFiles[] = $file->getPathname();
foreach ($lintFiles as $file) { exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file), $out, $status); if ($status !== 0) { echo "[FAIL] PHP lint: {$file}\n"; $failures++; } }
echo count($tests) . ' smoke suites and ' . count($lintFiles) . ' PHP syntax checks; ' . $failures . ' failure(s).' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
