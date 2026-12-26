<?php

namespace DevCarl\Common\Services;

use DevCarl\Common\Utils\HtmlUtils;

/**
 * What the visitors read while an extension waits for its update: its new
 * files are there, its database not yet, and it is not loaded until an
 * administrator applies the update. Its pages are away for a few minutes,
 * not gone: they answer 503 with this message instead of the 404 page.
 */
final class SiteUpdateNotice
{
    /** Seconds after which a browser, a search engine or a platform may ask again. */
    public const RETRY_AFTER = 300;

    /** Names of the texts of the site (Texts & translations) that hold the title and the text. */
    public const TITLE_TEXT = 'SITE_UPDATE_TITLE';
    public const BODY_TEXT = 'SITE_UPDATE_TEXT';

    /** Title and text by language, English for the others: for a site that does not have these texts yet. */
    private const MESSAGES = [
        'en' => ['We are updating our website', 'Please come back in a few minutes.'],
        'fr' => ['Nous mettons notre site à jour', 'Revenez dans quelques minutes.'],
        'es' => ['Estamos actualizando nuestro sitio web', 'Vuelva dentro de unos minutos.'],
        'de' => ['Wir aktualisieren unsere Website', 'Bitte kommen Sie in ein paar Minuten wieder.'],
        'it' => ['Stiamo aggiornando il nostro sito', 'Torni tra qualche minuto.'],
        'nl' => ['We werken onze website bij', 'Kom over een paar minuten terug.'],
        'pt' => ['Estamos a atualizar o nosso site', 'Volte dentro de alguns minutos.'],
        'ru' => ['Мы обновляем наш сайт', 'Пожалуйста, зайдите через несколько минут.'],
        'tr' => ['Web sitemizi güncelliyoruz', 'Lütfen birkaç dakika sonra tekrar gelin.'],
        'ar' => ['نقوم بتحديث موقعنا', 'يُرجى العودة بعد بضع دقائق.']
    ];

    /**
     * @param string $language Tag or locale of the page ("fr", "fr_FR", "ar-SA").
     * @param array<string,string> $texts Texts of the site in this language: their title and text come first.
     * @return string The message, as rich text for the maintenance page of the theme.
     */
    public static function html(string $language, array $texts = []): string
    {
        [$title, $text] = self::message($language, $texts);

        return '<h1>' . HtmlUtils::escape($title) . '</h1><p>' . HtmlUtils::escape($text) . '</p>';
    }

    /**
     * @param string $language Tag or locale of the page.
     * @param array<string,string> $texts Texts of the site in this language.
     * @return string The same message as plain text, for a script that asked the page (error of an XHR request).
     */
    public static function text(string $language, array $texts = []): string
    {
        [$title, $text] = self::message($language, $texts);
        // The title has no stop on the page; followed by the text, it ends with one.
        $title = rtrim($title);

        return $title . (preg_match('/[.!?…:;؟]$/u', $title) === 1 ? ' ' : '. ') . trim($text);
    }

    /**
     * @return array{0:string,1:string} Title and text: those of the site, else those of the class.
     */
    private static function message(string $language, array $texts): array
    {
        $tag = strtolower(substr(trim($language), 0, 2));
        [$title, $text] = self::MESSAGES[$tag] ?? self::MESSAGES['en'];
        if (trim((string) ($texts[self::TITLE_TEXT] ?? '')) !== '') {
            $title = (string) $texts[self::TITLE_TEXT];
        }
        if (trim((string) ($texts[self::BODY_TEXT] ?? '')) !== '') {
            $text = (string) $texts[self::BODY_TEXT];
        }

        return [$title, $text];
    }
}
