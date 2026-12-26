<?php

namespace DevCarl\Common\Services;

use DevCarl\Common\Utils\HtmlUtils;

/**
 * The call bar (Settings › Contact): on a phone, two buttons fixed at the bottom of the screen, one that calls the
 * number of the site and one that leads to its form, the form of the page when it has one (contact, quote request),
 * else the contact page. Visitors who arrive from an advert are mostly on a phone: once they have scrolled past the
 * top of the page, nothing else keeps calling or writing within reach.
 *
 * The bar appears after half a screen of scrolling, so that it does not repeat the buttons at the top of a page, and
 * stays hidden while the cookie banner is open and while a field is being filled in (the keyboard of a phone would
 * lift it over the field). Without a number, it does not show.
 *
 * The core renders it on the front.footer hook, so every theme that dispatches this hook shows it, child themes
 * included. While it is shown, the page sets var(--pms-bottom-bar) to its height and gives the body the class
 * pms-call-bar-on: what a theme or an extension fixes at the bottom of the screen moves up by this height (the
 * button back to the top and the cookie button of the default theme do).
 */
final class CallBar
{
    /** @var bool */
    private $enabled;
    /** @var string */
    private $number;

    public function __construct(bool $enabled, string $phone)
    {
        $this->enabled = $enabled;
        $this->number = self::dialNumber($phone);
    }

    /**
     * The bar of the settings of the site: the phone, else the mobile. A site updated from an older version has no
     * constant for the bar yet: it shows none until it is chosen.
     */
    public static function current(): self
    {
        $setting = static function (string $name): string {
            return defined($name) ? trim((string) constant($name)) : '';
        };
        $phone = $setting('PMS_PHONE') !== '' ? $setting('PMS_PHONE') : $setting('PMS_MOBILE');

        return new self((int) $setting('PMS_CALL_BAR') === 1, $phone);
    }

