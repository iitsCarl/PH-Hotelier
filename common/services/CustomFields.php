<?php

namespace DevCarl\Common\Services;

use PDO;

/**
 * Custom fields of the pages and the articles, and of every module whose config.xml sets customfields="1": the
 * fields an administrator adds to the form of the module (Articles › Custom fields), without changing its table.
 *
 * pm_custom_field holds the definitions: the module, an identifier (the name a theme reads, set once), a type, the
 * label in each language (JSON, by id of language), a help text for the editors, the options of a list (JSON, by id
 * of language), the unit of a number, whether the value differs from one language to another (multi), whether the
 * default theme shows it on the page (shown) and its position. pm_custom_field_value holds one row for each field,
 * item and language: language 0 for a field that is not translated. An empty value has no row.
 *
 * A fresh install creates both tables (setup/db.sql); an updated site gets them the first time the screen of the
 * fields is opened, or before an import (ensureSchema()). Until then, a module simply has no custom field.
 *
 * The site reads the values through CustomFieldValues ($article->field('price')).
 */
final class CustomFields
{
    /** Types, in the order of the screen. */
    public const TYPES = ['text', 'textarea', 'number', 'url', 'date', 'checkbox', 'select'];
    /** Types translated by default: a number, a date or a yes/no is the same in every language. */
    public const TRANSLATED_TYPES = ['text', 'textarea', 'url', 'select'];
    public const NAME_PATTERN = '/^[a-z][a-z0-9_]{0,63}$/';
    public const MAX_LABEL = 120;
    public const MAX_HELP = 500;
    public const MAX_UNIT = 20;
    public const MAX_OPTIONS = 100;
    private const MAX_LENGTHS = ['text' => 1000, 'textarea' => 65000, 'url' => 2000, 'select' => 255];

    private const MYSQL_SCHEMA = [
        'CREATE TABLE IF NOT EXISTS pm_custom_field('
        . '`id` int NOT NULL AUTO_INCREMENT,'
        . '`module` varchar(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,'
        . '`name` varchar(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,'
        . '`type` varchar(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,'
        . '`label` text NOT NULL,'
        . '`help` text NOT NULL,'
        . '`options` text NOT NULL,'
        . '`unit` varchar(20) NOT NULL DEFAULT \'\','
        . '`multi` tinyint NOT NULL DEFAULT 0,'
        . '`shown` tinyint NOT NULL DEFAULT 1,'
        . '`rank` int NOT NULL DEFAULT 0,'
        . '`updated_at` int NOT NULL DEFAULT 0,'
        . 'PRIMARY KEY (`id`),'
        . 'UNIQUE KEY `custom_field_name` (`module`, `name`)'
        . ') ENGINE=INNODB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS pm_custom_field_value('
        . '`id_field` int NOT NULL,'
        . '`id_item` int NOT NULL,'
        . '`lang` int NOT NULL DEFAULT 0,'
        . '`value` mediumtext NOT NULL,'
        . 'PRIMARY KEY (`id_field`, `id_item`, `lang`),'
        . 'KEY `custom_field_value_item` (`id_item`),'
        . 'CONSTRAINT `custom_field_value_field` FOREIGN KEY (`id_field`) REFERENCES pm_custom_field(`id`) ON DELETE CASCADE'
        . ') ENGINE=INNODB DEFAULT CHARSET=utf8mb4'
    ];

    private const SQLITE_SCHEMA = [
        'CREATE TABLE IF NOT EXISTS pm_custom_field (`id` INTEGER PRIMARY KEY AUTOINCREMENT, `module` TEXT NOT NULL,'
        . ' `name` TEXT NOT NULL, `type` TEXT NOT NULL, `label` TEXT NOT NULL, `help` TEXT NOT NULL,'
        . ' `options` TEXT NOT NULL, `unit` TEXT NOT NULL DEFAULT \'\', `multi` INTEGER NOT NULL DEFAULT 0,'
        . ' `shown` INTEGER NOT NULL DEFAULT 1, `rank` INTEGER NOT NULL DEFAULT 0,'
        . ' `updated_at` INTEGER NOT NULL DEFAULT 0, UNIQUE (`module`, `name`))',
        'CREATE TABLE IF NOT EXISTS pm_custom_field_value (`id_field` INTEGER NOT NULL'
        . ' REFERENCES pm_custom_field(`id`) ON DELETE CASCADE, `id_item` INTEGER NOT NULL,'
        . ' `lang` INTEGER NOT NULL DEFAULT 0, `value` TEXT NOT NULL, PRIMARY KEY (`id_field`, `id_item`, `lang`))',
        'CREATE INDEX IF NOT EXISTS custom_field_value_item ON pm_custom_field_value (`id_item`)'
    ];

