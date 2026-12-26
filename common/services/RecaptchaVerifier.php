<?php

namespace DevCarl\Common\Services;

use DevCarl\Common\Utils\UrlUtils;

class RecaptchaVerifier
{
    /**
     * Score under which a form is refused when the site sets none: the threshold Google suggests to start with.
     * 0.7, hard-coded before it became a setting, turned away real visitors.
     */
    public const DEFAULT_MIN_SCORE = '0.5';

    /**
     * Score under which a form is refused: the setting PMS_CAPTCHA_SCORE of Settings › General, or 0.5 when the
     * site has none, as a site installed before the setting has until its settings are saved, or a wrong one.
     * Every form of the core reads it here, through passes().
     */
    public static function minScore()
    {
        $setting = defined('PMS_CAPTCHA_SCORE') ? self::normalizeScore(PMS_CAPTCHA_SCORE) : '';
        return (float) ($setting !== '' ? $setting : self::DEFAULT_MIN_SCORE);
    }

    /**
     * A threshold as the settings keep it, "0.1" to "0.9", from what was typed ("0.5", "0,5", ".5", "0.50"),
     * or '' when it is not one decimal between 0.1 and 0.9.
     */
    public static function normalizeScore($value)
    {
        if (!is_scalar($value)) {
            return '';
        }
        $value = str_replace(',', '.', trim((string) $value));
        return preg_match('/^0?\.([1-9])0*$/', $value, $match) ? '0.' . $match[1] : '';
    }

    /**
     * Whether the answer of verify() lets a form through: a token accepted by Google, with a score of at least
     * minScore().
     */
    public static function passes($result)
    {
        return is_object($result)
            && !empty($result->success)
            && isset($result->score)
            && is_numeric($result->score)
            && (float) $result->score >= self::minScore();
    }

    /**
     * Verify a reCAPTCHA v3 token. The result has success and score; it also
     * has unreachable = true when Google could not be asked (no cURL, network
     * error, unexpected answer), so that a form whose loss costs more than a
     * robot (a booking) may let it through, while a refused token never is.
     */
    public static function verify($response, $remoteAddress = '', $expectedAction = 'homepage')
    {
        if (
            !defined('PMS_CAPTCHA_SKEY')
            || trim((string) PMS_CAPTCHA_SKEY) === ''
            || !is_string($response)
            || $response === ''
            || strlen($response) > 4096
        ) {
            return (object) ['success' => false, 'score' => 0.0];
        }

        $remoteAddress = filter_var($remoteAddress, FILTER_VALIDATE_IP)
            ? (string) $remoteAddress
            : '';

        $payload = http_build_query([
            'secret' => PMS_CAPTCHA_SKEY,
            'response' => $response,
            'remoteip' => (string) $remoteAddress
        ], '', '&', PHP_QUERY_RFC3986);

        if (!function_exists('curl_init')) {
            return (object) ['success' => false, 'score' => 0.0, 'unreachable' => true];
        }

        $curl = curl_init('https://www.google.com/recaptcha/api/siteverify');
        $options = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_USERAGENT => 'PandaoCMS-reCAPTCHA/1.0'
        ];
        if (defined('CURLOPT_PROTOCOLS') && defined('CURLPROTO_HTTPS')) {
            $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
        }
        curl_setopt_array($curl, $options);
        $rawResponse = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if (!is_string($rawResponse) || $status !== 200 || strlen($rawResponse) > 65536) {
            return (object) ['success' => false, 'score' => 0.0, 'unreachable' => true];
        }

        $decoded = json_decode($rawResponse);
        if (!is_object($decoded)) {
            return (object) ['success' => false, 'score' => 0.0, 'unreachable' => true];
        }
        $decoded->unreachable = false;

        if (!self::accepts($decoded, $expectedAction, self::expectedHostname(), time())) {
            $decoded->success = false;
            $decoded->score = 0.0;
        }

        return $decoded;
    }

    /**
     * Whether an answer of Google holds for this site: token accepted, score in range, expected action and
     * hostname. challenge_ts is when the page loaded reCAPTCHA, not when the form asked for its token: a
     * visitor who spends twenty minutes on a message sends a token whose challenge_ts is twenty minutes old.
     * Its age is therefore not checked (Google itself refuses a token used twice or asked more than two
     * minutes before); only a date in the future, which no real token has, is refused.
     */
    public static function accepts($decoded, $expectedAction, $expectedHostname, $now)
    {
        $expectedAction = is_string($expectedAction) ? trim($expectedAction) : '';
        $expectedHostname = is_string($expectedHostname) ? $expectedHostname : '';
        $score = isset($decoded->score) && is_numeric($decoded->score)
            ? (float) $decoded->score
            : 0.0;
        $verifiedHostname = strtolower(rtrim((string) ($decoded->hostname ?? ''), '.'));
        $challengeTime = isset($decoded->challenge_ts)
            ? strtotime((string) $decoded->challenge_ts)
            : false;

        return !empty($decoded->success)
            && $score >= 0.0
            && $score <= 1.0
            && ($expectedAction === '' || ($decoded->action ?? '') === $expectedAction)
            && ($expectedHostname === '' || hash_equals($expectedHostname, $verifiedHostname))
            && $challengeTime !== false
            && $challengeTime <= (int) $now + 60;
    }

    private static function expectedHostname()
    {
        if (!defined('PMS_CANONICAL_URL')) {
            return '';
        }

        $origin = UrlUtils::normalizeOrigin((string) PMS_CANONICAL_URL);
        $hostname = strtolower(rtrim((string) parse_url($origin, PHP_URL_HOST), '.'));
        if (
            $hostname === 'localhost'
            || filter_var($hostname, FILTER_VALIDATE_IP)
            || filter_var($hostname, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
        ) {
            return $hostname;
        }
        return '';
    }
}
