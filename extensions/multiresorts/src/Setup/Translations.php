<?php

namespace DevCarl\Extensions\Multiresorts\Setup;

use PDO;

/**
 * The languages the extension writes in English, in their own words. Its migrations and its demo content write
 * French and English, and English for every other language; translations/<tag>.json gives, table by table and
 * column by column, each English value with its translation (ar.json: the Arabic that DevCarl CMS ships). Only a
 * value still copied changes: the same as in English, or as in the main language, from which DevCarl CMS fills a
 * language added in the administration. A text the site wrote stays as it is, and nothing is added or removed.
 *
 * Applied by migration 0081 and by every later migration that adds texts or content, after the demo catalogue
 * installed from the dashboard, after the edition put its words on the site, and to a language added in the
 * administration (action language.completed of DevCarl CMS; an older core never dispatches it). A missing or broken
 * catalogue translates nothing, and a failure never stops a migration nor a request.
 */
final class Translations
{
    /** Tag of the language the others are copied from: the keys of the catalogues. */
    public const SOURCE = 'en';

    /** Columns of the tables of translations that hold no text to translate (tools/demo-translations.php, tests/fresh/untranslated.php). */
    public const TECHNICAL = ['alias', 'file', 'url', 'type', 'class', 'pos', 'pages', 'users', 'show_langs', 'hide_langs', 'robots'];

    /** Types of the columns of text (information_schema.COLUMNS.DATA_TYPE). */
    public const TEXT_TYPES = ['char', 'varchar', 'tinytext', 'text', 'mediumtext', 'longtext'];

    /** Names a catalogue may give: the tables of the site, their columns. */
    private const TABLE = '/^pm_[a-z0-9_]+$/';
    private const COLUMN = '/^[a-z][a-z0-9_]*$/';

    /** @var PDO|false */
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    /** language.completed action of DevCarl CMS: a language added in the administration, once it has its rows. */
    public function completed($langId = null): void
    {
        if ($this->db instanceof PDO && (int) $langId > 0) {
            self::apply($this->db, (int) $langId);
        }
    }

    /**
     * Translates the values still copied in every language that has a catalogue, or in the language given only.
     *
     * @return int The values translated.
     */
    public static function apply(PDO $db, ?int $langId = null): int
    {
        $count = 0;
        $mode = $db->getAttribute(PDO::ATTR_ERRMODE);
        try {
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $languages = self::languages($db);
            $english = self::find($languages, self::SOURCE);
            $main = null;
            foreach ($languages as $id => $language) {
                if ($language['main']) {
                    $main = $id;
                    break;
                }
            }
            $tables = null;
            foreach ($languages as $id => $language) {
                if (($langId !== null && $id !== $langId) || $language['tag'] === self::SOURCE) {
                    continue;
                }
                $catalog = self::catalog($language['tag']);
                if ($catalog === []) {
                    continue;
                }
                $tables = $tables ?? self::tables($db);
                foreach ($catalog as $table => $columns) {
                    if (isset($tables[$table])) {
                        $count += self::translateTable($db, $table, $tables[$table], $columns, $id, $english, $main === $id ? null : $main);
                    }
                }
            }
        } catch (\Throwable $exception) {
            error_log('Multi Resorts: translations not applied: ' . $exception->getMessage());
        } finally {
            $db->setAttribute(PDO::ATTR_ERRMODE, $mode);
        }

        return $count;
    }