    /** @var \WeakMap<PDO,bool>|null Whether the tables exist, by connection. */
    private static $available;

    /** @var PDO|mixed */
    private $db;

    /**
     * @param PDO|mixed $db Database connection (a hook listener receives the connection of the site).
     */
    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * Create the tables when they are missing. In MySQL, a CREATE TABLE commits the open transaction: call it
     * before starting one.
     */
    public function ensureSchema(): bool
    {
        if (!$this->db instanceof PDO) {
            return false;
        }
        if ($this->isAvailable()) {
            return true;
        }

        $sqlite = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
        foreach ($sqlite ? self::SQLITE_SCHEMA : self::MYSQL_SCHEMA as $statement) {
            try {
                if ($this->db->exec($statement) === false) {
                    error_log('Unable to create a table of the custom fields.');
                }
            } catch (\PDOException $exception) {
                error_log('Unable to create a table of the custom fields: ' . $exception->getMessage());
            }
        }
        unset(self::$available[$this->db]);

        return $this->isAvailable();
    }

    /**
     * Whether both tables exist, read once for each connection. A missing table only means that no field exists.
     */
    public function isAvailable(): bool
    {
        if (!$this->db instanceof PDO) {
            return false;
        }
        if (self::$available === null) {
            self::$available = new \WeakMap();
        }
        if (!isset(self::$available[$this->db])) {
            $available = false;
            try {
                $available = $this->db->query('SELECT 1 FROM pm_custom_field LIMIT 1') !== false
                    && $this->db->query('SELECT 1 FROM pm_custom_field_value LIMIT 1') !== false;
            } catch (\PDOException $exception) {
                $available = false;
            }
            self::$available[$this->db] = $available;
        }

        return self::$available[$this->db];
    }

    /**
     * The fields of a module, in their order.
     *
     * @return array<int,array> Definitions (see decode()), by id.
     */
    public function definitions(string $module): array
    {
        if (!$this->isAvailable()) {
            return [];
        }
        $statement = $this->db->prepare(
            'SELECT * FROM pm_custom_field WHERE `module` = ? ORDER BY `rank`, `id`'
        );
        if ($statement === false || !$statement->execute([$module])) {
            return [];
        }
        $definitions = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $definition = self::decode($row);
            $definitions[$definition['id']] = $definition;
        }

