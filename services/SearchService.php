<?php

namespace DevCarl\Services;

use DevCarl\Common\Utils\HtmlUtils;

/**
 * Search of the site: the published pages and articles of the language of the
 * page whose name, title, subtitle or text holds every word asked, the most
 * relevant first and what is past (old news, events over) last, each with a
 * passage of its text around the words found.
 * Extensions add what they publish beside them (filter search.items: events,
 * documents…), searched, ranked and shown the same way (items()).
 *
 * It works on the content the site context has already loaded for the page,
 * without a query of its own. Upper and lower case, and the accents of the
 * Latin letters, are the same to it: "fonctionnalites" finds "Fonctionnalités".
 * A word is found where a word of the text starts with it: "marché" finds
 * "marchés", never "démarches".
 */
final class SearchService
{
    /** Longest query read, in characters. */
    public const MAX_LENGTH = 100;
    /** Shortest word searched, in characters: shorter ones (a, of, le) would find every page. */
    public const MIN_WORD = 3;
    /** Words of a query searched at most. */
    public const MAX_WORDS = 6;
    /** Results shown at most. */
    public const MAX_RESULTS = 50;
    /** Length of the passage of a result, in characters. */
    public const EXCERPT_LENGTH = 220;
    /** Items the extensions add to a search at most. */
    public const MAX_ITEMS = 10000;
    /** Time an article stays news after its date, in seconds (a year): older, it comes after what is current. */
    public const ARTICLE_LIFE = 365 * 86400;
    /** Page models that are no answer to a search. */
    private const SKIPPED_MODELS = ['404', 'search'];
    /** Accented Latin letters and their letter: one character for one, so positions stay the same. */
    private const FOLD = [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'ā' => 'a', 'ă' => 'a', 'ą' => 'a',
        'ç' => 'c', 'ć' => 'c', 'č' => 'c', 'ď' => 'd', 'đ' => 'd',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ē' => 'e', 'ė' => 'e', 'ę' => 'e', 'ě' => 'e',
        'ğ' => 'g', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ī' => 'i', 'į' => 'i', 'ı' => 'i',
        'ł' => 'l', 'ľ' => 'l', 'ñ' => 'n', 'ń' => 'n', 'ň' => 'n',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'ō' => 'o', 'ő' => 'o',
        'ŕ' => 'r', 'ř' => 'r', 'ś' => 's', 'š' => 's', 'ş' => 's', 'ș' => 's', 'ť' => 't', 'ţ' => 't', 'ț' => 't',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ū' => 'u', 'ů' => 'u', 'ű' => 'u', 'ų' => 'u',
        'ý' => 'y', 'ÿ' => 'y', 'ź' => 'z', 'ż' => 'z', 'ž' => 'z',
        // The apostrophe of typography is the one typed: "l'eglise" finds "L’église".
        '’' => "'", 'ʼ' => "'"
    ];

    /**
     * The query as typed, without tags, its spaces joined, cut to its longest length.
     *
     * @param mixed $value
     */
    public static function query($value): string
    {
        if (!is_string($value)) {
            return '';
        }
        $value = trim((string) preg_replace('/\s+/u', ' ', strip_tags($value)));

        return mb_substr($value, 0, self::MAX_LENGTH, 'UTF-8');
    }

    /**
     * Words of a query, folded (lower case, without accents), once each.
     *
     * @return string[]
     */
    public static function words(string $query): array
    {
        $words = [];
        foreach (preg_split('/[\s,;:!?()"«»“”]+/u', self::fold($query)) ?: [] as $word) {
            $word = trim($word, ".'’-");
            if (mb_strlen($word, 'UTF-8') >= self::MIN_WORD) {
                $words[$word] = true;
            }
        }

        return array_slice(array_keys($words), 0, self::MAX_WORDS);
    }

    /**
     * The first results of a query (MAX_RESULTS), as results() ranks them.
     *
     * @param iterable<object> $pages Published pages of the language (name, title, subtitle, text, page_model, path).
     * @param iterable<object> $articles Published articles of the language (title, subtitle, short_text, text, path, publish_date, add_date).
     * @param iterable<array<string,mixed>> $items Items of the extensions, as items() keeps them.
     * @param int|null $now Time of the search (now if null).
     * @return array<int,array{type:string,label:string,title:string,path:string,excerpt:string,date:int}>
     */
    public static function search(string $query, iterable $pages, iterable $articles, iterable $items = [], ?int $now = null): array
    {
        return array_slice(self::results($query, $pages, $articles, $items, $now), 0, self::MAX_RESULTS);
    }

