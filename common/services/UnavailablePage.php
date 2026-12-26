<?php

namespace DevCarl\Common\Services;

use DevCarl\Common\Utils\HtmlUtils;

/**
 * What the visitors read when the site cannot reach its database (server of the database stopped, password
 * changed): no text of the site can be read, so the words are here, in the language of the visitor when the class
 * has it, else in that of the administration. The page answers 503: away for a few minutes, not gone. It said
 * "Unable to connect to the database. Please contact the webmaster or try again later." in English, as plain text.
 */
final class UnavailablePage
{
    /** Seconds after which a browser, a search engine or a platform may ask again. */
    public const RETRY_AFTER = 300;

    /** Title and text by language, English for the others. */
    private const MESSAGES = [
        'en' => ['This website is temporarily unavailable', 'Please try again in a few minutes.'],
        'fr' => ['Le site est temporairement indisponible', 'Réessayez dans quelques minutes.'],
        'es' => ['El sitio web está temporalmente fuera de servicio', 'Vuelva a intentarlo en unos minutos.'],
        'de' => ['Diese Website ist vorübergehend nicht verfügbar', 'Bitte versuchen Sie es in ein paar Minuten erneut.'],
        'it' => ['Il sito non è al momento disponibile', 'Riprovi tra qualche minuto.'],
        'nl' => ['Deze website is tijdelijk niet beschikbaar', 'Probeer het over een paar minuten opnieuw.'],
        'pt' => ['O site está temporariamente indisponível', 'Tente novamente dentro de alguns minutos.'],
        'ru' => ['Сайт временно недоступен', 'Пожалуйста, попробуйте ещё раз через несколько минут.'],
        'tr' => ['Siteye geçici olarak erişilemiyor', 'Lütfen birkaç dakika sonra tekrar deneyin.'],
        'ar' => ['الموقع غير متاح مؤقتًا', 'يُرجى إعادة المحاولة بعد بضع دقائق.']
    ];

    /**
     * @param string $acceptLanguage Accept-Language header of the request ("fr-FR,fr;q=0.9,en;q=0.8").
     * @param string $adminLanguageFile Language file of the administration (fr.ini), chosen at the installation.
     * @return string Two-letter code of the page: the first language of the visitor that the class has, else that
     *     of the administration, else en.
     */
    public static function language(string $acceptLanguage, string $adminLanguageFile = ''): string
    {
        foreach (explode(',', strtolower($acceptLanguage)) as $part) {
            $tag = substr(trim(explode(';', $part)[0]), 0, 2);
            if (isset(self::MESSAGES[$tag])) {
                return $tag;
            }
        }
        $tag = strtolower(substr(basename($adminLanguageFile), 0, 2));

        return isset(self::MESSAGES[$tag]) ? $tag : 'en';
    }

    /**
     * @param string $language Two-letter code (language()).
     * @return string The whole page, styled by itself: the files of the theme may be out of reach too.
     */
    public static function html(string $language): string
    {
        $tag = isset(self::MESSAGES[$language]) ? $language : 'en';
        [$title, $text] = self::MESSAGES[$tag];

        return '<!DOCTYPE html><html lang="' . $tag . '"' . ($tag === 'ar' ? ' dir="rtl"' : '') . '><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
            . '<title>' . HtmlUtils::escape($title) . '</title>'
            . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;'
            . 'font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#222;background:#f6f6f7}'
            . 'main{max-width:36rem;padding:2rem 1.5rem;text-align:center}h1{font-size:1.6rem;font-weight:600;margin:0 0 .75rem}'
            . 'p{margin:0;font-size:1.05rem;line-height:1.5;color:#555}</style></head>'
            . '<body><main><h1>' . HtmlUtils::escape($title) . '</h1><p>' . HtmlUtils::escape($text) . '</p></main></body></html>';
    }

    /**
     * Sends the page (503 and Retry-After) and stops; a script that asked (XHR) receives the title and the text.
     */
    public static function send(bool $xhr = false): void
    {
        $language = self::language(
            (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''),
            defined('PMS_ADMIN_LANG_FILE') ? (string) PMS_ADMIN_LANG_FILE : ''
        );
        if (!headers_sent()) {
            http_response_code(503);
            header('Retry-After: ' . self::RETRY_AFTER);
            header('Content-Type: ' . ($xhr ? 'text/plain' : 'text/html') . '; charset=utf-8');
            header('Cache-Control: no-store');
        }
        echo $xhr ? implode('. ', self::MESSAGES[$language]) : self::html($language);
        exit;
    }
}
