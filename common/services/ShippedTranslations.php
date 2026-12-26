<?php

namespace DevCarl\Common\Services;

/**
 * Translations of the examples the package ships (setup/db.sql), for a site
 * that adds a language after its installation: a row the owner left as it was
 * installed takes the text the package ships in the new language instead of a
 * copy of the main language; a text of his own stays a copy.
 *
 * The file is read once per request, on first use. Without it, or with an
 * unreadable one, there is no translation, never an error.
 */
final class ShippedTranslations
{
    /** MySQL escapes of a string between quotes; any other escaped character stands for itself. */
    private const ESCAPES = ['0' => "\0", 'b' => "\x08", 'n' => "\n", 'r' => "\r", 't' => "\t", 'Z' => "\x1A", '%' => '\\%', '_' => '\\_'];

    /** @var array<string,self> Instances by file, for the request. */
    private static $instances = [];

    /** @var string */
    private $file;
    /** @var array<string,array<int,array<string,array<string,mixed>>>>|null Table => id => language tag => row, null until read. */
    private $rows;

    public function __construct(string $file)
    {
        $this->file = $file;
    }

    /**
     * Translations of the package the site runs.
     */
    public static function fromPackage(): self
    {
        $file = (defined('SYSBASE') ? SYSBASE : dirname(__DIR__, 2) . '/') . 'setup/db.sql';

        return self::$instances[$file] ?? (self::$instances[$file] = new self($file));
    }

    /**
     * Row to write in the language $toTag from the row of the site in the
     * language $fromTag: each column the owner left as the package ships it
     * (a string between quotes there, in the row of the same id) takes the
     * text the package ships in $toTag. The other columns, and a row the
     * package does not ship in both languages, stay a copy; the id and the
     * language never change.
     *
     * @param array<string,mixed> $siteRow
     * @return array<string,mixed>
     */
    public function translate(string $table, array $siteRow, string $fromTag, string $toTag): array
    {
        $shipped = $this->load()[$table][(int) ($siteRow['id'] ?? 0)] ?? [];
        $from = $shipped[$fromTag] ?? null;
        $to = $shipped[$toTag] ?? null;
        if ($from === null || $to === null || $fromTag === $toTag) {
            return $siteRow;
        }

        foreach ($siteRow as $column => $value) {
            if (
                $column !== 'id'
                && $column !== 'lang'
                && is_scalar($value)
                && is_string($from[$column] ?? null)
                && is_string($to[$column] ?? null)
                && self::sameText((string) $value, $from[$column])
            ) {
                $siteRow[$column] = $to[$column];
            }
        }

        return $siteRow;
    }

    /**
     * Tables whose rows the package ships by language.
     *
     * @return string[]
     */
    public function tables(): array
    {
        return array_keys($this->load());
    }

    /**
     * Rows the package ships in a table for a language, by id.
     *
     * @return array<int,array<string,mixed>>
     */
    public function rows(string $table, string $tag): array
    {
        $rows = [];
        foreach ($this->load()[$table] ?? [] as $id => $languages) {
            if (isset($languages[$tag])) {
                $rows[$id] = $languages[$tag];
            }
        }

        return $rows;
    }

    /**
     * Rows of the statements INSERT INTO `table` (`column`, …) VALUES (…), (…);
     * of a SQL file, by table, each value read as MySQL reads it: a string
     * between quotes unescaped, NULL as null, a number as an int or a float,
     * any other bare word (INSTALL_DATE, a function) as a one-item array that
     * holds it. Comments are skipped as the installer skips them; a statement
     * without its list of columns, or a row of another length, is left out.
     *
     * @return array<string,array<int,array<string,mixed>>>
     */
    public static function parse(string $sql): array
    {
        $tables = [];
        foreach (self::statements($sql) as $statement) {
            if (!preg_match('/^INSERT\s+(?:IGNORE\s+)?INTO\s+`?([A-Za-z_][A-Za-z0-9_]*)`?\s*\(([^()]*)\)\s*VALUES\s*/i', $statement, $match)) {
                continue;
            }
            $columns = array_map(static function (string $column): string {
                return trim($column, " \t\r\n`");
            }, explode(',', $match[2]));
            foreach (self::tuples($statement, strlen($match[0])) as $values) {
                if (count($values) === count($columns)) {
                    $tables[$match[1]][] = array_combine($columns, $values);
                }
            }
        }

        return $tables;
    }

    /**
     * @return array<string,array<int,array<string,array<string,mixed>>>>
     */
    private function load(): array
    {
        if ($this->rows !== null) {
            return $this->rows;
        }
        $this->rows = [];
        $sql = is_file($this->file) && is_readable($this->file) ? file_get_contents($this->file) : false;
        if (!is_string($sql)) {
            return $this->rows;
        }

        $tables = self::parse($sql);
        // The lang column holds the id of a language of the file: its tag names it on any site.
        $tags = [];
        foreach ($tables['pm_lang'] ?? [] as $language) {
            if (is_int($language['id'] ?? null) && is_string($language['tag'] ?? null) && $language['tag'] !== '') {
                $tags[$language['id']] = $language['tag'];
            }
        }
        foreach ($tables as $table => $rows) {
            foreach ($rows as $row) {
                $id = $row['id'] ?? null;
                $lang = $row['lang'] ?? null;
                if (is_int($id) && is_int($lang) && isset($tags[$lang])) {
                    $this->rows[$table][$id][$tags[$lang]] = $row;
                }
            }
        }

        return $this->rows;
    }