    /**
     * A folded word searched without the mark of its plural, so that it also finds the singular: a word of five
     * letters or more loses its final s or x ("arretes" finds "Arrêté", "horaires" "horaire", "events" "event").
     * The stem still finds the plural, and shorter words are left whole ("mars" would find "mardi").
     */
    public static function stem(string $word): string
    {
        return mb_strlen($word, 'UTF-8') >= 5 && preg_match('/[sx]$/', $word) ? mb_substr($word, 0, -1, 'UTF-8') : $word;
    }

    /**
     * Pages, articles and items of the extensions that hold every word of a query, the most relevant first: a word
     * in a heading (the title, or what an item counts with it) counts more than a word in the text. What is past
     * comes after what is current, when anything current answers: an article a year after its date (ARTICLE_LIFE),
     * an item of an extension once its time is over (expires: an event that has taken place). At the same relevance,
     * what has no date (a page) comes first, then the latest, then by title. One result per address, the most
     * relevant.
     *
     * @param iterable<object> $pages Published pages of the language (name, title, subtitle, text, page_model, path).
     * @param iterable<object> $articles Published articles of the language (title, subtitle, short_text, text, path, publish_date, add_date).
     * @param iterable<array<string,mixed>> $items Items of the extensions, as items() keeps them.
     * @param int|null $now Time of the search (now if null), which tells what is past.
     * @return array<int,array{type:string,label:string,title:string,path:string,excerpt:string,date:int}>
     */
    public static function results(string $query, iterable $pages, iterable $articles, iterable $items = [], ?int $now = null): array
    {
        $words = array_values(array_unique(array_map([self::class, 'stem'], self::words($query))));
        if ($words === []) {
            return [];
        }
        $now = $now ?? time();
        $found = [];
        foreach ($pages as $page) {
            if (in_array((string) ($page->page_model ?? ''), self::SKIPPED_MODELS, true)) {
                continue;
            }
            $title = trim((string) ($page->title ?? '')) !== '' ? (string) $page->title : (string) ($page->name ?? '');
            $found[] = self::match('page', '', $title, [(string) ($page->name ?? ''), $title, (string) ($page->subtitle ?? '')], (string) ($page->text ?? ''), (string) ($page->path ?? ''), 0, false, $words);
        }
        foreach ($articles as $article) {
            $title = (string) ($article->title ?? '');
            $text = (string) ($article->short_text ?? '') . ' ' . (string) ($article->text ?? '');
            $date = (int) ($article->publish_date ?? 0) > 0 ? (int) $article->publish_date : (int) ($article->add_date ?? 0);
            $past = $date > 0 && $date + self::ARTICLE_LIFE <= $now;
            $found[] = self::match('article', '', $title, [$title, (string) ($article->subtitle ?? '')], $text, (string) ($article->path ?? ''), $date, $past, $words);
        }
        foreach ($items as $item) {
            $expires = (int) ($item['expires'] ?? 0);
            $found[] = self::match((string) $item['type'], (string) $item['label'], (string) $item['title'], array_merge([(string) $item['title']], (array) $item['headings']), (string) $item['text'], (string) $item['path'], (int) $item['date'], $expires > 0 && $expires <= $now, $words);
        }
        $found = array_values(array_filter($found));
        usort($found, static function (array $a, array $b): int {
            // A page has no date: it does not age, and comes before what is dated.
            $dateA = $a['date'] > 0 ? $a['date'] : PHP_INT_MAX;
            $dateB = $b['date'] > 0 ? $b['date'] : PHP_INT_MAX;
            return [$a['past'], $b['score'], $dateB, $a['title']] <=> [$b['past'], $a['score'], $dateA, $b['title']];
        });

        $results = [];
        foreach ($found as $result) {
            if (isset($results[$result['path']])) {
                continue;
            }
            unset($result['score'], $result['past']);
            $results[$result['path']] = $result;
        }

        return array_values($results);
    }

