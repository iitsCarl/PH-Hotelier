<?php

namespace DevCarl\Common\Services;

use DevCarl\Common\Utils\DateUtils;
use DevCarl\Common\Utils\HtmlUtils;
use PDO;

/**
 * The custom fields as the site reads them, in the language of the page: $article->field('price') and
 * $article->fields() (Content). The first call for a module reads its fields and the values of all its items in two
 * queries; the other items of the request, those of a list included, read them from memory.
 *
 * A value is the raw text stored, never escaped: "12.5" for a number, "https://…" for a link, "2026-12-03" for a
 * date, "1" for a ticked box, the option chosen for a list; null when the field is empty, unknown or not translated
 * into the language. html() gives it escaped and formatted, as the default theme shows it.
 */
final class CustomFieldValues
{
    /** @var \WeakMap<PDO,array<int,self>>|null Readers by connection and language. */
    private static $readers;

    /** @var PDO */
    private $db;
    /** @var int */
    private $lang;
    /** @var int */
    private $defaultLang;
    /** @var array<string,array<string,array>> Definitions by module and name. */
    private $definitions = [];
    /** @var array<string,array<int,array<int,array<int,string>>>> Values by module, item, field and language. */
    private $values = [];

    private function __construct(PDO $db, int $lang, int $defaultLang)
    {
        $this->db = $db;
        $this->lang = $lang;
        $this->defaultLang = $defaultLang;
    }

    /**
     * The reader of a connection, in the language of the page unless another is given.
     *
     * @param PDO|mixed $db
     */
    public static function of($db, ?int $lang = null): ?self
    {
        if (!$db instanceof PDO) {
            return null;
        }
        $lang = $lang ?? (defined('PMS_LANG_ID') ? (int) PMS_LANG_ID : 0);
        $defaultLang = defined('PMS_DEFAULT_LANG') ? (int) PMS_DEFAULT_LANG : $lang;
        if (self::$readers === null) {
            self::$readers = new \WeakMap();
        }
        $readers = self::$readers[$db] ?? [];
        if (!isset($readers[$lang])) {
            $readers[$lang] = new self($db, $lang, $defaultLang);
            self::$readers[$db] = $readers;
        }

        return $readers[$lang];
    }

    /**
     * Read again on the next call (after a change in the same request).
     */
    public static function forget($db): void
    {
        if (self::$readers !== null && $db instanceof PDO) {
            unset(self::$readers[$db]);
        }
    }

    /**
     * The value of a field of an item, null when it is empty.
     */
    public function value(string $module, int $itemId, string $name): ?string
    {
        $definition = $this->definitions($module)[$name] ?? null;
        if ($definition === null) {
            return null;
        }
        $value = $this->values[$module][$itemId][$definition['id']][$definition['multi'] ? $this->lang : 0] ?? null;

        return $value === null || $value === '' ? null : $value;
    }

    /**
     * Every field of a module with the value of an item, in their order.
     *
     * @return array<string,array{label: string, type: string, value: ?string, shown: bool, unit: string}>
     */
    public function fields(string $module, int $itemId): array
    {
        $fields = [];
        foreach ($this->definitions($module) as $name => $definition) {
            $fields[$name] = [
                'label' => (string) CustomFields::pick($definition['label'], $this->lang, $this->defaultLang, $name),
                'type' => $definition['type'],
                'value' => $this->value($module, $itemId, $name),
                'shown' => $definition['shown'],
                'unit' => $definition['unit']
            ];
        }

        return $fields;
    }