    /**
     * The number to dial from a number as the site writes it ("06 40 63 69 53", "+33 (0)6 40 63 69 53"): its
     * digits, after the + of an international number, without the (0) written after a country code; "" when it has
     * fewer than three digits.
     */
    public static function dialNumber(string $phone): string
    {
        $phone = trim($phone);
        $international = strpos($phone, '+') === 0 || strpos($phone, '00') === 0;
        if ($international) {
            $phone = preg_replace('/\(\s*0\s*\)/', '', $phone);
        }
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) < 3) {
            return '';
        }

        return (strpos($phone, '+') === 0 ? '+' : '') . $digits;
    }

    public function isShown(): bool
    {
        return $this->enabled && $this->number !== '';
    }

    /**
     * front.footer listener: the bar of the settings, in the language of the page.
     *
     * @param mixed $siteContext \DevCarl\Services\SiteContext of the page.
     */
    public static function footer($siteContext = null): void
    {
        $bar = self::current();
        if (!$bar->isShown()) {
            return;
        }
        $siteContext = $siteContext ?? \DevCarl\Services\SiteContext::get();

        echo $bar->html(
            $siteContext->text('CALL_BAR_CALL', ['fr' => 'Appeler', 'en' => 'Call', 'ar' => 'اتصلوا بنا']),
            $siteContext->text('CALL_BAR_WRITE', ['fr' => 'Nous écrire', 'en' => 'Contact us', 'ar' => 'راسلونا']),
            $siteContext->text('CALL_BAR_LABEL', ['fr' => 'Nous contacter', 'en' => 'Contact options', 'ar' => 'خيارات التواصل']),
            self::contactPath($siteContext->text('CALL_BAR_URL'), $siteContext->pagePath('contact'))
        );
    }

    /**
     * Where the second button leads when the page has no form: the address of the text CALL_BAR_URL, for a site whose
     * contact page has another model (as COOKIES_POLICY_URL does for the privacy policy), else the contact page.
     */
    public static function contactPath(string $url, string $contactPage): string
    {
        return trim($url) !== '' ? trim($url) : $contactPage;
    }

    /**
     * HTML of the bar, its styles and its script; "" when it does not show.
     *
     * @param string $contactPath Path of the contact page, where the second button leads when the page has no form;
     *                            "" when the site has none: the button then shows only on a page with a form.
     */
    public function html(string $callLabel, string $writeLabel, string $label, string $contactPath): string
    {
        if (!$this->isShown()) {
            return '';
        }
        $escape = static function (string $value): string {
            return HtmlUtils::escape($value);
        };
        $phoneIcon = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 '
            . '19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 '
            . '1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>';
        $mailIcon = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="2" y="4" width="20" height="16" '
            . 'rx="2"/><path d="m22 7-10 6L2 7"/></svg>';
        $writeHref = $contactPath !== '' ? HtmlUtils::url($contactPath) : '#';

        return "\n<div class=\"pms-call-bar-space\" aria-hidden=\"true\"></div>\n"
            . '<div id="pms-call-bar" class="pms-call-bar" role="region" aria-label="' . $escape($label) . '">'
            . '<a class="pms-call-bar__call" href="tel:' . $escape($this->number) . '">' . $phoneIcon
            . '<span>' . $escape($callLabel) . '</span></a>'
            . '<a class="pms-call-bar__write" href="' . $writeHref . '"' . ($contactPath === '' ? ' hidden' : '') . '>'
            . $mailIcon . '<span>' . $escape($writeLabel) . '</span></a>'
            . "</div>\n"
            . '<style>' . self::CSS . "</style>\n"
            . '<script>' . self::JS . "</script>\n";
    }

    /**
     * Only under the md breakpoint of Bootstrap (phones); --main-color is the colour of the theme. The bar is 68px high
     * in every theme (48px buttons and 10px around them), the height of the space that ends the page under it.
     */
    private const CSS = '.pms-call-bar,.pms-call-bar a{box-sizing:border-box}'
        . '.pms-call-bar{position:fixed;inset-inline:0;bottom:0;z-index:990;display:none;gap:10px;'
        . 'padding:10px 12px calc(10px + env(safe-area-inset-bottom));background:#fff;box-shadow:0 -4px 16px rgba(0,0,0,.14);'
        . 'transform:translateY(110%);visibility:hidden;transition:transform .25s ease-out,visibility .25s}'
        . '.pms-call-bar.is-shown{transform:none;visibility:visible}'
        . '.pms-call-bar a{flex:1 1 0;min-width:0;display:flex;align-items:center;justify-content:center;gap:8px;'
        . 'min-height:48px;padding:0 10px;border:2px solid var(--main-color,#22235a);border-radius:8px;font-size:16px;'
        . 'font-weight:600;line-height:1.2;text-decoration:none;white-space:nowrap}'
        . '.pms-call-bar a span{overflow:hidden;text-overflow:ellipsis}'
        . '.pms-call-bar a[hidden]{display:none}'
        . '.pms-call-bar svg{flex:none;width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;'
        . 'stroke-linecap:round;stroke-linejoin:round}'
        . '.pms-call-bar .pms-call-bar__call,.pms-call-bar .pms-call-bar__call:hover,.pms-call-bar .pms-call-bar__call:focus'
        . '{background:var(--main-color,#22235a);color:#fff}'
        . '.pms-call-bar .pms-call-bar__write,.pms-call-bar .pms-call-bar__write:hover,.pms-call-bar .pms-call-bar__write:focus'
        . '{background:#fff;color:var(--main-color,#22235a)}'
        . '.pms-call-bar-space{display:none}'
        . '@media (max-width:767.98px){.pms-call-bar{display:flex}'
        . '.pms-call-bar-space{display:block;height:calc(68px + env(safe-area-inset-bottom))}'
        . 'body.pms-call-bar-on #toTop,body.pms-call-bar-on #cookie-open{margin-bottom:var(--pms-bottom-bar,0px)}}'
        . '@media (prefers-reduced-motion:reduce){.pms-call-bar{transition:none}}'
        . '@media print{.pms-call-bar,.pms-call-bar-space{display:none!important}}';

    /**
     * The second button goes to the form of the page (outside the header, the footer and the panels) when there is
     * one; the bar shows after half a screen, except while the cookie banner or its window is open and while a field
     * has the focus.
     */
    private const JS = '(function(){var bar=document.getElementById("pms-call-bar");if(!bar)return;'
        . 'var body=document.body,root=document.documentElement,write=bar.querySelector(".pms-call-bar__write"),typing=false;'
        . 'var form=Array.prototype.find.call(document.querySelectorAll("form"),function(f){'
        . 'return !f.closest("header,footer,nav,aside,[role=dialog],.side-info,#pms-call-bar")'
        . '&&f.querySelector("textarea,input[type=email],input[type=tel]");});'
        . 'if(form&&write){var target=form.closest("[id^=pms-form-]")||form;'
        . 'if(!target.id)target.id="pms-call-bar-form";if(!target.style.scrollMarginTop)target.style.scrollMarginTop="90px";'
        . 'write.href="#"+target.id;write.hidden=false;}'
        . 'function open(id){var el=document.getElementById(id);return !!el&&!el.classList.contains("d-none");}'
        . 'function update(){var show=!typing&&!open("cookie-banner")&&!open("cookie-modal")'
        . '&&window.scrollY>window.innerHeight/2;'
        . 'bar.classList.toggle("is-shown",show);body.classList.toggle("pms-call-bar-on",show);'
        . 'root.style.setProperty("--pms-bottom-bar",show?bar.offsetHeight+"px":"0px");}'
        . 'window.addEventListener("scroll",update,{passive:true});window.addEventListener("resize",update);'
        . 'document.addEventListener("focusin",function(e){if(e.target.matches("input,textarea,select")){typing=true;update();}});'
        . 'document.addEventListener("focusout",function(){typing=false;setTimeout(update,50);});'
        . '["cookie-banner","cookie-modal"].forEach(function(id){var el=document.getElementById(id);'
        . 'if(el&&window.MutationObserver)new MutationObserver(update).observe(el,{attributes:true,attributeFilter:["class"]});});'
        . 'update();})();';
}