    /**
     * Items that the extensions add to the search (filter search.items), kept when they can be shown: a title, and
     * an address of the site ("/…", which may end with "?…" or "#…") or of the web (http, https). Each item is an
     * array: type (a name, "commune.event"), label (plain text shown with the result: "Event · 29 November"), title,
     * headings (other words that count as much as the title: a category, a place), text (rich or plain text, whose
     * tags are never searched), path, date (timestamp, 0 if none), expires (timestamp from which the item is past,
     * and comes after what is current: the day after an event; 0 if it never is).
     *
     * @param mixed $value
     * @return array<int,array{type:string,label:string,title:string,headings:string[],text:string,path:string,date:int,expires:int}>
     */
    public static function items($value): array
    {
        if (!is_array($value)) {
            return [];
        }
        $items = [];
        foreach ($value as $item) {
            if (count($items) >= self::MAX_ITEMS) {
                break;
            }
            if (!is_array($item)) {
                continue;
            }
            // Line breaks and runs of spaces are joined; a non-breaking space stays ("n° 12 : …").
            $title = is_scalar($item['title'] ?? null) ? trim((string) preg_replace('/[ \t\r\n]+/', ' ', (string) $item['title'])) : '';
            $path = is_string($item['path'] ?? null) ? trim($item['path']) : '';
            if ($title === '' || !self::isAddress($path)) {
                continue;
            }
            $headings = [];
            foreach (is_array($item['headings'] ?? null) ? $item['headings'] : [$item['headings'] ?? ''] as $heading) {
                if (is_scalar($heading) && trim((string) $heading) !== '') {
                    $headings[] = (string) $heading;
                }
            }
            $type = is_string($item['type'] ?? null) && preg_match('/^[a-z0-9_.-]{1,40}$/', $item['type']) ? $item['type'] : 'item';
            $label = is_scalar($item['label'] ?? null) ? trim((string) preg_replace('/[ \t\r\n]+/', ' ', (string) $item['label'])) : '';
            $items[] = [
                'type' => $type,
                'label' => mb_substr($label, 0, 200, 'UTF-8'),
                'title' => mb_substr($title, 0, 300, 'UTF-8'),
                'headings' => $headings,
                'text' => is_scalar($item['text'] ?? null) ? (string) $item['text'] : '',
                'path' => $path,
                'date' => self::timestamp($item['date'] ?? 0),
                'expires' => self::timestamp($item['expires'] ?? 0)
            ];
        }

        return $items;
    }

    /**
     * A time given by an extension: a timestamp, or its digits; 0 for anything else.
     *
     * @param mixed $value
     */
    private static function timestamp($value): int
    {
        return is_int($value) || (is_string($value) && ctype_digit($value)) ? max(0, (int) $value) : 0;
    }

