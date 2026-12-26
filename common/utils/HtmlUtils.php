<?php

namespace DevCarl\Common\Utils;

class HtmlUtils
{
    /** What the allow attribute of an embed keeps: the features of video players, maps and virtual tours. */
    private const EMBED_FEATURES = [
        'accelerometer', 'autoplay', 'clipboard-write', 'encrypted-media', 'fullscreen', 'gyroscope',
        'picture-in-picture', 'web-share', 'xr-spatial-tracking'
    ];

    private const REFERRER_POLICIES = [
        'no-referrer', 'no-referrer-when-downgrade', 'origin', 'origin-when-cross-origin', 'same-origin',
        'strict-origin', 'strict-origin-when-cross-origin', 'unsafe-url'
    ];

    public static function escape($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Escaped text in which each word joined by hyphens (Saint-Jean-de-Sixt, Piriac-sur-Mer) stays on one line: a
     * browser breaks a line after any hyphen, which cut place names in two in the large titles of a phone.
     */
    public static function escapeKeepingCompounds($value)
    {
        $escaped = self::escape($value);
        return preg_replace('/\p{L}[\p{L}\p{M}]*(?:-\p{L}[\p{L}\p{M}]*)+/u', '<span class="text-nowrap">$0</span>', $escaped) ?? $escaped;
    }

    public static function normalizeMessage($value)
    {
        $message = (string) $value;
        $message = preg_replace('~<br\s*/?>~i', "\n", $message);
        $message = html_entity_decode($message, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $message = preg_replace('~<br\s*/?>~i', "\n", $message);
        return trim(strip_tags($message));
    }

    /**
     * The scripts of an HTML code, held until the visitor accepts a category of cookies: the cookie banner of the
     * theme runs the scripts of type text/plain whose data-consent category is accepted (analytics, marketing).
     *
     * @param string $html Code with its script tags.
     * @param string $category Category of the cookie banner.
     * @return string
     */
    public static function consentScripts($html, $category)
    {
        $attributes = ' type="text/plain" data-consent="' . self::escape($category) . '"';
        return (string) preg_replace_callback('/<script\b([^>]*)>/i', static function (array $tag) use ($attributes) {
            return '<script' . $attributes . preg_replace('/\s+type\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $tag[1]) . '>';
        }, (string) $html);
    }

    public static function url($value, $fallback = '#')
    {
        return self::escape(self::sanitizeUrl($value, $fallback));
    }

    public static function sanitizeUrl($value, $fallback = '#')
    {
        $value = trim((string) $value);
        if ($value === '' || strpos($value, '\\') !== false || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            return $fallback;
        }

        if ($value[0] === '#' || $value[0] === '/' || $value[0] === '?') {
            return $value;
        }

        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
        if ($scheme === '' || in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
            return $value;
        }

        return $fallback;
    }

    /** Placeholder of a text of the site for the link to the privacy policy, as WooCommerce writes its own. */
    public const PRIVACY_POLICY_PLACEHOLDER = '[privacy_policy]';

    /**
     * An HTML text (sanitized beforehand) whose placeholder « [privacy_policy] » becomes a link to the privacy policy
     * with $words as its text, opened in a new tab so that a form being filled in stays; without an address (no
     * published page), the same words without a link. A text without the placeholder is returned as it is.
     */
    public static function linkPrivacyPolicy($html, $url, $words)
    {
        $html = (string) $html;
        if (strpos($html, self::PRIVACY_POLICY_PLACEHOLDER) === false) {
            return $html;
        }
        $url = self::sanitizeUrl($url, '');
        $link = $url === ''
            ? self::escape($words)
            : '<a href="' . self::escape($url) . '" target="_blank" rel="noopener">' . self::escape($words) . '</a>';

        return str_replace(self::PRIVACY_POLICY_PLACEHOLDER, $link, $html);
    }

    public static function classNames($value)
    {
        $classes = preg_split('/\s+/', trim((string) $value)) ?: [];
        $classes = array_filter($classes, function ($class) {
            return preg_match('/^[a-z0-9_-]+$/i', $class);
        });

        return implode(' ', $classes);
    }

    /**
     * Whether an HTML text shows something: words, or a picture, a video or an embed. What the editor leaves in an
     * empty field (`<p>&nbsp;</p>`, `<br>`) shows nothing.
     */
    public static function hasContent($html)
    {
        $html = (string) $html;
        if (preg_match('/<(?:img|picture|video|iframe|svg|embed|object)\b/i', $html) === 1) {
            return true;
        }
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/[\s\x{00A0}\x{200B}]+/u', '', $text) !== '';
    }

    /**
     * Sanitize editor-managed HTML while retaining common layout and media tags.
     */
    public static function sanitizeRichText($html)
    {
        $html = (string) $html;
        if ($html === '') {
            return '';
        }
        if (!class_exists('\DOMDocument')) {
            return nl2br(self::escape(strip_tags($html)));
        }

        $allowedTags = array_fill_keys([
            'a', 'abbr', 'article', 'aside', 'b', 'blockquote', 'br', 'caption', 'code',
            'col', 'colgroup', 'dd', 'del', 'details', 'div', 'dl', 'dt', 'em',
            'figcaption', 'figure', 'footer', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
            'header', 'hr', 'i', 'iframe', 'img', 'ins', 'li', 'main', 'mark', 'nav',
            'ol', 'p', 'picture', 'pre', 'q', 's', 'section', 'small', 'source', 'span',
            'strong', 'sub', 'summary', 'sup', 'table', 'tbody', 'td', 'tfoot', 'th',
            'thead', 'time', 'tr', 'u', 'ul', 'video'
        ], true);
        $removeWithContent = array_fill_keys([
            'applet', 'base', 'embed', 'form', 'input', 'link', 'meta', 'object',
            'script', 'select', 'style', 'template', 'textarea'
        ], true);
        $globalAttributes = array_fill_keys(['class', 'dir', 'id', 'lang', 'role', 'style', 'title'], true);
        $tagAttributes = [
            'a' => ['href', 'rel', 'target'],
            'blockquote' => ['cite'],
            'col' => ['span'],
            'iframe' => ['allow', 'allowfullscreen', 'frameborder', 'height', 'loading', 'referrerpolicy', 'sandbox', 'scrolling', 'src', 'width'],
            'img' => ['alt', 'height', 'loading', 'sizes', 'src', 'srcset', 'width'],
            'ol' => ['reversed', 'start', 'type'],
            'source' => ['media', 'sizes', 'src', 'srcset', 'type'],
            'table' => ['summary'],
            'td' => ['colspan', 'rowspan'],
            'th' => ['colspan', 'rowspan', 'scope'],
            'time' => ['datetime'],
            'video' => ['autoplay', 'controls', 'height', 'loop', 'muted', 'playsinline', 'poster', 'preload', 'width']
        ];

        // A "<" that starts no tag is text, as in the browsers ("< 5 W / m²"): libxml 2.9 drops it with the words
        // that follow, libxml 2.10 keeps it. Escaped, it is read the same way by every version.
        $markup = (string) preg_replace('/<(?![a-zA-Z\/!?])/', '&lt;', $html);

        $document = new \DOMDocument('1.0', 'UTF-8');
        $previousErrors = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><div data-pms-sanitizer-root="1">' . $markup . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);
        if (!$loaded) {
            return nl2br(self::escape(strip_tags($html)));
        }

        $root = $document->getElementsByTagName('div')->item(0);
        if (!$root) {
            return '';
        }

        $sanitizeNode = function ($node) use (&$sanitizeNode, $allowedTags, $removeWithContent, $globalAttributes, $tagAttributes) {
            if ($node->nodeType !== XML_ELEMENT_NODE) {
                return;
            }

            $tag = strtolower($node->nodeName);
            if (!isset($allowedTags[$tag])) {
                $parent = $node->parentNode;
                if (!$parent) {
                    return;
                }
                if (isset($removeWithContent[$tag])) {
                    $parent->removeChild($node);
                    return;
                }
                $unknownChildren = [];
                foreach ($node->childNodes as $child) {
                    $unknownChildren[] = $child;
                }
                foreach ($unknownChildren as $child) {
                    $sanitizeNode($child);
                }
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                return;
            }

            $children = [];
            foreach ($node->childNodes as $child) {
                $children[] = $child;
            }
            foreach ($children as $child) {
                $sanitizeNode($child);
            }

            $attributes = [];
            foreach ($node->attributes as $attribute) {
                $attributes[] = $attribute->name;
            }
            foreach ($attributes as $name) {
                $lowerName = strtolower($name);
                $allowed = isset($globalAttributes[$lowerName])
                    || strpos($lowerName, 'aria-') === 0
                    || in_array($lowerName, $tagAttributes[$tag] ?? [], true);
                if (!$allowed || strpos($lowerName, 'on') === 0 || $lowerName === 'srcdoc') {
                    $node->removeAttribute($name);
                    continue;
                }

                $value = trim((string) $node->getAttribute($name));
                if ($lowerName === 'class') {
                    $value = self::classNames($value);
                } elseif ($lowerName === 'id') {
                    $value = preg_match('/^[a-z][a-z0-9_:-]*$/i', $value) ? $value : '';
                } elseif ($lowerName === 'style') {
                    $value = self::sanitizeStyle($value);
                } elseif (in_array($lowerName, ['href', 'cite'], true)) {
                    $value = self::sanitizeUrl($value, '');
                } elseif (in_array($lowerName, ['src', 'poster'], true)) {
                    $value = self::sanitizeResourceUrl($value);
                } elseif ($lowerName === 'srcset') {
                    $value = self::sanitizeSrcset($value);
                } elseif ($lowerName === 'sizes') {
                    $value = strlen($value) <= 500 && preg_match('/^[a-z0-9\s(),.:%+\-\/]*$/i', $value) ? $value : '';
                } elseif ($tag === 'iframe' && in_array($lowerName, ['width', 'height'], true) && preg_match('/^\d{1,3}%$/', $value)) {
                    // Embed codes often fill their block: width="100%".
                } elseif ($lowerName === 'allow') {
                    $value = self::embedPermissions($value);
                } elseif ($lowerName === 'frameborder') {
                    $value = in_array($value, ['0', '1'], true) ? $value : '';
                } elseif ($lowerName === 'scrolling') {
                    $value = in_array(strtolower($value), ['auto', 'no', 'yes'], true) ? strtolower($value) : '';
                } elseif ($lowerName === 'referrerpolicy') {
                    $value = in_array(strtolower($value), self::REFERRER_POLICIES, true) ? strtolower($value) : '';
                } elseif ($lowerName === 'sandbox') {
                    // A sandbox only takes rights away: its valid words are kept, and an empty one is the strictest.
                    $value = implode(' ', array_filter(preg_split('/\s+/', strtolower($value)) ?: [], static function ($token) {
                        return preg_match('/^allow-[a-z-]+$/', $token) === 1;
                    }));
                } elseif (in_array($lowerName, ['width', 'height', 'colspan', 'rowspan', 'span', 'start'], true)) {
                    $value = ctype_digit($value) ? (string) min(10000, (int) $value) : '';
                } elseif ($lowerName === 'target') {
                    $value = in_array($value, ['_blank', '_self'], true) ? $value : '';
                } elseif (preg_match('/[\x00-\x1F\x7F]/', $value)) {
                    $value = '';
                }

                if ($tag === 'iframe' && $lowerName === 'src') {
                    // Embed codes written without a scheme, or before their site served https, still show.
                    if (strpos($value, '//') === 0) {
                        $value = 'https:' . $value;
                    } elseif (stripos($value, 'http://') === 0) {
                        $value = 'https://' . substr($value, 7);
                    }
                    if (!self::isAllowedEmbedUrl($value)) {
                        $value = '';
                    }
                }
                // An empty alt is kept: it marks a decorative picture, which screen readers then skip.
                if ($value === '' && !in_array($lowerName, ['allowfullscreen', 'alt', 'autoplay', 'controls', 'loop', 'muted', 'playsinline', 'reversed', 'sandbox'], true)) {
                    $node->removeAttribute($name);
                } else {
                    $node->setAttribute($name, $value);
                }
            }

            if ($tag === 'a' && $node->getAttribute('target') === '_blank') {
                $node->setAttribute('rel', 'noopener noreferrer');
            }
            if ($tag === 'iframe' && !$node->hasAttribute('src')) {
                $node->parentNode->removeChild($node);
            }
        };

        $children = [];
        foreach ($root->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            $sanitizeNode($child);
        }

        $result = '';
        foreach ($root->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }
        return $result;
    }

    private static function sanitizeResourceUrl($value)
    {
        $value = trim((string) $value);
        if ($value === '' || strpos($value, '\\') !== false || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            return '';
        }
        if ($value[0] === '/' || $value[0] === '.') {
            return $value;
        }
        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
        return $scheme === '' || in_array($scheme, ['http', 'https'], true) ? $value : '';
    }

    /**
     * Keep only srcset candidates made of a safe URL and a width or density
     * descriptor. URLs containing commas are dropped rather than guessed.
     */
    private static function sanitizeSrcset($srcset)
    {
        $candidates = [];
        foreach (explode(',', (string) $srcset) as $candidate) {
            $parts = preg_split('/\s+/', trim($candidate));
            if (!$parts || $parts[0] === '' || count($parts) > 2) {
                continue;
            }
            $url = self::sanitizeResourceUrl($parts[0]);
            $descriptor = $parts[1] ?? '';
            if ($url === '' || ($descriptor !== '' && !preg_match('/^\d+(?:\.\d+)?[wx]$/', $descriptor))) {
                continue;
            }
            $candidates[] = trim($url . ' ' . $descriptor);
            if (count($candidates) >= 20) {
                break;
            }
        }

        return implode(', ', $candidates);
    }

    private static function sanitizeStyle($style)
    {
        $style = preg_replace('/[\x00-\x1F\x7F]/', '', (string) $style);
        if (
            strlen($style) > 2000
            || preg_match('/(?:expression\s*\(|url\s*\(|@import|behavior\s*:|-moz-binding|[\\{}<>@]|\/\*)/i', $style)
        ) {
            return '';
        }

        $allowedProperties = [
            'aspect-ratio', 'background-color', 'border', 'border-bottom', 'border-color',
            'border-left', 'border-radius', 'border-right', 'border-style', 'border-top',
            'border-width', 'clear', 'color', 'display', 'float', 'font-family', 'font-size',
            'font-style', 'font-weight', 'height', 'letter-spacing', 'line-height',
            'list-style-position', 'list-style-type', 'margin', 'margin-bottom', 'margin-left',
            'margin-right', 'margin-top', 'max-height', 'max-width', 'min-height', 'min-width',
            'object-fit', 'opacity', 'overflow', 'padding', 'padding-bottom', 'padding-left',
            'padding-right', 'padding-top', 'text-align', 'text-decoration', 'text-indent',
            'text-transform', 'vertical-align', 'white-space', 'width', 'word-break'
        ];
        $declarations = [];
        foreach (explode(';', $style) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2) {
                continue;
            }
            $property = strtolower(trim($parts[0]));
            $value = trim($parts[1]);
            if (
                !in_array($property, $allowedProperties, true)
                || $value === ''
                || strlen($value) > 200
                || preg_match('/[\x00-\x1F\x7F\\{}<>@]/', $value)
            ) {
                continue;
            }
            $declarations[] = $property . ': ' . $value;
        }

        return implode('; ', $declarations);
    }

    /**
     * An embed shows a page of another site: a map, a video, a form, a calendar, a widget of reviews or news…
     * Any https address is kept, as the Embed and Map blocks of the page builder and the sites of version 7 use
     * them: the page shown stays in its own origin, out of reach of this page and of its cookies. What would run
     * in the site itself never gets through: scripts, srcdoc, javascript: and data: addresses.
     */
    private static function isAllowedEmbedUrl($url)
    {
        $parts = parse_url((string) $url);
        return is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && (string) ($parts['host'] ?? '') !== ''
            && !isset($parts['user']);
    }

    /**
     * The features that an embed may use, from its allow attribute: those of players and viewers. The camera,
     * the microphone, the location or a payment are never handed to another site: the browser would ask the
     * visitor for them in the name of this one.
     */
    private static function embedPermissions($allow)
    {
        $features = [];
        foreach (explode(';', strtolower((string) $allow)) as $directive) {
            $words = preg_split('/\s+/', trim($directive)) ?: [];
            $feature = $words[0] ?? '';
            if (in_array($feature, self::EMBED_FEATURES, true)) {
                $features[$feature] = $feature;
            }
        }

        return implode('; ', $features);
    }
}
