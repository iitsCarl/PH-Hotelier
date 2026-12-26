<?php

namespace DevCarl\Common\Services;

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Common\Utils\UrlUtils;

/**
 * Anti-robot check without a third party: a proof of work, on the principle of ALTCHA.
 *
 * A protected form carries a challenge signed by the site: the SHA-256 of a salt followed by a secret number. The
 * browser of the visitor finds the number by trying them in turn (common/js/form-pow.js, a fraction of a second,
 * from the moment the visitor starts to fill in the form) and sends it with the form. The site checks the
 * signature, the expiry and the hash, and takes each challenge once only. Nothing is asked of anyone else, no
 * cookie is set, the visitor has nothing to tick; a robot that does not run the scripts of the page is refused.
 *
 * Off unless the setting PMS_CAPTCHA_POW is 1. It works beside reCAPTCHA, which keeps its own keys.
 */
final class ProofOfWork
{
    public const FIELD = 'pms_pow';
    public const ALGORITHM = 'SHA-256';
    /** The highest secret number: 50 000 hashes on average, a few hundredths of a second on a computer, a few
     *  tenths at most on a phone. */
    public const MAX_NUMBER = 100000;
    /** How long a page keeps a challenge its form can be sent with. */
    public const LIFETIME = 86400;

    private static $scriptRendered = false;

    public static function enabled(): bool
    {
        return defined('PMS_CAPTCHA_POW') && trim((string) PMS_CAPTCHA_POW) === '1';
    }

    /**
     * A new challenge. $now and $number are for the tests.
     *
     * @return array{algorithm: string, challenge: string, maxnumber: int, salt: string, signature: string}
     */
    public static function challenge(?int $now = null, ?int $number = null): array
    {
        $now = $now ?? time();
        $salt = bin2hex(random_bytes(12)) . '?expires=' . ($now + self::LIFETIME);
        $number = $number ?? random_int(0, self::MAX_NUMBER);
        $challenge = hash('sha256', $salt . $number);

        return [
            'algorithm' => self::ALGORITHM,
            'challenge' => $challenge,
            'maxnumber' => self::MAX_NUMBER,
            'salt' => $salt,
            'signature' => hash_hmac('sha256', $challenge, self::key()),
        ];
    }

    /**
     * Whether a form may go on: always when the check is off; otherwise its answer must solve a challenge of this
     * site that has not expired and has not been used yet. A form refused here is shown again with a new one.
     */
    public static function passes($answer, ?int $now = null): bool
    {
        return !self::enabled() || self::verify($answer, $now);
    }

    /**
     * Checks an answer, as the browser sends it (base64 of the challenge as JSON, with the number found), and
     * spends its challenge.
     */
    public static function verify($answer, ?int $now = null): bool
    {
        $now = $now ?? time();
        if (!is_string($answer) || $answer === '' || strlen($answer) > 1024) {
            return false;
        }
        $data = json_decode((string) base64_decode($answer, true), true);
        if (!is_array($data)) {
            return false;
        }
        foreach (['algorithm', 'challenge', 'number', 'salt', 'signature'] as $key) {
            if (!isset($data[$key]) || !is_scalar($data[$key])) {
                return false;
            }
        }
        if ((string) $data['algorithm'] !== self::ALGORITHM) {
            return false;
        }
        $number = filter_var($data['number'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => self::MAX_NUMBER]]);
        $salt = (string) $data['salt'];
        if ($number === false || !preg_match('/^[0-9a-f]{24}\?expires=(\d{1,12})$/D', $salt, $match)) {
            return false;
        }
        // The expiry is part of the salt, so of the hash the site has signed: it cannot be pushed back.
        $expires = (int) $match[1];
        if ($expires <= $now || $expires > $now + self::LIFETIME) {
            return false;
        }
        $challenge = (string) $data['challenge'];
        if (
            !hash_equals(hash_hmac('sha256', $challenge, self::key()), (string) $data['signature'])
            || !hash_equals($challenge, hash('sha256', $salt . $number))
        ) {
            return false;
        }

        // Once only: a robot that has solved one challenge cannot send it again and again. Kept until it expires.
        return RateLimiter::hit('proof-of-work:' . $challenge, $expires - $now) === 1;
    }

    /**
     * The hidden field of a protected form, with its challenge, and the script that answers it, once per page.
     * '' when the check is off. To print inside the form.
     */
    public static function field(): string
    {
        if (!self::enabled()) {
            return '';
        }
        $json = (string) json_encode(self::challenge(), JSON_UNESCAPED_SLASHES);
        $html = '<input type="hidden" name="' . self::FIELD . '" value="" data-pms-pow="' . HtmlUtils::escape($json) . '">';
        if (!self::$scriptRendered) {
            self::$scriptRendered = true;
            $docbase = defined('DOCBASE') ? (string) DOCBASE : '/';
            $html .= '<script src="' . HtmlUtils::escape(UrlUtils::withTemplateAssetVersion($docbase . 'common/js/form-pow.js')) . '" defer></script>';
        }

        return $html;
    }

    /**
     * The key of the signatures: drawn from the configuration of the site, which never leaves the server, so that
     * a challenge of one site is worth nothing on another.
     */
    private static function key(): string
    {
        $parts = ['pandao-proof-of-work'];
        foreach (['PMS_DB_PASS', 'PMS_DB_USER', 'PMS_DB_NAME', 'PMS_DB_HOST'] as $constant) {
            $parts[] = defined($constant) ? (string) constant($constant) : '';
        }
        $parts[] = defined('SYSBASE') ? (string) SYSBASE : dirname(__DIR__, 2);

        return hash('sha256', implode("\n", $parts), true);
    }
}
