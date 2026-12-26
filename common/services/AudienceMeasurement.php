<?php

namespace DevCarl\Common\Services;

use DevCarl\Common\Utils\HtmlUtils;

/**
 * The audience measurement of the site (Settings › Audience): Google Analytics, Matomo or both, whose tags the core
 * writes from their identifiers, and the other codes the owner pastes.
 *
 * With the cookie banner, every tag waits until the visitor accepts the statistics cookies, except Matomo when the
 * owner declares it exempt from consent: some authorities (the French CNIL) allow it for a measurement that stays
 * anonymous, which the Matomo server must be set up for. It then runs at once, and the privacy policy lets the
 * visitor object to it. The exemption is off unless chosen: the authorities of other countries do not all grant it.
 */
final class AudienceMeasurement
{
    /** Tools offered by the settings; an empty choice measures nothing but the other codes. */
    public const TOOLS = ['google', 'matomo', 'both'];

    /** Files of a Matomo server that an owner may paste with its address. */
    private const MATOMO_FILES = ['index.php', 'matomo.php', 'piwik.php', 'matomo.js', 'piwik.js'];

    /** @var string */
    private $tool;
    /** @var string */
    private $googleId;
    /** @var string */
    private $matomoUrl;
    /** @var string */
    private $matomoSiteId;
    /** @var bool */
    private $matomoExempt;
    /** @var string */
    private $otherCode;
    /** @var bool */
    private $banner;

    /**
     * @param array<string,mixed> $settings tool, google_id, matomo_url, matomo_site_id, matomo_exempt, other_code, banner.
     */
    public function __construct(array $settings)
    {
        $tool = (string) ($settings['tool'] ?? '');
        $this->tool = in_array($tool, self::TOOLS, true) ? $tool : '';
        $this->googleId = self::googleId((string) ($settings['google_id'] ?? ''));
        $this->matomoUrl = self::matomoUrl((string) ($settings['matomo_url'] ?? ''));
        $this->matomoSiteId = self::matomoSiteId((string) ($settings['matomo_site_id'] ?? ''));
        $this->matomoExempt = !empty($settings['matomo_exempt']);
        $this->otherCode = trim((string) ($settings['other_code'] ?? ''));
        $this->banner = !empty($settings['banner']);
    }

    /**
     * The measurement of the settings of the site. A site updated from an older version has no constant for the
     * tools yet: it measures with the code it pasted, as before.
     */
    public static function current(): self
    {
        $setting = static function (string $name, $default = '') {
            return defined($name) ? constant($name) : $default;
        };

        return new self([
            'tool' => $setting('PMS_ANALYTICS_TOOL'),
            'google_id' => $setting('PMS_GA_MEASUREMENT_ID'),
            'matomo_url' => $setting('PMS_MATOMO_URL'),
            'matomo_site_id' => $setting('PMS_MATOMO_SITE_ID'),
            'matomo_exempt' => (int) $setting('PMS_MATOMO_EXEMPT', 0) === 1,
            'other_code' => $setting('PMS_ANALYTICS_CODE'),
            'banner' => (int) $setting('PMS_ENABLE_COOKIES_NOTICE', 0) === 1
        ]);
    }

    /**
     * A measurement ID of Google Analytics (G-XXXXXXXXXX) in capitals, or "" when it is not one.
     */
    public static function googleId(string $value): string
    {
        $value = strtoupper(trim($value));

        return preg_match('/^G-[A-Z0-9]{4,20}$/', $value) ? $value : '';
    }

    /**
     * The address of a Matomo server, ending with a slash ("https://stats.example.com/"), or "" when it is not one.
     * The owner may paste it without https://, or with the file of a tracking code (matomo.php, index.php…).
     */
    public static function matomoUrl(string $value): string
    {
        $value = trim($value);
        if ($value === '' || preg_match('/[\s"\'<>\\\\`]/', $value)) {
            return '';
        }
        if (strpos($value, '//') === 0) {
            $value = 'https:' . $value;
        } elseif (!preg_match('~^[a-z][a-z0-9+.-]*://~i', $value)) {
            $value = 'https://' . $value;
        }
        $parts = parse_url($value);
        if (
            !is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
        ) {
            return '';
        }
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (!preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,61}[a-z0-9]$/', $host)) {
            return '';
        }
        $path = (string) ($parts['path'] ?? '/');
        $file = strtolower(basename($path));
        if (in_array($file, self::MATOMO_FILES, true)) {
            $path = substr($path, 0, -strlen($file));
        }
        $path = '/' . trim($path, '/');
        if (!preg_match('#^(?:/[A-Za-z0-9._~%!$&()*+,;=:@-]+)*/?$#', $path)) {
            return '';
        }

