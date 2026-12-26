<?php

namespace DevCarl\Extensions\Multiresorts\Controllers;

use DevCarl\Common\Services\Csrf;
use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Common\Utils\UrlUtils;
use DevCarl\Extensions\Multiresorts\Currency\CountryCurrency;
use DevCarl\Extensions\Multiresorts\Currency\ExchangeRateStore;
use DevCarl\Extensions\Multiresorts\Pricing\Stay;
use DevCarl\Extensions\Multiresorts\Settings;
use DevCarl\Extensions\Multiresorts\ViewHelper;

/**
 * Prices in the currency of the visitor's country, on a first visit
 * (setting "currency_by_country"). The first page of a visit carries a small
 * script, which sends the time zone of the browser once (XHR mr_currency);
 * the country found (CountryCurrency) gives its currency, chosen for the
 * visit as the currency menu of DevCarl CMS chooses one, when the site offers
 * it and has its rate. The page is shown again when it showed prices. A
 * currency the visitor chose is never replaced, robots are left in the main
 * currency, and guests always pay in it.
 */
final class CurrencyGuess
{
    public const NAME = 'mr_currency';
    /** Set once the guess is made: once per visit. */
    public const SESSION_KEY = 'mr_currency_guessed';
    /** Robots, previews and audits: they keep the main currency, the one search engines index. */
    private const ROBOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|embedly|lighthouse|pagespeed|headless|curl|wget|python|java\/|go-http|okhttp|monitor/i';

    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * Whether the visit still waits for its guess: the setting is on, the
     * site lets visitors choose a currency, nothing was chosen or guessed yet,
     * and the visitor is not a robot.
     *
     * @param array<string,mixed> $session
     * @param array<string,mixed> $server
     */
    public static function wanted(array $session, array $server, bool $setting, bool $selector): bool
    {
        $agent = (string) ($server['HTTP_USER_AGENT'] ?? '');

        return $setting && $selector && empty($session[self::SESSION_KEY]) && !isset($session['currency'])
            && $agent !== '' && preg_match(self::ROBOTS, $agent) !== 1;
    }

    /**
     * front.footer action: the script of the guess, on the first page of a visit.
     */
    public function footer($siteContext): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE || !self::wanted($_SESSION, $_SERVER, self::enabled($this->db), self::selector())) {
            return;
        }
        echo '<script src="' . HtmlUtils::escape(UrlUtils::extensionAsset('multiresorts', 'js/currency.js')) . '" defer'
            . ' data-url="' . HtmlUtils::escape(rtrim(DOCBASE, '/') . '/' . (PMS_LANG_ENABLED ? PMS_LANG_TAG . '/' : '') . 'xhr/action/' . self::NAME) . '"'
            . ' data-csrf="' . HtmlUtils::escape((string) Csrf::generateToken()) . '"'
            . ' data-reload="' . (ViewHelper::pricesShown() ? '1' : '0') . '"></script>' . "\n";
    }

    /**
     * XHR mr_currency: the time zone of the browser; the currency of the
     * visit, once. Answers {"changed": bool}.
     */
    public function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode((string) file_get_contents('php://input', false, null, 0, 2048), true);
        $timeZone = is_array($input) && is_string($input['time_zone'] ?? null) ? $input['time_zone'] : '';
        if (!self::wanted($_SESSION, $_SERVER, self::enabled($this->db), self::selector())) {
            echo json_encode(['changed' => false]);
            return;
        }
        $_SESSION[self::SESSION_KEY] = true;

        $main = defined('PMS_DEFAULT_CURRENCY_CODE') ? strtoupper((string) PMS_DEFAULT_CURRENCY_CODE) : '';
        $store = new ExchangeRateStore($this->db);
        $today = Stay::today();
        $currency = CountryCurrency::choose(
            CountryCurrency::country($_SERVER, $timeZone),
            array_column($store->currencies(), 'code'),
            $main,
            static function (string $code) use ($store, $main, $today): bool {
                return $store->rate($main, $code, $today) !== null;
            }
        );
        $shown = defined('PMS_CURRENCY_CODE') ? strtoupper((string) PMS_CURRENCY_CODE) : $main;
        if ($currency === null || $currency === $shown) {
            echo json_encode(['changed' => false]);
            return;
        }
        // As the currency menu of DevCarl CMS keeps a choice: the code alone, checked again on each request.
        $_SESSION['currency'] = ['code' => $currency, 'by' => 'country'];
        echo json_encode(['changed' => true, 'currency' => $currency]);
    }

    private static function enabled($db): bool
    {
        return !empty(Settings::values($db)['currency_by_country']);
    }

    /**
     * Whether the site lets its visitors choose a currency (Settings of DevCarl CMS).
     */
    private static function selector(): bool
    {
        return defined('PMS_CURRENCY_ENABLED') && (int) PMS_CURRENCY_ENABLED === 1;
    }
}