    /**
     * A value escaped and formatted for a page: a link as a link, a date in the format of the site, a number in the
     * notation of the language with its unit, a long text with its line breaks, a box as yes or no ($yesNo, the
     * words in the language of the page). Empty for an empty field, except a box, which says no.
     *
     * @param array{type: string, value: ?string, unit?: string} $field An entry of fields().
     * @param string[] $yesNo
     */
    public static function html(array $field, array $yesNo = ['Yes', 'No']): string
    {
        $value = $field['value'] ?? null;
        $type = (string) ($field['type'] ?? 'text');
        if ($type === 'checkbox') {
            return HtmlUtils::escape((string) ($value === '1' ? ($yesNo[0] ?? 'Yes') : ($yesNo[1] ?? 'No')));
        }
        if ($value === null || $value === '') {
            return '';
        }

        switch ($type) {
            case 'textarea':
                return nl2br(HtmlUtils::escape($value), false);

            case 'number':
                $number = self::formatNumber($value);
                $unit = trim((string) ($field['unit'] ?? ''));
                return HtmlUtils::escape($unit !== '' ? $number . "\u{00A0}" . $unit : $number);

            case 'url':
                $url = HtmlUtils::sanitizeUrl($value);
                if ($url === '#') {
                    return HtmlUtils::escape($value);
                }
                $external = preg_match('#^https?://#i', $url) === 1 && !self::isOwnHost($url);
                $text = preg_replace('#^(https?://|mailto:|tel:)#i', '', $value);
                $text = rtrim((string) preg_replace('#^www\.#i', '', (string) $text), '/');
                if (function_exists('mb_strlen') && mb_strlen($text) > 60) {
                    $text = mb_substr($text, 0, 57) . '…';
                }
                return '<a href="' . HtmlUtils::escape($url) . '"'
                    . ($external ? ' target="_blank" rel="noopener"' : '') . '>' . HtmlUtils::escape($text) . '</a>';

            case 'date':
                $timestamp = strtotime($value . ' 00:00:00 UTC');
                if ($timestamp === false) {
                    return HtmlUtils::escape($value);
                }
                $format = defined('PMS_DATE_FORMAT') && !(defined('PMS_RTL_DIR') && PMS_RTL_DIR)
                    ? (string) PMS_DATE_FORMAT
                    : '%F';
                $formatted = DateUtils::strftime($format, $timestamp, true);
                return HtmlUtils::escape($formatted !== '' ? $formatted : $value);

            default:
                return HtmlUtils::escape($value);
        }
    }

    /**
     * A number in the notation of the language of the page ("1 234,5" in French), as stored without intl.
     */
    public static function formatNumber(string $value): string
    {
        if (!is_numeric($value)) {
            return $value;
        }
        if (class_exists('\NumberFormatter')) {
            $locale = defined('PMS_LOCALE') ? (string) PMS_LOCALE : (string) setlocale(LC_NUMERIC, 0);
            $locale = (string) preg_replace('/\..*$/', '', str_replace('-', '_', $locale));
            $formatter = new \NumberFormatter($locale !== '' && $locale !== 'C' ? $locale : 'en_GB', \NumberFormatter::DECIMAL);
            $decimals = strpos($value, '.') !== false ? strlen(substr($value, strpos($value, '.') + 1)) : 0;
            $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
            $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, $decimals);
            $formatted = $formatter->format((float) $value);
            if (is_string($formatted) && $formatted !== '') {
                return $formatted;
            }
        }

        return $value;
    }

    private static function isOwnHost(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $own = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));

        return $host !== '' && $own !== '' && preg_replace('/^www\./', '', $host) === preg_replace('/^www\./', '', $own);
    }

    /**
     * @return array<string,array> Definitions of a module by name; its values are read along.
     */
    private function definitions(string $module): array
    {
        if (!isset($this->definitions[$module])) {
            $this->definitions[$module] = [];
            $this->values[$module] = [];
            $store = new CustomFields($this->db);
            foreach ($store->definitions($module) as $definition) {
                $this->definitions[$module][$definition['name']] = $definition;
            }
            if ($this->definitions[$module] !== []) {
                $this->values[$module] = $store->values($module, null, array_unique([0, $this->lang]));
            }
        }

        return $this->definitions[$module];
    }
}