        return $definitions;
    }

    public function definition(string $module, int $id): ?array
    {
        return $this->definitions($module)[$id] ?? null;
    }

    public function definitionByName(string $module, string $name): ?array
    {
        foreach ($this->definitions($module) as $definition) {
            if ($definition['name'] === $name) {
                return $definition;
            }
        }

        return null;
    }

    /**
     * Check and save a field from the values of the screen, or of the import.
     *
     * @param array $input label (by id of language), type, name (read when creating only), multi, help, shown,
     *        options (by id of language: a list, or a text with one option per line) and unit.
     * @param int $id Field to change, 0 to create one.
     * @param int $defaultLang Main language of the site, the one whose label and options are required.
     * @param int[] $langIds Languages of the site.
     * @return array{id: int, errors: array<string,string>, definition: array} The errors give, for each value,
     *         the key of the text of the administration that explains it; nothing is saved when there is one.
     */
    public function save(string $module, array $input, int $id, int $defaultLang, array $langIds): array
    {
        $current = $id > 0 ? $this->definition($module, $id) : null;
        [$definition, $errors] = $this->clean($module, $input, $current, $defaultLang, $langIds);
        if ($id > 0 && $current === null) {
            $errors['name'] = 'CUSTOM_FIELD_NOT_FOUND';
        }
        if ($errors !== [] || !$this->isAvailable()) {
            return ['id' => $current['id'] ?? 0, 'errors' => $errors ?: ['name' => 'UPDATE_ERROR'], 'definition' => $definition];
        }

        $values = null;
        if ($current !== null
            && ($definition['type'] !== $current['type'] || $definition['multi'] !== $current['multi'])) {
            $values = $this->fieldValues((int) $current['id']);
            if ($definition['type'] !== $current['type']) {
                $values = $this->convertValues($values, $definition);
                if ($values === null) {
                    return ['id' => $current['id'], 'errors' => ['type' => 'CUSTOM_FIELD_TYPE_CONFLICT'], 'definition' => $definition];
                }
            }
            if ($definition['multi'] !== $current['multi']) {
                $values = $this->switchTranslation($values, $definition['multi'], $defaultLang, $langIds);
            }
        }

        $row = [
            'module' => $module,
            'name' => $definition['name'],
            'type' => $definition['type'],
            'label' => self::encode($definition['label']),
            'help' => $definition['help'],
            'options' => self::encode($definition['options']),
            'unit' => $definition['unit'],
            'multi' => $definition['multi'] ? 1 : 0,
            'shown' => $definition['shown'] ? 1 : 0,
            'updated_at' => time()
        ];

        $ownTransaction = !$this->db->inTransaction();
        try {
            if ($ownTransaction && !$this->db->beginTransaction()) {
                throw new \RuntimeException('Unable to start the transaction.');
            }
            if ($current === null) {
                $rank = $this->db->prepare('SELECT COALESCE(MAX(`rank`), 0) + 1 FROM pm_custom_field WHERE `module` = ?');
                $row['rank'] = ($rank !== false && $rank->execute([$module])) ? (int) $rank->fetchColumn() : 1;
                $statement = $this->db->prepare(
                    'INSERT INTO pm_custom_field (`module`, `name`, `type`, `label`, `help`, `options`, `unit`, `multi`, `shown`, `updated_at`, `rank`)'
                    . ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                if ($statement === false || !$statement->execute(array_values($row))) {
                    throw new \RuntimeException('Unable to create the field.');
                }
                $id = (int) $this->db->lastInsertId();
            } else {
                unset($row['module'], $row['name']);
                $statement = $this->db->prepare(
                    'UPDATE pm_custom_field SET `type` = ?, `label` = ?, `help` = ?, `options` = ?, `unit` = ?, `multi` = ?,'
                    . ' `shown` = ?, `updated_at` = ? WHERE `id` = ? AND `module` = ?'
                );
                if ($statement === false || !$statement->execute(array_merge(array_values($row), [$id, $module]))) {
                    throw new \RuntimeException('Unable to update the field.');
                }
                if ($values !== null && !$this->replaceFieldValues($id, $values)) {
                    throw new \RuntimeException('Unable to update the values of the field.');
                }
            }
            if ($ownTransaction && !$this->db->commit()) {
                throw new \RuntimeException('Unable to commit the field.');
            }
        } catch (\Throwable $exception) {
            if ($ownTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Custom field not saved: ' . $exception->getMessage());

            return ['id' => $current['id'] ?? 0, 'errors' => ['name' => 'UPDATE_ERROR'], 'definition' => $definition];
        }
        $definition['id'] = $id;

        return ['id' => $id, 'errors' => [], 'definition' => $definition];
    }

    /**
     * Check the values of a field. The identifier is read when the field is created only, and comes from the label
     * when left empty; the type keeps its translation default when the site has a single language.
     *
     * @return array{0: array, 1: array<string,string>} The definition and its errors.
     */
    public function clean(string $module, array $input, ?array $current, int $defaultLang, array $langIds): array
    {
        $errors = [];
        $langIds = array_values(array_unique(array_filter(array_map('intval', $langIds), static function ($id) {
            return $id > 0;
        })));
        if (!in_array($defaultLang, $langIds, true)) {
            array_unshift($langIds, $defaultLang);
        }
        $line = static function ($value, int $max): string {
            $value = is_scalar($value) ? (string) $value : '';
            $value = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '');

            return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
        };

        $type = is_string($input['type'] ?? null) && in_array($input['type'], self::TYPES, true)
            ? $input['type']
            : ($current['type'] ?? 'text');

        $labels = [];
        $inputLabels = is_array($input['label'] ?? null) ? $input['label'] : [$defaultLang => $input['label'] ?? ''];
        foreach ($langIds as $langId) {
            $label = $line($inputLabels[$langId] ?? '', self::MAX_LABEL);
            if ($label !== '') {
                $labels[$langId] = $label;
            }
        }
        if (($labels[$defaultLang] ?? '') === '') {
            $errors['label'] = 'CUSTOM_FIELD_LABEL_REQUIRED';
        }

        if ($current !== null) {
            $name = $current['name'];
        } else {
            $name = $line($input['name'] ?? '', 64);
            if ($name === '') {
                $name = self::identifier($labels[$defaultLang] ?? '');
                $taken = $this->takenNames($module);
                $base = substr($name, 0, 60);
                for ($suffix = 2; in_array($name, $taken, true) && $suffix < 1000; $suffix++) {
                    $name = $base . '_' . $suffix;
                }
            }
            if (!preg_match(self::NAME_PATTERN, $name)) {
                $errors['name'] = 'CUSTOM_FIELD_NAME_INVALID';
            } elseif (in_array($name, $this->takenNames($module), true)) {
                $errors['name'] = 'CUSTOM_FIELD_NAME_TAKEN';
            }
        }

        $multi = array_key_exists('multi', $input)
            ? !empty($input['multi'])
            : ($current['multi'] ?? in_array($type, self::TRANSLATED_TYPES, true));

        $options = [];
        if ($type === 'select') {
            $inputOptions = $input['options'] ?? [];
            if (!is_array($inputOptions)) {
                $inputOptions = [$defaultLang => $inputOptions];
            }
            foreach ($multi ? $langIds : [$defaultLang] as $langId) {
                $list = $inputOptions[$langId] ?? [];
                if (!is_array($list)) {
                    $list = preg_split('/\R/u', is_scalar($list) ? (string) $list : '') ?: [];
                }
                $clean = [];
                foreach ($list as $option) {
                    $option = $line($option, self::MAX_LENGTHS['select']);
                    if ($option !== '' && !in_array($option, $clean, true) && count($clean) < self::MAX_OPTIONS) {
                        $clean[] = $option;
                    }
                }
                if ($clean !== []) {
                    $options[$langId] = $clean;
                }
            }
            if (($options[$defaultLang] ?? []) === []) {
                $errors['options'] = 'CUSTOM_FIELD_OPTIONS_REQUIRED';
            }
        }

        $definition = [
            'id' => (int) ($current['id'] ?? 0),
            'module' => $module,
            'name' => $name,
            'type' => $type,
            'label' => $labels,
            'help' => $line($input['help'] ?? '', self::MAX_HELP),
            'options' => $options,
            'unit' => $type === 'number' ? $line($input['unit'] ?? '', self::MAX_UNIT) : '',
            'multi' => (bool) $multi,
            'shown' => array_key_exists('shown', $input) ? !empty($input['shown']) : (bool) ($current['shown'] ?? true),
            'rank' => (int) ($current['rank'] ?? 0)
        ];

        return [$definition, $errors];
    }

    /**
     * Delete a field and its values.
     */
    public function delete(string $module, int $id): bool
    {
        if (!$this->isAvailable() || $this->definition($module, $id) === null) {
            return false;
        }
        $ownTransaction = !$this->db->inTransaction();
        try {
            if ($ownTransaction && !$this->db->beginTransaction()) {
                return false;
            }
            $values = $this->db->prepare('DELETE FROM pm_custom_field_value WHERE `id_field` = ?');
            $field = $this->db->prepare('DELETE FROM pm_custom_field WHERE `id` = ? AND `module` = ?');
            $deleted = $values !== false && $values->execute([$id])
                && $field !== false && $field->execute([$id, $module]);
            if (!$deleted) {
                throw new \RuntimeException('Unable to delete the field.');
            }
            if ($ownTransaction && !$this->db->commit()) {
                throw new \RuntimeException('Unable to commit the deletion.');
            }

            return true;
        } catch (\Throwable $exception) {
            if ($ownTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Custom field not deleted: ' . $exception->getMessage());

            return false;
        }
    }

    /**
     * Put the fields of a module in the given order; the fields left out follow.
     *
     * @param int[] $ids
     */
    public function reorder(string $module, array $ids): bool
    {
        $definitions = $this->definitions($module);
        if ($definitions === []) {
            return false;
        }
        $order = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if (isset($definitions[$id]) && !in_array($id, $order, true)) {
                $order[] = $id;
            }
        }
        foreach (array_keys($definitions) as $id) {
            if (!in_array($id, $order, true)) {
                $order[] = $id;
            }
        }
        $statement = $this->db->prepare('UPDATE pm_custom_field SET `rank` = ? WHERE `id` = ? AND `module` = ?');
        if ($statement === false) {
            return false;
        }
        $saved = true;
        foreach ($order as $position => $id) {
            $saved = $statement->execute([$position + 1, $id, $module]) && $saved;
        }

        return $saved;
    }

    /**
     * Values of the fields of a module.
     *
     * @param int[]|null $itemIds Items to read, all when null.
     * @param int[]|null $langs Languages to read (0 for the fields that are not translated), all when null.
     * @return array<int,array<int,array<int,string>>> Value by item, field and language.
     */
    public function values(string $module, ?array $itemIds = null, ?array $langs = null): array
    {
        if (!$this->isAvailable()) {
            return [];
        }
        $sql = 'SELECT v.`id_item`, v.`id_field`, v.`lang`, v.`value` FROM pm_custom_field_value v'
            . ' INNER JOIN pm_custom_field f ON f.`id` = v.`id_field` WHERE f.`module` = ?';
        $params = [$module];
        foreach (['v.`id_item`' => $itemIds, 'v.`lang`' => $langs] as $column => $list) {
            if ($list === null) {
                continue;
            }
            $list = array_values(array_unique(array_map('intval', $list)));
            if ($list === []) {
                return [];
            }
            $sql .= ' AND ' . $column . ' IN (' . implode(', ', array_fill(0, count($list), '?')) . ')';
            $params = array_merge($params, $list);
        }
        $statement = $this->db->prepare($sql);
        if ($statement === false || !$statement->execute($params)) {
            return [];
        }
        $values = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $values[(int) $row['id_item']][(int) $row['id_field']][(int) $row['lang']] = (string) $row['value'];
        }

        return $values;
    }

    /**
     * Replace the values of an item for the given fields: an empty value deletes its row. Runs inside the
     * transaction of the caller when there is one.
     *
     * @param array<int,array<int,string>> $values Value by field and language.
     */
    public function saveValues(int $itemId, array $values): bool
    {
        if ($itemId <= 0 || !$this->isAvailable()) {
            return false;
        }
        $delete = $this->db->prepare('DELETE FROM pm_custom_field_value WHERE `id_field` = ? AND `id_item` = ? AND `lang` = ?');
        $insert = $this->db->prepare('INSERT INTO pm_custom_field_value (`id_field`, `id_item`, `lang`, `value`) VALUES (?, ?, ?, ?)');
        if ($delete === false || $insert === false) {
            return false;
        }
        foreach ($values as $fieldId => $byLang) {
            foreach ((array) $byLang as $lang => $value) {
                $key = [(int) $fieldId, $itemId, (int) $lang];
                if (!$delete->execute($key)) {
                    return false;
                }
                if ((string) $value !== '' && !$insert->execute(array_merge($key, [(string) $value]))) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Delete the values of items of a module (an item deleted for good).
     *
     * @param int[] $itemIds
     */
    public function deleteItemValues(string $module, array $itemIds): bool
    {
        $itemIds = array_values(array_unique(array_filter(array_map('intval', $itemIds), static function ($id) {
            return $id > 0;
        })));
        if ($itemIds === [] || !$this->isAvailable()) {
            return true;
        }
        $statement = $this->db->prepare(
            'DELETE FROM pm_custom_field_value WHERE `id_item` IN (' . implode(', ', array_fill(0, count($itemIds), '?')) . ')'
            . ' AND `id_field` IN (SELECT `id` FROM pm_custom_field WHERE `module` = ?)'
        );

        return $statement !== false && $statement->execute(array_merge($itemIds, [$module]));
    }

    /**
     * Forget a language deleted for good: its values, its labels and its options.
     */
    public function deleteLanguage(int $langId): bool
    {
        if ($langId <= 0 || !$this->isAvailable()) {
            return true;
        }
        $statement = $this->db->prepare('DELETE FROM pm_custom_field_value WHERE `lang` = ?');
        if ($statement === false || !$statement->execute([$langId])) {
            return false;
        }
        $rows = $this->db->query('SELECT `id`, `label`, `options` FROM pm_custom_field');
        $update = $this->db->prepare('UPDATE pm_custom_field SET `label` = ?, `options` = ? WHERE `id` = ?');
        if ($rows === false || $update === false) {
            return false;
        }
        $saved = true;
        foreach ($rows->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $labels = self::decodeMap($row['label']);
            $options = self::decodeMap($row['options']);
            if (isset($labels[$langId]) || isset($options[$langId])) {
                unset($labels[$langId], $options[$langId]);
                $saved = $update->execute([self::encode($labels), self::encode($options), (int) $row['id']]) && $saved;
            }
        }

        return $saved;
    }

    /**
     * Listener of language.completed: the translated values that a language lacks take those of the main language,
     * as the columns of the items do.
     */
    public function completeLanguage(int $langId, ?int $defaultLang = null): void
    {
        $defaultLang = $defaultLang ?? (defined('PMS_DEFAULT_LANG') ? (int) PMS_DEFAULT_LANG : 0);
        if ($langId <= 0 || $defaultLang <= 0 || $langId === $defaultLang || !$this->isAvailable()) {
            return;
        }
        $source = $this->db->prepare(
            'SELECT v.`id_field`, v.`id_item`, v.`value` FROM pm_custom_field_value v'
            . ' INNER JOIN pm_custom_field f ON f.`id` = v.`id_field` AND f.`multi` = 1 WHERE v.`lang` = ?'
        );
        $existing = $this->db->prepare('SELECT `id_field`, `id_item` FROM pm_custom_field_value WHERE `lang` = ?');
        $insert = $this->db->prepare('INSERT INTO pm_custom_field_value (`id_field`, `id_item`, `lang`, `value`) VALUES (?, ?, ?, ?)');
        if ($source === false || $existing === false || $insert === false
            || !$source->execute([$defaultLang]) || !$existing->execute([$langId])) {
            return;
        }
        $present = [];
        foreach ($existing->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $present[(int) $row['id_field'] . ':' . (int) $row['id_item']] = true;
        }
        foreach ($source->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (!isset($present[(int) $row['id_field'] . ':' . (int) $row['id_item']])) {
                $insert->execute([(int) $row['id_field'], (int) $row['id_item'], $langId, (string) $row['value']]);
            }
        }
    }

    /**
     * Identifier of a field from its label: "Prix TTC (€)" gives "prix_ttc".
     */
    public static function identifier(string $label): string
    {
        $text = trim($label);
        if (class_exists('\Transliterator')) {
            $transliterator = \Transliterator::create('Any-Latin; Latin-ASCII');
            if ($transliterator !== null) {
                $text = (string) $transliterator->transliterate($text);
            }
        } elseif (function_exists('iconv')) {
            $text = (string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        }
        $text = strtolower($text);
        $text = trim((string) preg_replace('/[^a-z0-9]+/', '_', $text), '_');
        if ($text === '') {
            return 'field';
        }
        if (!preg_match('/^[a-z]/', $text)) {
            $text = 'field_' . $text;
        }

        return rtrim(substr($text, 0, 64), '_');
    }

    /**
     * A value as stored for a type: a number with a dot and without spaces, a link with its scheme, a date as
     * Y-m-d, "1" for a ticked box. Returns "" for an empty value and null for a value the type refuses.
     *
     * @param string[] $options Values a list accepts.
     */
    public static function normalize(string $type, $value, array $options = []): ?string
    {
        if (is_array($value) || is_object($value)) {
            return null;
        }
        $value = (string) $value;
        if (preg_match('//u', $value) !== 1) {
            return null;
        }
        $length = static function (string $text): int {
            return function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
        };

        switch ($type) {
            case 'textarea':
                $value = trim(str_replace(["\r\n", "\r"], "\n", $value));
                $value = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);
                return $length($value) <= self::MAX_LENGTHS['textarea'] ? $value : null;

            case 'number':
                $value = (string) preg_replace('/[\s\x{00A0}\x{202F}\x{2009}\']+/u', '', $value);
                $value = str_replace(',', '.', ltrim($value, '+'));
                if ($value === '') {
                    return '';
                }
                return preg_match('/^-?\d{1,20}(\.\d{1,10})?$/', $value) ? $value : null;

            case 'url':
                $value = trim($value);
                if ($value === '') {
                    return '';
                }
                if (stripos($value, 'tel:') === 0) {
                    $value = 'tel:' . preg_replace('/[\s.()\/-]+/', '', substr($value, 4));
                    return preg_match('/^tel:\+?[0-9]{3,20}$/', $value) ? $value : null;
                }
                if (preg_match('/[\s<>"\x00-\x1F\x7F]/', $value) || $length($value) > self::MAX_LENGTHS['url']) {
                    return null;
                }
                if (stripos($value, 'mailto:') === 0) {
                    return preg_match('/^mailto:[^@]+@[^@]+\.[^@]+$/i', $value) ? $value : null;
                }
                if (preg_match('#^/(?!/)#', $value) || strpos($value, '#') === 0) {
                    return $value;
                }
                if (!preg_match('#^[a-z][a-z0-9+.-]*:#i', $value)
                    && preg_match('#^[a-z0-9-]+(\.[a-z0-9-]+)+(:\d+)?([/?\#]|$)#i', $value)) {
                    $value = 'https://' . $value;
                }
                $parts = parse_url($value);
                if (!is_array($parts) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
                    || ($parts['host'] ?? '') === '') {
                    return null;
                }
                return $value;

            case 'date':
                $value = trim($value);
                if ($value === '') {
                    return '';
                }
                if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $match)) {
                    [$year, $month, $day] = [(int) $match[1], (int) $match[2], (int) $match[3]];
                } elseif (preg_match('#^(\d{1,2})[/.](\d{1,2})[/.](\d{4})$#', $value, $match)) {
                    [$day, $month, $year] = [(int) $match[1], (int) $match[2], (int) $match[3]];
                } else {
                    return null;
                }
                return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;

            case 'checkbox':
                $value = strtolower(trim($value));
                if (in_array($value, ['', '0', 'false', 'no', 'off'], true)) {
                    return '';
                }
                return in_array($value, ['1', 'true', 'yes', 'on'], true) ? '1' : null;

            case 'select':
                $value = trim($value);
                if ($value === '') {
                    return '';
                }
                return in_array($value, array_map('strval', $options), true) ? $value : null;

            case 'text':
            default:
                $value = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $value));
                return $length($value) <= self::MAX_LENGTHS['text'] ? $value : null;
        }
    }

    /**
     * The text of a language from a map by id of language: the language, else the main language, else the first.
     *
     * @param array<int,mixed> $byLang
     * @return mixed
     */
    public static function pick(array $byLang, int $lang, int $defaultLang, $empty = '')
    {
        foreach ([$lang, $defaultLang] as $id) {
            if (isset($byLang[$id]) && $byLang[$id] !== '' && $byLang[$id] !== []) {
                return $byLang[$id];
            }
        }
        foreach ($byLang as $value) {
            if ($value !== '' && $value !== []) {
                return $value;
            }
        }

        return $empty;
    }

    /**
     * A definition read from its row.
     */
    public static function decode(array $row): array
    {
        $options = [];
        foreach (self::decodeMap($row['options'] ?? '') as $lang => $list) {
            $options[$lang] = array_values(array_map('strval', (array) $list));
        }

        return [
            'id' => (int) $row['id'],
            'module' => (string) $row['module'],
            'name' => (string) $row['name'],
            'type' => in_array($row['type'], self::TYPES, true) ? (string) $row['type'] : 'text',
            'label' => array_map('strval', self::decodeMap($row['label'] ?? '')),
            'help' => (string) ($row['help'] ?? ''),
            'options' => $options,
            'unit' => (string) ($row['unit'] ?? ''),
            'multi' => (int) ($row['multi'] ?? 0) === 1,
            'shown' => (int) ($row['shown'] ?? 0) === 1,
            'rank' => (int) ($row['rank'] ?? 0)
        ];
    }

    /**
     * @return array<int,mixed>
     */
    private static function decodeMap($json): array
    {
        $map = json_decode((string) $json, true);
        if (!is_array($map)) {
            return [];
        }
        $clean = [];
        foreach ($map as $lang => $value) {
            if (is_numeric($lang) && (is_string($value) || is_array($value))) {
                $clean[(int) $lang] = $value;
            }
        }

        return $clean;
    }

    private static function encode(array $map): string
    {
        return (string) json_encode((object) $map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @return string[]
     */
    private function takenNames(string $module): array
    {
        return array_column($this->definitions($module), 'name');
    }

    /**
     * @return array<int,array<int,string>> Values of a field by item and language.
     */
    private function fieldValues(int $fieldId): array
    {
        $statement = $this->db->prepare('SELECT `id_item`, `lang`, `value` FROM pm_custom_field_value WHERE `id_field` = ?');
        if ($statement === false || !$statement->execute([$fieldId])) {
            return [];
        }
        $values = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $values[(int) $row['id_item']][(int) $row['lang']] = (string) $row['value'];
        }

        return $values;
    }

    /**
     * The values of a field under its new type, or null when one of them does not fit it.
     *
     * @param array<int,array<int,string>> $values
     */
    private function convertValues(array $values, array $definition): ?array
    {
        $options = [];
        foreach ($definition['options'] as $list) {
            $options = array_merge($options, $list);
        }
        foreach ($values as $itemId => $byLang) {
            foreach ($byLang as $lang => $value) {
                $converted = self::normalize($definition['type'], $value, $options);
                if ($converted === null) {
                    if ($definition['type'] === 'select') {
                        // A value whose option was renamed stays until the item is saved again.
                        continue;
                    }
                    return null;
                }
                $values[$itemId][$lang] = $converted;
            }
        }

        return $values;
    }

    /**
     * Values of a field that becomes translated (the shared value goes to every language) or shared (the value of
     * the main language, else the first one, becomes the shared one).
     *
     * @param array<int,array<int,string>> $values
     * @param int[] $langIds
     */
    private function switchTranslation(array $values, bool $multi, int $defaultLang, array $langIds): array
    {
        $switched = [];
        foreach ($values as $itemId => $byLang) {
            if ($multi) {
                $shared = $byLang[0] ?? null;
                foreach ($byLang as $lang => $value) {
                    if ($lang > 0) {
                        $switched[$itemId][$lang] = $value;
                    }
                }
                if ($shared !== null) {
                    foreach ($langIds as $langId) {
                        if ((int) $langId > 0 && !isset($switched[$itemId][(int) $langId])) {
                            $switched[$itemId][(int) $langId] = $shared;
                        }
                    }
                }
            } else {
                $shared = self::pick(array_diff_key($byLang, [0 => true]) ?: $byLang, $defaultLang, $defaultLang, '');
                if ($shared !== '') {
                    $switched[$itemId][0] = (string) $shared;
                }
            }
        }

        return $switched;
    }

    /**
     * Replace every value of a field.
     *
     * @param array<int,array<int,string>> $values
     */
    private function replaceFieldValues(int $fieldId, array $values): bool
    {
        $delete = $this->db->prepare('DELETE FROM pm_custom_field_value WHERE `id_field` = ?');
        $insert = $this->db->prepare('INSERT INTO pm_custom_field_value (`id_field`, `id_item`, `lang`, `value`) VALUES (?, ?, ?, ?)');
        if ($delete === false || $insert === false || !$delete->execute([$fieldId])) {
            return false;
        }
        foreach ($values as $itemId => $byLang) {
            foreach ($byLang as $lang => $value) {
                if ($value !== '' && !$insert->execute([$fieldId, (int) $itemId, (int) $lang, $value])) {
                    return false;
                }
            }
        }

        return true;
    }
}