    /**
     * The columns of a row to translate: those of the catalogue whose value is still the copy of the English row of
     * the same item, or of the row of the main language, and whose English value has a translation. A value the site
     * changed, or left empty, stays; so do the key of the row and the English row itself. On a site without English,
     * the value of the row stands for it: a shipped English text is a copy.
     *
     * @param array<string,mixed> $row Row of the language.
     * @param array<string,mixed>|null $english English row of the same item, null without one.
     * @param array<string,mixed>|null $main Row of the main language of the same item, null without one.
     * @param array<string,array<string,string>> $catalog Column => English value => translation.
     * @return array<string,string> Column => translation.
     */
    public static function changes(array $row, ?array $english, ?array $main, array $catalog): array
    {
        $same = static function (?array $other) use ($row): bool {
            return $other !== null && isset($other['lang'], $row['lang']) && (string) $other['lang'] === (string) $row['lang'];
        };
        if ($same($english)) {
            return [];
        }
        if ($same($main)) {
            $main = null;
        }
        $changes = [];
        foreach ($catalog as $column => $entries) {
            $column = (string) $column;
            if ($column === 'id' || $column === 'lang' || !is_array($entries) || !isset($row[$column]) || !is_scalar($row[$column])) {
                continue;
            }
            $value = (string) $row[$column];
            if ($english === null) {
                $source = $value;
            } elseif (isset($english[$column]) && is_scalar($english[$column])) {
                $source = (string) $english[$column];
            } else {
                continue;
            }
            $translation = $entries[$source] ?? null;
            if ($value === '' || $source === '' || !is_string($translation) || $translation === '' || $translation === $value) {
                continue;
            }
            if ($value === $source || ($main !== null && isset($main[$column]) && is_scalar($main[$column]) && $value === (string) $main[$column])) {
                $changes[$column] = $translation;
            }
        }

        return $changes;
    }

    /**
     * The catalogue of a language (its tag, "ar" or "ar-SA"), from translations/<tag>.json of the extension: empty
     * when it has none or when the file is not valid JSON.
     *
     * @return array<string,array<string,array<string,string>>> Table => column => English value => translation.
     */
    public static function catalog(string $tag, ?string $directory = null): array
    {
        $tag = strtolower(substr($tag, 0, 2));
        if (preg_match('/^[a-z]{2}$/', $tag) !== 1) {
            return [];
        }
        $file = ($directory ?? dirname(__DIR__, 2) . '/translations') . '/' . $tag . '.json';
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return is_array($data) ? self::normalize($data) : [];
    }

    /**
     * What a catalogue holds that can be applied: tables of the site (pm_…), their columns but the key of a row
     * (id, lang), English values with a translation that is a text.
     *
     * @param array<mixed> $data Decoded catalogue.
     * @return array<string,array<string,array<string,string>>>
     */
    public static function normalize(array $data): array
    {
        $catalog = [];
        foreach ($data as $table => $columns) {
            if (!is_string($table) || preg_match(self::TABLE, $table) !== 1 || !is_array($columns)) {
                continue;
            }
            foreach ($columns as $column => $entries) {
                if (!is_string($column) || preg_match(self::COLUMN, $column) !== 1 || in_array($column, ['id', 'lang'], true) || !is_array($entries)) {
                    continue;
                }
                foreach ($entries as $english => $translation) {
                    if ((string) $english !== '' && is_string($translation) && $translation !== '') {
                        $catalog[$table][$column][(string) $english] = $translation;
                    }
                }
            }
        }

        return $catalog;
    }

    /**
     * The tables of translations of the site: those whose primary key holds the language (as DevCarl CMS tells them:
     * pm_booking, keyed by its id alone, is no translation), with the other columns of their key and the type of
     * each column.
     *
     * @return array<string,array{key:string[],columns:array<string,string>}>
     */
    public static function tables(PDO $db): array
    {
        $keys = [];
        $primary = $db->query(
            "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'PRIMARY'"
            . ' ORDER BY TABLE_NAME, ORDINAL_POSITION'
        )->fetchAll(PDO::FETCH_NUM);
        foreach ($primary as [$table, $column]) {
            $keys[(string) $table][] = (string) $column;
        }
        $tables = [];
        foreach ($keys as $table => $columns) {
            if (preg_match(self::TABLE, (string) $table) === 1 && in_array('lang', $columns, true) && count($columns) > 1) {
                $tables[(string) $table] = ['key' => array_values(array_diff($columns, ['lang'])), 'columns' => []];
            }
        }
        $columns = $db->query(
            'SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME, ORDINAL_POSITION'
        )->fetchAll(PDO::FETCH_NUM);
        foreach ($columns as [$table, $column, $type]) {
            if (isset($tables[(string) $table])) {
                $tables[(string) $table]['columns'][(string) $column] = strtolower((string) $type);
            }
        }

        return $tables;
    }

    /**
     * The columns of a table of translations that hold words to translate: of text, out of its key and of the
     * technical columns (addresses, files, positions, lists of pages or of languages).
     *
     * @param array{key:string[],columns:array<string,string>} $table
     * @return string[]
     */
    public static function textColumns(array $table): array
    {
        $texts = [];
        foreach ($table['columns'] as $column => $type) {
            if (in_array($type, self::TEXT_TYPES, true) && !in_array($column, self::TECHNICAL, true)
                && !in_array($column, $table['key'], true) && $column !== 'lang' && preg_match(self::COLUMN, $column) === 1) {
                $texts[] = $column;
            }
        }

        return $texts;
    }

