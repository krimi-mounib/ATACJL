<?php
declare(strict_types=1);

/**
 * Email address pre-check (V18.9).
 *
 * Runs BEFORE an account is created or an address is changed. It cannot prove that a mailbox exists
 * (only the confirmation link can: the person must click it), but it stops the common bad cases:
 *   - throwaway / disposable inboxes,
 *   - domains that do not exist or accept no mail (typos such as gmial.com),
 *   - obvious typos of popular providers, with a "Did you mean …?" suggestion.
 * If the server's DNS resolver is unavailable the check is skipped (never blocks real people).
 */

/** Known throwaway-mail domains. Add more with EXTRA_BLOCKED_EMAIL_DOMAINS="a.com,b.net" in .env. */
function emailDisposableDomains(): array
{
    $list = ['mailinator.com', 'guerrillamail.com', 'guerrillamail.net', 'guerrillamail.org', 'guerrillamailblock.com', 'sharklasers.com', 'grr.la',
        '10minutemail.com', '10minutemail.net', 'tempmail.com', 'temp-mail.org', 'temp-mail.io', 'tempail.com', 'tempinbox.com', 'tempr.email',
        'throwawaymail.com', 'yopmail.com', 'yopmail.fr', 'trashmail.com', 'trashmail.net', 'getnada.com', 'nada.email', 'maildrop.cc',
        'dispostable.com', 'fakeinbox.com', 'fakemail.net', 'mailnesia.com', 'mintemail.com', 'mytemp.email', 'emailondeck.com', 'moakt.com',
        'mohmal.com', 'burnermail.io', 'spamgourmet.com', 'mailcatch.com', 'mail.tm', 'discard.email', 'inboxkitten.com', 'tmpmail.org',
        'tmpmail.net', 'anonbox.net', 'spambox.us', 'trbvm.com'];
    $extra = (string)(getenv('EXTRA_BLOCKED_EMAIL_DOMAINS') ?: '');
    foreach (explode(',', $extra) as $domain) {
        $domain = strtolower(trim($domain));
        if ($domain !== '') $list[] = $domain;
    }
    return $list;
}

function emailDomainOf(string $email): string
{
    $at = strrpos($email, '@');
    return $at === false ? '' : strtolower(trim(substr($email, $at + 1), " .\t\n\r"));
}

function emailIsDisposable(string $domain): bool
{
    foreach (emailDisposableDomains() as $blocked) {
        if ($domain === $blocked || str_ends_with($domain, '.' . $blocked)) return true;
    }
    return false;
}

/** Closest popular provider within 2 edits ("gmial.com" -> "gmail.com"), or '' when none. */
function emailTypoSuggestion(string $domain): string
{
    $popular = ['gmail.com', 'googlemail.com', 'yahoo.com', 'yahoo.fr', 'hotmail.com', 'hotmail.fr', 'outlook.com', 'outlook.fr', 'live.com', 'live.fr',
        'icloud.com', 'msn.com', 'protonmail.com', 'proton.me', 'topnet.tn', 'planet.tn', 'gnet.tn', 'tunet.tn', 'orange.tn'];
    if ($domain === '' || in_array($domain, $popular, true)) return '';
    $best = '';
    $bestDistance = 3;
    foreach ($popular as $candidate) {
        $distance = levenshtein($domain, $candidate);
        if ($distance >= 1 && $distance < $bestDistance) { $best = $candidate; $bestDistance = $distance; }
    }
    return $best;
}

/** true = the domain has mail records, false = it has none, null = DNS is unavailable so we cannot tell. */
function emailDnsLookup(string $domain): ?bool
{
    if (!function_exists('checkdnsrr') || $domain === '') return null;
    static $resolverWorks = null;
    if ($resolverWorks === null) {
        $resolverWorks = (bool)(@checkdnsrr('gmail.com.', 'MX') || @checkdnsrr('google.com.', 'A'));
    }
    if (!$resolverWorks) return null;
    $ascii = function_exists('idn_to_ascii') ? (string)(@idn_to_ascii($domain) ?: $domain) : $domain;
    $name = rtrim($ascii, '.') . '.';
    if (@checkdnsrr($name, 'MX')) return true;
    if (@checkdnsrr($name, 'A') || @checkdnsrr($name, 'AAAA')) return true; // mail can be delivered to the host itself
    return false;
}

/**
 * @param callable|null $dns replaces emailDnsLookup (used by the tests)
 * @return array{ok:bool,reason:string,message:string,suggestion:string}
 */
function emailCheck(string $email, ?callable $dns = null): array
{
    $email = trim($email);
    $result = static fn (bool $ok, string $reason = '', string $message = '', string $suggestion = ''): array
        => ['ok' => $ok, 'reason' => $reason, 'message' => $message, 'suggestion' => $suggestion];

    if (!function_exists('emailIsDeliverable') || !emailIsDeliverable($email)) {
        return $result(false, 'invalid', 'Please enter a real email address that you can read (not an example or test address).');
    }
    $domain = emailDomainOf($email);
    if (emailIsDisposable($domain)) {
        return $result(false, 'disposable', 'Temporary or disposable email addresses cannot be used. Please use your own regular address.');
    }
    $hasMail = ($dns ?? 'emailDnsLookup')($domain);
    if ($hasMail === false) {
        $suggestion = emailTypoSuggestion($domain);
        if ($suggestion !== '') {
            $local = substr($email, 0, (int)strrpos($email, '@'));
            return $result(false, 'typo', 'We could not find a mail server for “' . $domain . '”. Did you mean ' . $local . '@' . $suggestion . '?', $local . '@' . $suggestion);
        }
        return $result(false, 'no_mail_server', 'The domain “' . $domain . '” does not appear to receive email. Please check the address for typos.');
    }
    return $result(true);
}
