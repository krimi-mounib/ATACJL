<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/includes/auth.php';

$cases = [
    ['anonymous is not a member', null, ['member', 'admin'], false],
    ['regular user is not a member', ['role' => 'user'], ['member', 'admin'], false],
    ['member can view member profiles', ['role' => 'member'], ['member', 'admin'], true],
    ['admin can view member profiles', ['role' => 'admin'], ['member', 'admin'], true],
    ['member cannot access admin-only pages', ['role' => 'member'], ['admin'], false],
    ['admin can access admin-only pages', ['role' => 'admin'], ['admin'], true],
];
$failures = 0;
foreach ($cases as [$label, $user, $roles, $expected]) {
    $actual = userHasRole($user, ...$roles);
    $passed = $actual === $expected;
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    if (!$passed) $failures++;
}
echo count($cases) . ' authorization behavior checks, ' . $failures . ' failure(s).' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