        return 'https://' . $host . (isset($parts['port']) ? ':' . (int) $parts['port'] : '') . rtrim($path, '/') . '/';
    }

    /**
     * The number of a site in Matomo, or "" when it is not one.
     */
    public static function matomoSiteId(string $value): string
    {
        $value = trim($value);

        return preg_match('/^[1-9][0-9]{0,9}$/', $value) ? $value : '';
    }

    /**
     * The measurement ID of Google Analytics when the site measures with it.
     */
    public function google(): string
    {
        return in_array($this->tool, ['google', 'both'], true) ? $this->googleId : '';
    }

    /**
     * Whether the site measures with Matomo.
     */
    public function matomo(): bool
    {
        return in_array($this->tool, ['matomo', 'both'], true) && $this->matomoUrl !== '' && $this->matomoSiteId !== '';
    }

    /**
     * Address of the Matomo server the site measures with, or "".
     */
    public function matomoServer(): string
    {
        return $this->matomo() ? $this->matomoUrl : '';
    }

    /**
     * Whether Matomo is declared exempt from consent: it runs before any choice of the visitor, who may object to it.
     */
    public function matomoExempt(): bool
    {
        return $this->matomo() && $this->matomoExempt;
    }

    /**
     * Whether Matomo runs without waiting for the visitor (exempt, or no cookie banner): the privacy policy then
     * offers to object to it.
     */
    public function matomoOptOut(): bool
    {
        return $this->matomo() && ($this->matomoExempt || !$this->banner);
    }

    /**
     * Whether the cookie banner is on.
     */
    public function banner(): bool
    {
        return $this->banner;
    }

    /**
     * Whether something of the settings waits for the consent of the visitor: Google Analytics, Matomo when it is
     * not exempt, the other codes. A theme that draws its own banner shows it only then.
     */
    public function needsConsent(): bool
    {
        return $this->banner && ($this->google() !== '' || ($this->matomo() && !$this->matomoExempt) || $this->otherCode !== '');
    }

    /**
     * The tags of the head of the pages.
     */
    public function head(): string
    {
        $html = '';
        if ($this->google() !== '') {
            $html .= $this->held(self::googleTag($this->google()));
        }
        if ($this->matomo()) {
            $tag = self::matomoTag($this->matomoUrl, $this->matomoSiteId);
            $html .= $this->matomoExempt ? $tag : $this->held($tag);
        }
        if ($this->otherCode !== '') {
            $code = mb_strstr($this->otherCode, '<script') === false ? '<script>' . $this->otherCode . '</script>' : $this->otherCode;
            $html .= $this->held($code);
        }

        return $html;
    }

    /**
     * The tag of Google Analytics, as Google gives it.
     */
    public static function googleTag(string $id): string
    {
        $id = self::googleId($id);
        if ($id === '') {
            return '';
        }

        return '<script async src="https://www.googletagmanager.com/gtag/js?id=' . HtmlUtils::escape($id) . '"></script>' . "\n"
            . '<script>window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} '
            . "gtag('js', new Date()); gtag('config', " . self::js($id) . ');</script>' . "\n";
    }

    /**
     * The tracking code of Matomo, as Matomo gives it: no user ID and no tracking across domains, which an exempt
     * measurement must not have. Its visitor cookie, when the server keeps cookies, lasts 13 months from the first
     * visit, never extended. Its heartbeat measures the time spent on the last page of a visit: without it, a visit
     * of one page (most visits from an ad) lasts 0 seconds. It sends a ping when the visitor leaves the tab or the
     * page, 15 seconds at least after the last request, with no cookie or identifier of its own.
     */
    public static function matomoTag(string $url, string $siteId): string
    {
        $url = self::matomoUrl($url);
        $siteId = self::matomoSiteId($siteId);
        if ($url === '' || $siteId === '') {
            return '';
        }

        return "<script>var _paq = window._paq = window._paq || []; _paq.push(['enableHeartBeatTimer', 15]); _paq.push(['trackPageView']); _paq.push(['enableLinkTracking']); "
            . '(function () { var u = ' . self::js($url) . "; _paq.push(['setTrackerUrl', u + 'matomo.php']); "
            . "_paq.push(['setSiteId', " . self::js($siteId) . ']); '
            . "var d = document, g = d.createElement('script'), s = d.getElementsByTagName('script')[0]; "
            . "g.async = true; g.src = u + 'matomo.js'; s.parentNode.insertBefore(g, s); })();</script>\n";
    }

    /**
     * A tag held by the cookie banner until the visitor accepts the statistics cookies, when the banner is on.
     */
    private function held(string $html): string
    {
        return $this->banner ? HtmlUtils::consentScripts($html, 'analytics') : $html;
    }

    private static function js(string $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
