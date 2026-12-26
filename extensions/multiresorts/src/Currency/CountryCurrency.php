<?php

namespace DevCarl\Extensions\Multiresorts\Currency;

/**
 * The currency of a visitor's country, to show the prices in it on a first
 * visit. The country comes from what the host knows of the address of the
 * visitor (a geolocation header, Cloudflare's for one), else from the time
 * zone of the browser, else from the region of its language: no service is
 * called, and nothing is kept but the currency chosen.
 *
 * Pure: shared with Pandao Booking.
 */
final class CountryCurrency
{
    /** Headers a host or a proxy sets with the country of the address of the visitor. */
    private const HEADERS = ['HTTP_CF_IPCOUNTRY', 'HTTP_CLOUDFRONT_VIEWER_COUNTRY', 'HTTP_X_APPENGINE_COUNTRY', 'GEOIP_COUNTRY_CODE', 'HTTP_X_COUNTRY_CODE'];

    /** Currency of each country (ISO 4217 and ISO 3166-1), the one prices are given in there. */
    private const COUNTRIES = [
        'AED' => 'AE', 'AFN' => 'AF', 'ALL' => 'AL', 'AMD' => 'AM', 'AOA' => 'AO', 'ARS' => 'AR',
        'AUD' => 'AU CC CX HM KI NF NR TV', 'AWG' => 'AW', 'AZN' => 'AZ', 'BAM' => 'BA', 'BBD' => 'BB', 'BDT' => 'BD',
        'BHD' => 'BH', 'BIF' => 'BI', 'BMD' => 'BM', 'BND' => 'BN', 'BOB' => 'BO', 'BRL' => 'BR', 'BSD' => 'BS',
        'BTN' => 'BT', 'BWP' => 'BW', 'BYN' => 'BY', 'BZD' => 'BZ', 'CAD' => 'CA', 'CDF' => 'CD', 'CHF' => 'CH LI',
        'CLP' => 'CL', 'CNY' => 'CN', 'COP' => 'CO', 'CRC' => 'CR', 'CUP' => 'CU', 'CVE' => 'CV', 'CZK' => 'CZ',
        'DJF' => 'DJ', 'DKK' => 'DK FO GL', 'DOP' => 'DO', 'DZD' => 'DZ', 'EGP' => 'EG', 'ERN' => 'ER', 'ETB' => 'ET',
        'EUR' => 'AD AT AX BE BG BL CY DE EE ES FI FR GF GP GR HR IE IT LT LU LV MC ME MF MQ MT NL PM PT RE SI SK SM TF VA XK YT',
        'FJD' => 'FJ', 'FKP' => 'FK', 'GBP' => 'GB GG IM JE', 'GEL' => 'GE', 'GHS' => 'GH', 'GIP' => 'GI', 'GMD' => 'GM',
        'GNF' => 'GN', 'GTQ' => 'GT', 'GYD' => 'GY', 'HKD' => 'HK', 'HNL' => 'HN', 'HTG' => 'HT', 'HUF' => 'HU',
        'IDR' => 'ID', 'ILS' => 'IL PS', 'INR' => 'IN', 'IQD' => 'IQ', 'IRR' => 'IR', 'ISK' => 'IS', 'JMD' => 'JM',
        'JOD' => 'JO', 'JPY' => 'JP', 'KES' => 'KE', 'KGS' => 'KG', 'KHR' => 'KH', 'KMF' => 'KM', 'KPW' => 'KP',
        'KRW' => 'KR', 'KWD' => 'KW', 'KYD' => 'KY', 'KZT' => 'KZ', 'LAK' => 'LA', 'LBP' => 'LB', 'LKR' => 'LK',
        'LRD' => 'LR', 'LSL' => 'LS', 'LYD' => 'LY', 'MAD' => 'MA EH', 'MDL' => 'MD', 'MGA' => 'MG', 'MKD' => 'MK',
        'MMK' => 'MM', 'MNT' => 'MN', 'MOP' => 'MO', 'MRU' => 'MR', 'MUR' => 'MU', 'MVR' => 'MV', 'MWK' => 'MW',
        'MXN' => 'MX', 'MYR' => 'MY', 'MZN' => 'MZ', 'NAD' => 'NA', 'NGN' => 'NG', 'NIO' => 'NI', 'NOK' => 'BV NO SJ',
        'NPR' => 'NP', 'NZD' => 'CK NU NZ PN TK', 'OMR' => 'OM', 'PEN' => 'PE', 'PGK' => 'PG', 'PHP' => 'PH',
        'PKR' => 'PK', 'PLN' => 'PL', 'PYG' => 'PY', 'QAR' => 'QA', 'RON' => 'RO', 'RSD' => 'RS', 'RUB' => 'RU',
        'RWF' => 'RW', 'SAR' => 'SA', 'SBD' => 'SB', 'SCR' => 'SC', 'SDG' => 'SD', 'SEK' => 'SE', 'SGD' => 'SG',
        'SHP' => 'SH', 'SLE' => 'SL', 'SOS' => 'SO', 'SRD' => 'SR', 'SSP' => 'SS', 'STN' => 'ST', 'SYP' => 'SY',
        'SZL' => 'SZ', 'THB' => 'TH', 'TJS' => 'TJ', 'TMT' => 'TM', 'TND' => 'TN', 'TOP' => 'TO', 'TRY' => 'TR',
        'TTD' => 'TT', 'TWD' => 'TW', 'TZS' => 'TZ', 'UAH' => 'UA', 'UGX' => 'UG',
        'USD' => 'AS BQ EC FM GU IO MH MP PA PR PW SV TC TL UM US VG VI', 'UYU' => 'UY', 'UZS' => 'UZ', 'VES' => 'VE',
        'VND' => 'VN', 'VUV' => 'VU', 'WST' => 'WS', 'XAF' => 'CF CG CM GA GQ TD', 'XCD' => 'AG AI DM GD KN LC MS VC',
        'XCG' => 'CW SX', 'XOF' => 'BF BJ CI GW ML NE SN TG', 'XPF' => 'NC PF WF', 'YER' => 'YE', 'ZAR' => 'ZA',
        'ZMW' => 'ZM'
    ];

