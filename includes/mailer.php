<?php
declare(strict_types=1);

/**
 * Minimal, dependency-free mailer for shared hosting.
 *
 * - If MAIL_HOST is set in .env it speaks SMTP directly (SSL on 465, or STARTTLS on 587).
 * - Otherwise it falls back to PHP's mail(), which many free hosts restrict.
 * Failures never break a page: sendMail() returns false and writes to the PHP error log.
 *
 * .env keys: MAIL_HOST, MAIL_PORT, MAIL_ENCRYPTION (ssl|tls|none), MAIL_USERNAME,
 *            MAIL_PASSWORD, MAIL_FROM, MAIL_FROM_NAME, ADMIN_NOTIFY_EMAIL
 */

function mailHeaderSafe(string $value): string
{
    return trim(str_replace(["\r", "\n", "\0"], ' ', $value));
}
function mailEncodeHeader(string $value): string
{
    $value = mailHeaderSafe($value);
    return preg_match('/[^\x20-\x7E]/', $value) ? '=?UTF-8?B?' . base64_encode($value) . '?=' : $value;
}

/** Remember the outcome of the last send so admins can see WHY email fails (free hosts hide error logs). */
function mailStatusFile(): string { return dirname(__DIR__) . '/storage/mail-status.json'; }
function mailRecord(bool $ok, string $detail = '', string $to = '', string $subject = ''): void
{
    mailLogWrite($ok, $detail, $to, $subject);
    try {
        $dir = dirname(mailStatusFile());
        if (!is_dir($dir) || !is_writable($dir)) return;
        @file_put_contents(mailStatusFile(), json_encode(['time' => date('Y-m-d H:i:s'), 'ok' => $ok, 'detail' => mb_substr($detail, 0, 400)], JSON_UNESCAPED_UNICODE), LOCK_EX);
    } catch (Throwable $e) { /* never break the page */ }
}
/** Delivery log (V18.9). Stores recipient, subject and outcome, never the message body (reset links stay private). */
function mailLogWrite(bool $ok, string $detail, string $to, string $subject): void
{
    try {
        if (!function_exists('db')) return;
        db()->prepare('INSERT INTO mail_log(recipient, subject, transport, status, detail) VALUES(?,?,?,?,?)')
            ->execute([mb_substr($to, 0, 190), mb_substr($subject, 0, 200), mailTransport(), $ok ? 'sent' : 'failed', mb_substr($detail, 0, 400)]);
    } catch (Throwable $e) { /* table may not exist yet: the status file still works */ }
}
function mailLastStatus(): ?array
{
    $raw = @file_get_contents(mailStatusFile());
    $data = $raw ? json_decode($raw, true) : null;
    return is_array($data) ? $data : null;
}
/** Plain-language advice for the most common failures. */
function mailHint(string $detail): string
{
    $d = strtolower($detail);
    return match (true) {
        str_contains($d, '535') || str_contains($d, 'username and password not accepted') || str_contains($d, 'authentication') => 'The server rejected the login. For Gmail use an “App password” (16 letters, no spaces) — not your normal password — and put your full Gmail address in MAIL_USERNAME.',
        str_contains($d, '534') || str_contains($d, 'application-specific') => 'Gmail requires an App password. Turn on 2-Step Verification in your Google account, then create an App password.',
        str_contains($d, 'could not connect') || str_contains($d, 'connection') || str_contains($d, 'timed out') => 'The website could not reach the mail server. Check MAIL_HOST and MAIL_PORT (Gmail: smtp.gmail.com, port 587 with MAIL_ENCRYPTION=tls, or port 465 with ssl). Port 25 is blocked on free hosting.',
        str_contains($d, 'starttls') => 'Secure connection failed. Try MAIL_PORT=465 with MAIL_ENCRYPTION=ssl.',
        str_contains($d, 'mail() ') || str_contains($d, 'php mail') => 'Free hosts (including InfinityFree) block PHP mail(). Configure SMTP in .env (MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD).',
        str_contains($d, 'rejected') || str_contains($d, '550') || str_contains($d, '553') => 'The mail server refused the message. Make sure MAIL_FROM is the same address as MAIL_USERNAME.',
        default => 'Check the MAIL_* values in .env, then press “Send a test email” again.',
    };
}

function mailTransport(): string
{
    return envv('MAIL_HOST') !== '' ? 'smtp' : 'mail';
}
function mailFromAddress(): string
{
    $from = envv('MAIL_FROM', envv('MAIL_USERNAME'));
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        $host = (string)parse_url(defined('APP_URL') ? APP_URL : '', PHP_URL_HOST);
        $from = 'no-reply@' . ($host !== '' ? preg_replace('/^www\./', '', $host) : 'localhost');
    }
    return $from;
}

/** @return resource|false */
function smtpConnect(string $host, int $port, string $encryption)
{
    $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    // MAIL_VERIFY_PEER=0 is only a diagnostic escape hatch for hosts whose CA bundle is broken.
    $verify = !in_array(strtolower(envv('MAIL_VERIFY_PEER', '1')), ['0', 'false', 'no'], true);
    $context = stream_context_create(['ssl' => ['verify_peer' => $verify, 'verify_peer_name' => $verify, 'allow_self_signed' => !$verify, 'SNI_enabled' => true, 'peer_name' => $host]]);
    $socket = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $context);
    if ($socket) stream_set_timeout($socket, 12);
    return $socket;
}
/** Read one (possibly multi-line) SMTP reply and return [code, text]. */
function smtpRead($socket): array
{
    $text = '';
    while (($line = fgets($socket, 1024)) !== false) {
        $text .= $line;
        if (strlen($line) < 4 || $line[3] !== '-') break;
    }
    return [(int)substr($text, 0, 3), trim($text)];
}
function smtpCommand($socket, string $command, array $okCodes): string
{
    fwrite($socket, $command . "\r\n");
    [$code, $text] = smtpRead($socket);
    // Never echo credentials: only well-known SMTP verbs are named in errors, anything else is the login exchange.
    $step = preg_match('/^(EHLO|HELO|STARTTLS|AUTH LOGIN|MAIL FROM|RCPT TO|DATA)\b/i', $command, $verb) ? strtoupper($verb[1]) : 'login (username/password)';
    if (!in_array($code, $okCodes, true)) throw new RuntimeException('SMTP error during ' . $step . ': ' . $text);
    return $text;
}