    /**
     * A value the owner left as shipped, line endings aside (a file checked
     * out with other line endings, an editor that writes others).
     */
    private static function sameText(string $siteValue, string $shipped): bool
    {
        return $siteValue === $shipped
            || str_replace("\r\n", "\n", $siteValue) === str_replace("\r\n", "\n", $shipped);
    }

    /**
     * Statements of a SQL file without their comments, split at the semicolons
     * out of the strings, as the installer splits them.
     *
     * @return string[]
     */
    private static function statements(string $sql): array
    {
        $statements = [];
        $statement = '';
        $length = strlen($sql);
        $i = 0;
        while ($i < $length) {
            $run = strcspn($sql, ";'\"-#/", $i);
            $statement .= substr($sql, $i, $run);
            $i += $run;
            if ($i >= $length) {
                break;
            }
            $char = $sql[$i];
            $next = $sql[$i + 1] ?? '';
            if ($char === ';') {
                if (trim($statement) !== '') {
                    $statements[] = trim($statement);
                }
                $statement = '';
                $i++;
            } elseif ($char === '#' || ($char === '-' && $next === '-')) {
                $i += strcspn($sql, "\r\n", $i);
            } elseif ($char === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i = $end === false ? $length : $end + 2;
                $statement .= ' ';
            } elseif ($char === "'" || $char === '"') {
                $end = self::stringEnd($sql, $i);
                $statement .= substr($sql, $i, $end - $i);
                $i = $end;
            } else {
                $statement .= $char;
                $i++;
            }
        }
        if (trim($statement) !== '') {
            $statements[] = trim($statement);
        }

        return $statements;
    }

    /**
     * Values of the rows (…), (…) that start at $offset of a statement. The
     * reading stops at the first malformed row.
     *
     * @return array<int,array<int,mixed>>
     */
    private static function tuples(string $statement, int $offset): array
    {
        $rows = [];
        $length = strlen($statement);
        $i = $offset + strspn($statement, " \t\r\n", $offset);
        while (($statement[$i] ?? '') === '(') {
            $i++;
            $values = [];
            do {
                $i += strspn($statement, " \t\r\n", $i);
                $char = $statement[$i] ?? '';
                if ($char === "'" || $char === '"') {
                    $end = self::stringEnd($statement, $i);
                    $values[] = self::unescape(substr($statement, $i + 1, $end - $i - 2), $char);
                    $i = $end;
                } else {
                    // A bare word, up to the comma or the parenthesis that ends it (a function keeps its arguments).
                    $start = $i;
                    $depth = 0;
                    while ($i < $length && ($depth > 0 || ($statement[$i] !== ',' && $statement[$i] !== ')'))) {
                        if ($statement[$i] === "'" || $statement[$i] === '"') {
                            $i = self::stringEnd($statement, $i);
                            continue;
                        }
                        $depth += $statement[$i] === '(' ? 1 : ($statement[$i] === ')' ? -1 : 0);
                        $i++;
                    }
                    $values[] = self::bare(trim(substr($statement, $start, $i - $start)));
                }
                $i += strspn($statement, " \t\r\n", $i);
                $char = $statement[$i] ?? '';
                if ($char !== ',' && $char !== ')') {
                    return $rows;
                }
                $i++;
            } while ($char === ',');
            $rows[] = $values;
            $i += strspn($statement, " \t\r\n", $i);
            if (($statement[$i] ?? '') !== ',') {
                break;
            }
            $i += 1 + strspn($statement, " \t\r\n", $i + 1);
        }

        return $rows;
    }

    /**
     * Position just after the string opened at $start: after its closing
     * quote, or the end of the text when it has none.
     */
    private static function stringEnd(string $sql, int $start): int
    {
        $quote = $sql[$start];
        $length = strlen($sql);
        $i = $start + 1;
        while ($i < $length) {
            $i += strcspn($sql, $quote . '\\', $i);
            if ($i >= $length) {
                break;
            }
            if ($sql[$i] === '\\' || ($sql[$i + 1] ?? '') === $quote) {
                // An escaped character, or a doubled quote.
                $i += 2;
                continue;
            }

            return $i + 1;
        }

        return $length;
    }

    private static function unescape(string $value, string $quote): string
    {
        return (string) preg_replace_callback('/\\\\(.)|' . $quote . $quote . '/s', static function (array $match) use ($quote): string {
            return isset($match[1]) ? (self::ESCAPES[$match[1]] ?? $match[1]) : $quote;
        }, $value);
    }

    /**
     * @return int|float|array{0:string}|null
     */
    private static function bare(string $token)
    {
        if (strcasecmp($token, 'NULL') === 0) {
            return null;
        }
        if (preg_match('/^[+-]?\d+$/', $token)) {
            return (int) $token;
        }

        return is_numeric($token) ? (float) $token : [$token];
    }
}
