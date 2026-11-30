<?php
declare(strict_types=1);

/**
 * Split an SQL dump into single statements.
 * Understands quoted strings (backslash escapes and doubled quotes), `identifiers`, line comments and block comments.
 * Used by scripts/restore-database.php to replay backups made by admin/backup.php.
 *
 * @return string[]
 */
function sqlSplitStatements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $length = strlen($sql);
    $quote = '';
    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        $next = $i + 1 < $length ? $sql[$i + 1] : '';
        if ($quote !== '') {
            $buffer .= $char;
            if ($char === '\\' && $quote !== '`' && $i + 1 < $length) { $buffer .= $next; $i++; continue; }
            if ($char === $quote) {
                if ($next === $quote) { $buffer .= $next; $i++; continue; }   // doubled quote stays inside the string
                $quote = '';
            }
            continue;
        }
        if ($char === "'" || $char === '"' || $char === '`') { $quote = $char; $buffer .= $char; continue; }
        if ($char === '-' && $next === '-' && ($i + 2 >= $length || $sql[$i + 2] === ' ' || $sql[$i + 2] === "\n" || $sql[$i + 2] === "\t")) {
            $end = strpos($sql, "\n", $i);
            $i = $end === false ? $length : $end;          // skip the comment, keep the newline
            $buffer .= "\n";
            continue;
        }
        if ($char === '/' && $next === '*') {
            $end = strpos($sql, '*/', $i + 2);
            $i = $end === false ? $length : $end + 1;
            continue;
        }
        if ($char === ';') {
            $statement = trim($buffer);
            if ($statement !== '') $statements[] = $statement;
            $buffer = '';
            continue;
        }
        $buffer .= $char;
    }
    $tail = trim($buffer);
    if ($tail !== '') $statements[] = $tail;
    return $statements;
}

/** A restore target must look disposable and must never be the production database. */
function restoreTargetIsSafe(string $target, string $production): array
{
    if ($target === '') return [false, 'No target database name was given.'];
    if (strcasecmp($target, $production) === 0) return [false, 'The target is the production database (DB_NAME). Refusing to continue.'];
    if (!preg_match('/^[A-Za-z0-9_]+$/', $target)) return [false, 'The target database name may only contain letters, digits and underscores.'];
    if (!preg_match('/(test|tmp|temp|restore|scratch|disposable|sandbox)/i', $target)) return [false, 'The target name must contain one of: test, tmp, temp, restore, scratch, disposable, sandbox.'];
    return [true, 'ok'];
}
