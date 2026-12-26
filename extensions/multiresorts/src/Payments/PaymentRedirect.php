<?php

namespace DevCarl\Extensions\Multiresorts\Payments;

/**
 * Way to the payment page of a provider (Stripe, PayPal, PayHere) after a form.
 *
 * The policy of DevCarl CMS (form-action 'self') also covers the redirects of
 * a form: a POST answered by a redirect to another site is blocked by the
 * browser, and the guest stays on the page with a booking waiting for its
 * payment. The POST therefore redirects to the booking page of the site,
 * which sends the guest on to the provider with a plain navigation. The
 * address of the provider is kept in the session, for that booking and for a
 * few minutes, and used once: going back from the provider shows the booking.
 *
 * A provider that takes its payments as a form (PayHere) is reached by a form
 * of the booking page, sent by itself, with the fields kept beside its
 * address; the policy of that one page then names the provider (formPolicy()).
 *
 * In a frame (the live preview of a marketplace), the forms stay in the frame,
 * whose session the whole window does not share, and the page of the provider,
 * which refuses to be framed, opens in the whole window with a click.
 */
final class PaymentRedirect
{
    public const SESSION_KEY = 'mr_payment_redirect';
    /** Seconds the address of the provider stays usable. */
    public const TTL = 600;
    /** Fields of a form sent to a provider, at most. */
    private const MAX_FIELDS = 40;

    /**
     * Address of a payment page given by a provider, or null when it must not
     * be followed (not https, control characters that would split a header).
     */
    public static function safeUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 2048 || preg_match('/[\x00-\x20\x7F]/', $url) === 1
            || preg_match('~^https://[a-z0-9.-]+(?::\d+)?(?:[/?#]|$)~i', $url) !== 1 || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return $url;
    }

    /**
     * Fields of the form a provider takes its payments with: names and values
     * as short texts, or none when they are not.
     *
     * @param mixed $fields
     * @return array<string,string>
     */
    public static function safeFields($fields): array
    {
        if (!is_array($fields) || count($fields) > self::MAX_FIELDS) {
            return [];
        }
        $safe = [];
        foreach ($fields as $name => $value) {
            if (!is_string($name) || preg_match('/^[a-z][a-z0-9_]{0,40}$/', $name) !== 1 || !is_scalar($value) || strlen((string) $value) > 2048) {
                return [];
            }
            $safe[$name] = (string) $value;
        }

        return $safe;
    }

    /**
     * @param array<string,mixed> $session
     * @param array<string,string> $fields Fields of the form sent to the provider, none for a plain navigation.
     */
    public static function remember(array &$session, string $reference, string $method, string $url, int $now, array $fields = []): bool
    {
        $url = self::safeUrl($url);
        if ($url === null || self::safeFields($fields) !== $fields) {
            return false;
        }
        $session[self::SESSION_KEY] = ['reference' => $reference, 'method' => $method, 'url' => $url, 'fields' => $fields, 'at' => $now];

        return true;
    }

    /**
     * The address kept for a booking, once.
     *
     * @param array<string,mixed> $session
     * @return array{method:string,url:string,fields:array<string,string>}|null
     */
    public static function take(array &$session, string $reference, int $now): ?array
    {
        $kept = $session[self::SESSION_KEY] ?? null;
        unset($session[self::SESSION_KEY]);
        if (!is_array($kept) || ($kept['reference'] ?? null) !== $reference || $now - (int) ($kept['at'] ?? 0) > self::TTL) {
            return null;
        }
        $url = self::safeUrl((string) ($kept['url'] ?? ''));

        return $url !== null ? ['method' => (string) ($kept['method'] ?? ''), 'url' => $url, 'fields' => self::safeFields($kept['fields'] ?? [])] : null;
    }

    /**
     * Whether the page is asked for by a frame (Sec-Fetch-Dest), where Stripe
     * and PayPal refuse to open: a frame may only send the whole window to
     * another site on a click of the guest.
     *
     * @param array<string,mixed> $server
     */
    public static function framed(array $server): bool
    {
        return in_array(strtolower((string) ($server['HTTP_SEC_FETCH_DEST'] ?? '')), ['iframe', 'frame'], true);
    }

    /**
     * The security policy of a page (value of Content-Security-Policy) whose
     * form is sent to a provider: its form-action also names the site of the
     * provider, and nothing else changes. Null when the policy restricts no
     * form, or when the address is not one to follow.
     */
    public static function formPolicy(string $policy, string $url): ?string
    {
        $url = self::safeUrl($url);
        if ($url === null || preg_match('~^https://[a-z0-9.-]+(?::\d+)?~i', $url, $origin) !== 1) {
            return null;
        }
        $origin = strtolower($origin[0]);
        $found = false;
        $directives = [];
        foreach (explode(';', $policy) as $directive) {
            $directive = trim($directive);
            if ($directive === '') {
                continue;
            }
            if (preg_match('/^form-action(\s|$)/i', $directive) === 1) {
                $found = true;
                if (!in_array($origin, preg_split('/\s+/', strtolower($directive)) ?: [], true)) {
                    $directive .= ' ' . $origin;
                }
            }
            $directives[] = $directive;
        }

        return $found ? implode('; ', $directives) : null;
    }
}