    /**
     * Text of rich text, without its tags, its scripts and its entities, its spaces joined.
     */
    public static function plainText(string $html): string
    {
        $html = (string) preg_replace('#<(script|style|template)\b[^>]*>.*?</\1>#is', ' ', $html);
        // A tag stands for a space: "</h2><p>" separates two words.
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Passage of a text around the first word found, escaped, with the words found in <mark>.
     *
     * @param string[] $words Folded words.
     */
    public static function excerpt(string $text, array $words, int $length = self::EXCERPT_LENGTH): string
    {
        $folded = self::fold($text);
        $first = null;
        foreach ($words as $word) {
            $position = self::positions($folded, $word)[0] ?? null;
            if ($position !== null && ($first === null || $position < $first)) {
                $first = $position;
            }
        }
        $total = mb_strlen($text, 'UTF-8');
        $start = $first === null ? 0 : max(0, $first - intdiv($length, 3));
        if ($start > 0) {
            // The passage starts at the beginning of a word.
            $space = mb_strpos($text, ' ', $start, 'UTF-8');
            $start = $space !== false && $space < (int) $first ? $space + 1 : $start;
        }
        $passage = mb_substr($text, $start, $length, 'UTF-8');
        $cut = $start + mb_strlen($passage, 'UTF-8') < $total;
        if ($cut) {
            $space = mb_strrpos($passage, ' ', 0, 'UTF-8');
            if ($space !== false && $space > intdiv($length, 2)) {
                $passage = mb_substr($passage, 0, $space, 'UTF-8');
            }
        }

        return ($start > 0 ? '…' : '') . self::mark($passage, $words) . ($cut ? '…' : '');
    }

    /**
     * A text escaped, with the words found in it in <mark>.
     *
     * @param string[] $words Folded words.
     */
    public static function mark(string $text, array $words): string
    {
        $folded = self::fold($text);
        $length = mb_strlen($text, 'UTF-8');
        // Folding keeps each character in its place; a text it would shift is shown without marks.
        if (mb_strlen($folded, 'UTF-8') !== $length) {
            return HtmlUtils::escape($text);
        }
        $marked = array_fill(0, $length, false);
        $characters = $length > 0 ? mb_str_split($text, 1, 'UTF-8') : [];
        foreach ($words as $word) {
            $size = mb_strlen($word, 'UTF-8');
            foreach (self::positions($folded, $word) as $position) {
                // The rest of the word found is marked with it: "arrete" marks "arrêtés", "page" marks "pages".
                $end = $position + $size;
                while ($end < $length && preg_match('/^[\p{L}\p{N}]$/u', $characters[$end])) {
                    $end++;
                }
                for ($i = $position; $i < $end; $i++) {
                    $marked[$i] = true;
                }
            }
        }
        $html = '';
        $open = false;
        foreach ($characters as $i => $character) {
            if ($marked[$i] !== $open) {
                $html .= $marked[$i] ? '<mark>' : '</mark>';
                $open = $marked[$i];
            }
            $html .= HtmlUtils::escape($character);
        }

        return $html . ($open ? '</mark>' : '');
    }

    /**
     * Lower case, without the accents of the Latin letters.
     */
    public static function fold(string $text): string
    {
        return strtr(mb_strtolower($text, 'UTF-8'), self::FOLD);
    }

    /**
     * Pattern of a folded word at the start of a word of a folded text: "marche" is in "marchés", not in
     * "démarches"; "eglise" is in "l’église".
     */
    private static function pattern(string $word): string
    {
        return '/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '/u';
    }

    /**
     * Places, in characters, where a word of a folded text starts with a folded word.
     *
     * @return int[]
     */
    private static function positions(string $folded, string $word): array
    {
        if ($word === '' || !preg_match_all(self::pattern($word), $folded, $matches, PREG_OFFSET_CAPTURE)) {
            return [];
        }

        return array_map(static function (array $match) use ($folded): int {
            return mb_strlen(substr($folded, 0, $match[1]), 'UTF-8');
        }, $matches[0]);
    }

    /**
     * An address a result may lead to: a path of the site or a web address, without space, quote, angle bracket
     * nor backslash.
     */
    private static function isAddress(string $path): bool
    {
        if ($path === '' || strlen($path) > 2048 || preg_match('/[\s<>"\\\\]/', $path)) {
            return false;
        }

        return ($path[0] === '/' && substr($path, 0, 2) !== '//') || preg_match('~^https?://[^/]~i', $path) === 1;
    }

    /**
     * @param string[] $headings Name, title, subtitle.
     * @param bool $past Whether its time is over (it comes after what is current).
     * @param string[] $words Folded words.
     * @return array{type:string,label:string,title:string,path:string,excerpt:string,date:int,past:bool,score:int}|null
     */
    private static function match(string $type, string $label, string $title, array $headings, string $html, string $path, int $date, bool $past, array $words): ?array
    {
        if (trim($path) === '' || trim($title) === '') {
            return null;
        }
        $heading = self::fold(implode(' ', $headings));
        $text = self::plainText($html);
        $folded = self::fold($text);
        $score = 0;
        foreach ($words as $word) {
            $inHeading = preg_match(self::pattern($word), $heading) === 1;
            $inText = (int) preg_match_all(self::pattern($word), $folded);
            if (!$inHeading && $inText === 0) {
                return null;
            }
            $score += ($inHeading ? 10 : 0) + min($inText, 5);
        }

        return [
            'type' => $type,
            'label' => $label,
            'title' => $title,
            'path' => $path,
            'excerpt' => self::excerpt($text, $words),
            'date' => $date,
            'past' => $past,
            'score' => $score
        ];
    }
}