    /**
     * @return array<int,array{tag:string,main:bool}> The languages of the site by id, the main one first, each with
     *     its tag of two letters.
     */
    public static function languages(PDO $db): array
    {
        $languages = [];
        foreach ($db->query('SELECT id, tag, `main` FROM pm_lang ORDER BY `main` DESC, `rank`, id')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $languages[(int) $row['id']] = ['tag' => strtolower(substr((string) $row['tag'], 0, 2)), 'main' => (int) $row['main'] === 1];
        }

        return $languages;
    }

    /**
     * @param array<int,array{tag:string,main:bool}> $languages
     * @return int|null The first language of a tag, null when the site has none.
     */
    public static function find(array $languages, string $tag): ?int
    {
        foreach ($languages as $id => $language) {
            if ($language['tag'] === $tag) {
                return (int) $id;
            }
        }

        return null;
    }

    public static function quote(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }

    /**
     * Translates the rows of a language in a table.
     *
     * @param array{key:string[],columns:array<string,string>} $table
     * @param array<string,array<string,string>> $catalog
     */
    private static function translateTable(PDO $db, string $name, array $table, array $catalog, int $lang, ?int $english, ?int $main): int
    {
        $columns = array_values(array_filter(array_keys(array_intersect_key($catalog, $table['columns'])), static function ($column) use ($table): bool {
            return in_array($table['columns'][$column], self::TEXT_TYPES, true) && !in_array($column, $table['key'], true) && $column !== 'lang';
        }));
        if ($columns === []) {
            return 0;
        }
        $catalog = array_intersect_key($catalog, array_flip($columns));
        $languages = array_values(array_unique(array_filter([$lang, $english, $main], static function ($id): bool {
            return $id !== null;
        })));
        $params = [];
        foreach ($languages as $index => $id) {
            $params[':lang' . $index] = $id;
        }
        $select = $db->prepare(
            'SELECT ' . implode(', ', array_map([self::class, 'quote'], array_merge($table['key'], ['lang'], $columns)))
            . ' FROM ' . self::quote($name) . ' WHERE `lang` IN (' . implode(', ', array_keys($params)) . ')'
        );
        $select->execute($params);
        $rows = [];
        foreach ($select->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $item = implode("\0", array_map(static function (string $column) use ($row): string {
                return (string) $row[$column];
            }, $table['key']));
            $rows[(int) $row['lang']][$item] = $row;
        }

        $count = 0;
        $statements = [];
        $started = false;
        try {
            $started = !$db->inTransaction() && $db->beginTransaction();
            foreach ($rows[$lang] ?? [] as $item => $row) {
                $changes = self::changes(
                    $row,
                    $english !== null ? ($rows[$english][$item] ?? null) : null,
                    $main !== null ? ($rows[$main][$item] ?? null) : null,
                    $catalog
                );
                if ($changes === []) {
                    continue;
                }
                $signature = implode(',', array_keys($changes));
                if (!isset($statements[$signature])) {
                    $set = [];
                    foreach (array_keys($changes) as $index => $column) {
                        $set[] = self::quote($column) . ' = :value' . $index;
                    }
                    $where = [];
                    foreach ($table['key'] as $index => $column) {
                        $where[] = self::quote($column) . ' = :key' . $index;
                    }
                    $statements[$signature] = $db->prepare(
                        'UPDATE ' . self::quote($name) . ' SET ' . implode(', ', $set) . ' WHERE ' . implode(' AND ', $where) . ' AND `lang` = :lang'
                    );
                }
                $params = [':lang' => $lang];
                foreach (array_values($changes) as $index => $value) {
                    $params[':value' . $index] = $value;
                }
                foreach ($table['key'] as $index => $column) {
                    $params[':key' . $index] = $row[$column];
                }
                $statements[$signature]->execute($params);
                $count += count($changes);
            }
            if ($started) {
                $db->commit();
            }
        } catch (\Throwable $exception) {
            if ($started && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }

        return $count;
    }
}
