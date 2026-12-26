<?php

namespace DevCarl\Admin\Services;

use DevCarl\Admin\Models\DTO\ModuleFormData;
use DevCarl\Common\Services\CustomFields;
use DevCarl\Common\Services\CustomFieldValues;

/**
 * The custom fields in the form of an item: their values, read from the database or from the form posted as
 * custom_field[id of the field][id of the language] (0 for a field that is not translated), checked, then saved in
 * the transaction of the item (FormModel::saveItem()).
 *
 * A translated field has a value in every tab of language; a field that is not translated is filled in the tab of
 * the main language only.
 */
final class CustomFieldEditor
{
    public const INPUT = 'custom_field';

    /** @var mixed */
    private $db;
    /** @var CustomFields */
    private $store;
    /** @var string */
    private $module;
    /** @var int[] */
    private $langIds;
    /** @var int */
    private $defaultLang;
    /** @var bool */
    private $multilingual;
    /** @var array<int,array>|null */
    private $definitions;
    /** @var array<int,array<int,string>> Value by field and language. */
    private $values = [];
    /** @var array<int,array<int,string>> Key of the text of the error, by field and language. */
    private $errors = [];
    /** @var bool Whether the posted form carried the fields. */
    private $posted = false;

    /**
     * @param mixed $db Database connection.
     * @param int[] $langIds Languages of the form (0 when the module is not translated).
     */
    public function __construct($db, string $module, array $langIds, int $defaultLang, bool $multilingual)
    {
        $this->db = $db;
        $this->store = new CustomFields($db);
        $this->module = $module;
        $this->langIds = array_values(array_unique(array_map('intval', $langIds)));
        $this->defaultLang = $defaultLang;
        $this->multilingual = $multilingual;
    }

    /**
     * @return array<int,array> Definitions of the module by id, in their order.
     */
    public function definitions(): array
    {
        if ($this->definitions === null) {
            $this->definitions = $this->store->definitions($this->module);
        }

        return $this->definitions;
    }

    public function hasFields(): bool
    {
        return $this->definitions() !== [];
    }

    /**
     * Languages in which a field takes a value: each language for a translated field of a translated module, else
     * 0 alone.
     *
     * @return int[]
     */
    public function languagesOf(array $definition): array
    {
        if ($definition['multi'] && $this->multilingual) {
            return array_values(array_filter($this->langIds, static function ($id) {
                return $id > 0;
            }));
        }

        return [0];
    }

    /**
     * Fields filled in the tab of a language.
     *
     * @return array<int,array> Definitions by id.
     */
    public function fieldsOfTab(int $tabLang): array
    {
        $fields = [];
        foreach ($this->definitions() as $id => $definition) {
            $translated = $definition['multi'] && $this->multilingual;
            if ($translated || !$this->multilingual || $tabLang === $this->defaultLang || $tabLang === 0) {
                $fields[$id] = $definition;
            }
        }

        return $fields;
    }

    /**
     * The language under which the value of a field is kept, for a tab.
     */
    public function storageLang(array $definition, int $tabLang): int
    {
        return $definition['multi'] && $this->multilingual ? $tabLang : 0;
    }

    /**
     * Read the stored values of an item.
     */
    public function load(int $itemId): void
    {
        $this->values = [];
        if ($itemId > 0 && $this->hasFields()) {
            $this->values = $this->store->values($this->module, [$itemId])[$itemId] ?? [];
        }
    }

    /**
     * Read and check the posted values; the stored ones stay when the form did not carry the fields.
     *
     * @return bool Whether every value is valid.
     */
    public function read(ModuleFormData $formData): bool
    {
        $this->errors = [];
        $posted = $formData->arrayValue(self::INPUT);
        if ($posted === null || !$this->hasFields()) {
            $this->posted = false;
            return true;
        }
        $this->posted = true;

        foreach ($this->definitions() as $id => $definition) {
            foreach ($this->languagesOf($definition) as $lang) {
                $raw = is_array($posted[$id] ?? null) ? ($posted[$id][$lang] ?? '') : '';
                $stored = $this->values[$id][$lang] ?? '';
                $options = $this->options($definition, $lang);
                if ($stored !== '') {
                    $options[] = $stored;
                }
                $value = CustomFields::normalize($definition['type'], is_scalar($raw) ? (string) $raw : '', $options);
                if ($value === null) {
                    $this->errors[$id][$lang] = $this->errorKey($definition['type']);
                    $this->values[$id][$lang] = is_scalar($raw) ? (string) $raw : '';
                } else {
                    $this->values[$id][$lang] = $value;
                }
            }
        }

        return $this->errors === [];
    }

    /**
     * Save the values read from the form, in the transaction of the item.
     */
    public function save(int $itemId): bool
    {
        if (!$this->posted || $itemId <= 0) {
            return true;
        }
        $values = [];
        foreach ($this->definitions() as $id => $definition) {
            foreach ($this->languagesOf($definition) as $lang) {
                $values[$id][$lang] = (string) ($this->values[$id][$lang] ?? '');
            }
        }
        $saved = $this->store->saveValues($itemId, $values);
        CustomFieldValues::forget($this->db);

        return $saved;
    }

    public function value(int $fieldId, int $lang): string
    {
        return (string) ($this->values[$fieldId][$lang] ?? '');
    }

    /**
     * Key of the text of the error of a value, "" when it is valid.
     */
    public function error(int $fieldId, int $lang): string
    {
        return (string) ($this->errors[$fieldId][$lang] ?? '');
    }

    /**
     * Options of a list in a language, the stored value kept even when its option was renamed since.
     *
     * @return string[]
     */
    public function options(array $definition, int $lang): array
    {
        return (array) CustomFields::pick($definition['options'], $lang > 0 ? $lang : $this->defaultLang, $this->defaultLang, []);
    }

    /**
     * Label of a field, in the main language of the site.
     */
    public function label(array $definition): string
    {
        return (string) CustomFields::pick($definition['label'], $this->defaultLang, $this->defaultLang, $definition['name']);
    }

    private function errorKey(string $type): string
    {
        switch ($type) {
            case 'number':
                return 'CUSTOM_FIELD_INVALID_NUMBER';
            case 'url':
                return 'CUSTOM_FIELD_INVALID_URL';
            case 'date':
                return 'CUSTOM_FIELD_INVALID_DATE';
            case 'select':
                return 'CUSTOM_FIELD_INVALID_OPTION';
            default:
                return 'CUSTOM_FIELD_TOO_LONG';
        }
    }
}