    /** @var array<string,string>|null Country => currency. */
    private static $byCountry;

    /**
     * The currency of a country (two letters), null when unknown.
     */
    public static function currencyOf(string $country): ?string
    {
        if (self::$byCountry === null) {
            self::$byCountry = [];
            foreach (self::COUNTRIES as $currency => $countries) {
                foreach (explode(' ', $countries) as $code) {
                    self::$byCountry[$code] = $currency;
                }
            }
        }

        return self::$byCountry[strtoupper(trim($country))] ?? null;
    }

    /**
     * The country of a visitor: the header of the host, else the time zone of
     * the browser, else the region of the first language that has one.
     *
     * @param array<string,mixed> $server $_SERVER.
     * @param string $timeZone Time zone of the browser (Intl), such as "Asia/Colombo".
     */
    public static function country(array $server, string $timeZone = ''): ?string
    {
        foreach (self::HEADERS as $header) {
            $value = strtoupper(trim((string) ($server[$header] ?? '')));
            // XX: unknown, T1: Tor, EU and AP: a continent, not a country.
            if (preg_match('/^[A-Z]{2}$/', $value) === 1 && !in_array($value, ['XX', 'T1', 'EU', 'AP', 'ZZ'], true)) {
                return $value;
            }
        }

        $fromZone = self::countryOfTimeZone($timeZone);
        if ($fromZone !== null) {
            return $fromZone;
        }

        return self::countryOfLanguage((string) ($server['HTTP_ACCEPT_LANGUAGE'] ?? ''));
    }

    /**
     * The country of a time zone of the tz database, null for UTC and the
     * like.
     */
    public static function countryOfTimeZone(string $timeZone): ?string
    {
        $timeZone = trim($timeZone);
        if ($timeZone === '' || strlen($timeZone) > 64 || preg_match('#^[A-Za-z]+(?:/[A-Za-z0-9_+\-]+){1,2}$#', $timeZone) !== 1) {
            return null;
        }
        try {
            $location = (new \DateTimeZone($timeZone))->getLocation();
        } catch (\Exception $exception) {
            return null;
        }
        $code = is_array($location) ? strtoupper((string) ($location['country_code'] ?? '')) : '';

        return preg_match('/^[A-Z]{2}$/', $code) === 1 ? $code : null;
    }

    /**
     * The region of the first language of an Accept-Language header that has
     * one ("si-LK,si;q=0.9,en;q=0.8" gives LK).
     */
    public static function countryOfLanguage(string $header): ?string
    {
        foreach (explode(',', substr($header, 0, 255)) as $part) {
            $tag = trim(explode(';', $part)[0]);
            if (preg_match('/^[a-z]{2,3}(?:-[A-Za-z]{4})?-([A-Za-z]{2})$/i', $tag, $match) === 1) {
                return strtoupper($match[1]);
            }
        }

        return null;
    }

    /**
     * The currency to show to a visitor of a country: its currency, when the
     * site offers it and can convert its prices into it; null otherwise
     * (the prices stay as they are).
     *
     * @param string[] $offered Currencies of the site.
     * @param callable(string):bool $converts Whether the site has the rate of a currency.
     */
    public static function choose(?string $country, array $offered, string $main, callable $converts): ?string
    {
        $currency = $country !== null ? self::currencyOf($country) : null;
        if ($currency === null || !in_array($currency, array_map('strtoupper', $offered), true)) {
            return null;
        }

        return $currency === strtoupper($main) || $converts($currency) ? $currency : null;
    }
}