function mailBuildMessage(string $to, string $subject, string $body, ?string $replyTo): array
{
    $fromName = mailHeaderSafe(envv('MAIL_FROM_NAME', defined('APP_NAME') ? APP_NAME : 'ATACJL'));
    $headers = [
        'From: ' . mailEncodeHeader($fromName) . ' <' . mailFromAddress() . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        'X-Mailer: ATACJL',
    ];
    if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $headers[] = 'Reply-To: ' . mailHeaderSafe($replyTo);
    $encodedBody = chunk_split(base64_encode(str_replace(["\r\n", "\r"], "\n", $body)), 76, "\r\n");
    return [$headers, mailEncodeHeader($subject), $encodedBody];
}

function sendMail(string $to, string $subject, string $body, ?string $replyTo = null): bool
{
    $to = mailHeaderSafe($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    [$headers, $encodedSubject, $encodedBody] = mailBuildMessage($to, $subject, $body, $replyTo);

    try {
        if (mailTransport() === 'mail') {
            $ok = @mail($to, $encodedSubject, rtrim($encodedBody), implode("\r\n", $headers));
            if (!$ok) error_log('ATACJL mail(): the host refused or could not send mail. Configure SMTP (MAIL_HOST) in .env.');
            mailRecord((bool)$ok, $ok ? 'Sent with PHP mail() (may still be filtered by the host).' : 'PHP mail() was refused by the host. Configure SMTP in .env.', $to, $subject);
            return (bool)$ok;
        }

        $host = envv('MAIL_HOST');
        $encryption = strtolower(envv('MAIL_ENCRYPTION', 'tls'));
        $port = (int)envv('MAIL_PORT', $encryption === 'ssl' ? '465' : '587');
        $socket = smtpConnect($host, $port, $encryption);
        if (!$socket) throw new RuntimeException('Could not connect to ' . $host . ':' . $port);
        try {
            [$code, $text] = smtpRead($socket);
            if ($code !== 220) throw new RuntimeException('SMTP greeting failed: ' . $text);
            $helo = preg_replace('/[^A-Za-z0-9.-]/', '', (string)parse_url(defined('APP_URL') ? APP_URL : '', PHP_URL_HOST)) ?: 'localhost';
            smtpCommand($socket, 'EHLO ' . $helo, [250]);
            if ($encryption === 'tls') {
                smtpCommand($socket, 'STARTTLS', [220]);
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('STARTTLS negotiation failed');
                smtpCommand($socket, 'EHLO ' . $helo, [250]);
            }
            $user = envv('MAIL_USERNAME');
            if ($user !== '') {
                smtpCommand($socket, 'AUTH LOGIN', [334]);
                smtpCommand($socket, base64_encode($user), [334]);
                smtpCommand($socket, base64_encode(envv('MAIL_PASSWORD')), [235]);
            }
            smtpCommand($socket, 'MAIL FROM:<' . mailFromAddress() . '>', [250]);
            smtpCommand($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
            smtpCommand($socket, 'DATA', [354]);
            $head = array_merge($headers, [
                'To: ' . $to,
                'Subject: ' . $encodedSubject,
                'Date: ' . date('r'),
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $helo . '>',
            ]);
            fwrite($socket, implode("\r\n", $head) . "\r\n\r\n" . $encodedBody . "\r\n.\r\n");
            [$code, $text] = smtpRead($socket);
            if ($code !== 250) throw new RuntimeException('Message rejected: ' . $text);
            @fwrite($socket, "QUIT\r\n");
            mailRecord(true, 'Accepted by ' . $host . '.', $to, $subject);
            return true;
        } finally {
            if (is_resource($socket)) fclose($socket);
        }
    } catch (Throwable $error) {
        error_log('ATACJL mail failed: ' . $error->getMessage());
        mailRecord(false, $error->getMessage(), $to, $subject);
        return false;
    }
}

/** Tell the administrators about a new submission. Silent when no address is configured. */
function notifyAdmin(string $subject, string $body, ?string $replyTo = null): void
{
    try {
        $target = envv('ADMIN_NOTIFY_EMAIL');
        if (!filter_var($target, FILTER_VALIDATE_EMAIL)) return;
        sendMail($target, '[ATACJL] ' . $subject, $body, $replyTo);
    } catch (Throwable $error) {
        error_log('ATACJL admin notification failed: ' . $error->getMessage());
    }
}

/** Create a single-use password-reset link (valid 60 minutes) for a user and return its URL. */
function createPasswordResetLink(int $userId): string
{
    $secret = bin2hex(random_bytes(32));
    db()->prepare('DELETE FROM password_reset_tokens WHERE user_id = ? OR expires_at < NOW()')->execute([$userId]);
    db()->prepare('INSERT INTO password_reset_tokens(user_id, token_hash, expires_at) VALUES(?, ?, DATE_ADD(NOW(), INTERVAL 60 MINUTE))')
        ->execute([$userId, hash('sha256', $secret)]);
    return APP_URL . '/reset-password?token=' . (int)db()->lastInsertId() . '.' . $secret;
}
