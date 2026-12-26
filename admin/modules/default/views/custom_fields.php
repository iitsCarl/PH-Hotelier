<?php

use DevCarl\Common\Services\CustomFields;
use DevCarl\Common\Utils\HtmlUtils;

debug_backtrace() || die('Direct access not permitted');

/*
 * Custom fields of a module (CustomFieldsController): their list, or the form of one field when $field is set.
 */
$text = static function ($key, $fallback = '') use ($adminContext) {
    $value = $adminContext->texts[$key] ?? '';
    return HtmlUtils::escape(is_string($value) && $value !== '' ? $value : $fallback);
};
$typeIcons = [
    'text' => 'font',
    'textarea' => 'align-left',
    'number' => 'hashtag',
    'url' => 'link',
    'date' => 'calendar',
    'checkbox' => 'square-check',
    'select' => 'list-ul'
];
$typeNames = [
    'text' => $text('CUSTOM_FIELD_TYPE_TEXT', 'Text'),
    'textarea' => $text('CUSTOM_FIELD_TYPE_TEXTAREA', 'Long text'),
    'number' => $text('CUSTOM_FIELD_TYPE_NUMBER', 'Number'),
    'url' => $text('CUSTOM_FIELD_TYPE_URL', 'Link (URL)'),
    'date' => $text('CUSTOM_FIELD_TYPE_DATE', 'Date'),
    'checkbox' => $text('CUSTOM_FIELD_TYPE_CHECKBOX', 'Checkbox (yes/no)'),
    'select' => $text('CUSTOM_FIELD_TYPE_SELECT', 'Dropdown list')
];
$multilingual = count($languages) > 1;
$listUrl = 'module=' . rawurlencode(MODULE) . '&view=fields';
$snippet = static function ($name) use ($objectVariable) {
    return '<?php echo HtmlUtils::escape(' . $objectVariable . "->field('" . $name . "')); ?>";
};
$labelOf = static function (array $definition) use ($defaultLang) {
    return (string) CustomFields::pick($definition['label'], $defaultLang, $defaultLang, $definition['name']);
};
$error = static function ($key) use ($fieldErrors, $adminContext) {
    $code = $fieldErrors[$key] ?? '';
    if ($code === '') {
        return '';
    }
    $message = $adminContext->texts[$code] ?? $code;
    return '<p class="text-danger mb-0 mt-1" data-field-error>' . HtmlUtils::escape($message) . '</p>';
};
?>

<div class="container-fluid custom-fields-screen">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5">
            <?php
            $contentHeaderTitle = (($adminContext->texts['CUSTOM_FIELDS'] ?? '') ?: 'Custom fields');
            $contentHeaderIcon = 'sliders';
            $contentHeaderSubtitle = '<a class="custom-fields-back small" href="module=' . HtmlUtils::escape(rawurlencode(MODULE)) . '&amp;view=list">'
                . '<i class="fa-light fa-fw fa-arrow-left"></i> ' . HtmlUtils::escape(TITLE_ELEMENT) . '</a>';
            ob_start();
            if ($field === null && $customFieldsAvailable && $definitions) { ?>
                <a href="<?php echo HtmlUtils::escape($listUrl); ?>&amp;field=0" class="btn btn-primary" aria-label="<?php echo $text('CUSTOM_FIELD_ADD', 'Add a field'); ?>">
                    <i class="fa-light fa-fw fa-plus-circle" aria-hidden="true"></i><span class="d-none d-sm-inline-block"> <?php echo $text('CUSTOM_FIELD_ADD', 'Add a field'); ?></span>
                </a>
                <?php
            }
            $contentHeaderActions = (string) ob_get_clean();
            require dirname(__DIR__, 3) . '/views/partials/content_header.php';
            ?>

            <div class="alert-container">
                <div class="alert alert-success alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-warning alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-danger alert-dismissible fade show" role="alert"></div>
            </div>

            <?php if (!$customFieldsAvailable) { ?>
                <div class="alert alert-danger show" role="alert">
                    <i class="fa-light fa-fw fa-triangle-exclamation"></i> <?php echo $text('UPDATE_ERROR', 'Error during the database update.'); ?>
                </div>
            <?php } elseif ($field === null) { ?>

                <div class="card admin-panel-card custom-fields-card mb-3">
                    <?php if (!$definitions) { ?>
                        <div class="card-body custom-fields-empty text-center py-5">
                            <span class="custom-fields-empty-icon" aria-hidden="true"><i class="fa-light fa-fw fa-sliders"></i></span>
                            <h2 class="h5 mt-3"><?php echo $text('CUSTOM_FIELDS_EMPTY', 'No custom field yet'); ?></h2>
                            <p class="text-muted mx-auto custom-fields-intro"><?php echo $text('CUSTOM_FIELDS_INTRO'); ?></p>
                            <a href="<?php echo HtmlUtils::escape($listUrl); ?>&amp;field=0" class="btn btn-primary">
                                <i class="fa-light fa-fw fa-plus-circle"></i> <?php echo $text('CUSTOM_FIELD_ADD', 'Add a field'); ?>
                            </a>
                        </div>
                    <?php } else { ?>
                        <div class="card-header custom-fields-toolbar">
                            <p class="mb-0 text-muted"><?php echo $text('CUSTOM_FIELDS_INTRO'); ?></p>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive admin-scroll">
                                <table class="table table-hover align-middle mb-0 module-listing-table custom-fields-table"
                                       data-reorder-url="<?php echo HtmlUtils::escape($listUrl); ?>"
                                       data-error="<?php echo $text('UPDATE_ERROR', 'Error during the database update.'); ?>">
                                    <thead>
                                        <tr>
                                            <th class="form-table-drag-column"><span class="visually-hidden"><?php echo $text('POSITION', 'Position'); ?></span></th>
                                            <th><?php echo $text('LABEL', 'Label'); ?></th>
                                            <th><?php echo $text('TYPE', 'Type'); ?></th>
                                            <th><?php echo $text('CUSTOM_FIELD_NAME', 'Identifier'); ?></th>
                                            <?php if ($multilingual) { ?>
                                                <th class="text-center"><?php echo $text('CUSTOM_FIELD_TRANSLATED', 'Translated'); ?></th>
                                            <?php } ?>
                                            <th class="text-center"><?php echo $text('CUSTOM_FIELD_SHOWN', 'Shown on the page'); ?></th>
                                            <th class="text-end"><?php echo $text('ACTIONS', 'Actions'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody class="js-custom-fields-sortable">
                                        <?php foreach ($definitions as $definition) {
                                            $editUrl = $listUrl . '&field=' . (int) $definition['id']; ?>
                                            <tr data-id="<?php echo (int) $definition['id']; ?>">
                                                <td class="form-table-drag-column">
                                                    <button type="button" class="btn-reset form-table-drag-handle"
                                                            title="<?php echo $text('POSITION', 'Position'); ?>"
                                                            aria-label="<?php echo $text('POSITION', 'Position'); ?>">
                                                        <i class="fa-solid fa-fw fa-ellipsis-vertical"></i>
                                                    </button>
                                                </td>
                                                <td class="custom-field-label-cell">
                                                    <a class="custom-field-label" href="<?php echo HtmlUtils::escape($editUrl); ?>"><?php echo HtmlUtils::escape($labelOf($definition)); ?></a>
                                                    <?php if ($definition['help'] !== '') { ?>
                                                        <div class="small text-muted"><?php echo HtmlUtils::escape($definition['help']); ?></div>
                                                    <?php } ?>
                                                </td>
                                                <td class="text-nowrap">
                                                    <span class="custom-field-type">
                                                        <i class="fa-light fa-fw fa-<?php echo $typeIcons[$definition['type']]; ?>"></i>
                                                        <?php echo $typeNames[$definition['type']]; ?>
                                                    </span>
                                                </td>
                                                <td class="text-nowrap">
                                                    <code class="custom-field-name"><?php echo HtmlUtils::escape($definition['name']); ?></code>
                                                    <button type="button" class="btn-reset custom-field-copy js-custom-field-copy"
                                                            data-copy="<?php echo HtmlUtils::escape($snippet($definition['name'])); ?>"
                                                            data-copied="<?php echo $text('COPIED', 'copied!'); ?>"
                                                            title="<?php echo $text('CUSTOM_FIELD_COPY_CODE', 'Copy the code for the theme'); ?>"
                                                            aria-label="<?php echo $text('CUSTOM_FIELD_COPY_CODE', 'Copy the code for the theme'); ?>">
                                                        <i class="fa-light fa-fw fa-copy"></i>
                                                    </button>
                                                </td>
                                                <?php if ($multilingual) { ?>
                                                    <td class="text-center">
                                                        <?php if ($definition['multi']) { ?>
                                                            <i class="fa-light fa-fw fa-language text-success" title="<?php echo $text('YES_OPTION', 'Yes'); ?>"></i><span class="visually-hidden"><?php echo $text('YES_OPTION', 'Yes'); ?></span>
                                                        <?php } else { ?>
                                                            <span class="text-muted" title="<?php echo $text('NO_OPTION', 'No'); ?>">–</span><span class="visually-hidden"><?php echo $text('NO_OPTION', 'No'); ?></span>
                                                        <?php } ?>
                                                    </td>
                                                <?php } ?>
                                                <td class="text-center">
                                                    <?php if ($definition['shown']) { ?>
                                                        <i class="fa-light fa-fw fa-eye text-success" title="<?php echo $text('YES_OPTION', 'Yes'); ?>"></i><span class="visually-hidden"><?php echo $text('YES_OPTION', 'Yes'); ?></span>
                                                    <?php } else { ?>
                                                        <i class="fa-light fa-fw fa-eye-slash text-muted" title="<?php echo $text('NO_OPTION', 'No'); ?>"></i><span class="visually-hidden"><?php echo $text('NO_OPTION', 'No'); ?></span>
                                                    <?php } ?>
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <a class="btn-reset tips me-1" href="<?php echo HtmlUtils::escape($editUrl); ?>"
                                                       title="<?php echo $text('EDIT', 'Edit'); ?>" aria-label="<?php echo $text('EDIT', 'Edit'); ?>">
                                                        <i class="fa-light fa-fw fa-pen-to-square"></i>
                                                    </a>
                                                    <form method="post" action="<?php echo HtmlUtils::escape($listUrl); ?>" class="d-inline">
                                                        <input type="hidden" name="csrf_token" value="<?php echo HtmlUtils::escape($csrf_token); ?>">
                                                        <input type="hidden" name="field_action" value="delete">
                                                        <input type="hidden" name="id" value="<?php echo (int) $definition['id']; ?>">
                                                        <button type="submit" class="btn-reset tips js-confirm"
                                                                data-confirm="<?php echo $text('CUSTOM_FIELD_DELETE_CONFIRM', 'Delete this field and its value in every item?'); ?>"
                                                                title="<?php echo $text('DELETE', 'Delete'); ?>" aria-label="<?php echo $text('DELETE', 'Delete'); ?>">
                                                            <i class="fa-light fa-fw fa-trash-alt text-danger"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php } ?>
                </div>

            <?php } else {
                $isNew = (int) $field['id'] === 0;
                $type = $field['type'];
                $formUrl = $listUrl . '&field=' . (int) $field['id']; ?>

                <form method="post" action="<?php echo HtmlUtils::escape($formUrl); ?>" class="custom-field-form" novalidate
                      data-new="<?php echo $isNew ? '1' : '0'; ?>"
                      data-multi="<?php echo $field['multi'] ? '1' : '0'; ?>"
                      data-untranslate-confirm="<?php echo $text('CUSTOM_FIELD_UNTRANSLATE_CONFIRM', 'Keep only the value of the main language in each item?'); ?>"
                      data-object="<?php echo HtmlUtils::escape($objectVariable); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo HtmlUtils::escape($csrf_token); ?>">
                    <input type="hidden" name="field_action" value="save">

                    <div class="row">
                        <div class="col-xl-8">
                            <div class="card admin-panel-card mb-3">
                                <div class="card-body">
                                    <legend><?php echo $isNew ? $text('CUSTOM_FIELD_NEW', 'New field') : HtmlUtils::escape($labelOf($field)); ?></legend>

                                    <div class="row mb-3">
                                        <label class="col-xl-3 col-xxl-2 col-form-label" for="custom-field-label">
                                            <?php echo $text('LABEL', 'Label'); ?>&nbsp;<span class="text-danger">*</span>
                                        </label>
                                        <div class="col-xl-9 col-xxl-8">
                                            <?php foreach ($languages as $index => $language) {
                                                $langId = (int) $language['id']; ?>
                                                <div class="<?php echo $multilingual ? 'input-group' : ''; ?><?php echo $index > 0 ? ' mt-2' : ''; ?>">
                                                    <?php if ($multilingual) { ?>
                                                        <span class="input-group-text" title="<?php echo HtmlUtils::escape($language['title']); ?>">
                                                            <?php if ($language['image'] !== '') { ?><img src="<?php echo HtmlUtils::url($language['image']); ?>" alt="" width="16"><?php } ?>
                                                            <span class="visually-hidden"><?php echo HtmlUtils::escape($language['title']); ?></span>
                                                        </span>
                                                    <?php } ?>
                                                    <input type="text" class="form-control<?php if ($index === 0 && isset($fieldErrors['label'])) echo ' is-invalid'; ?>"
                                                           name="label[<?php echo $langId; ?>]" maxlength="<?php echo CustomFields::MAX_LABEL; ?>"
                                                           <?php if ($index === 0) { ?>id="custom-field-label" required<?php } ?>
                                                           <?php if ($index > 0) { ?>placeholder="<?php echo HtmlUtils::escape((string) ($field['label'][$defaultLang] ?? '')); ?>"<?php } ?>
                                                           value="<?php echo HtmlUtils::escape((string) ($field['label'][$langId] ?? '')); ?>">
                                                </div>
                                            <?php } ?>
                                            <?php echo $error('label'); ?>
                                            <?php if ($multilingual) { ?>
                                                <div class="form-text"><?php echo $text('CUSTOM_FIELD_LABEL_HELP', 'Shown in the form and, in each language, on the page.'); ?></div>
                                            <?php } ?>
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-xl-3 col-xxl-2 col-form-label"><?php echo $text('TYPE', 'Type'); ?></div>
                                        <div class="col-xl-9 col-xxl-8">
                                            <div class="custom-field-types" role="radiogroup" aria-label="<?php echo $text('TYPE', 'Type'); ?>">
                                                <?php foreach (CustomFields::TYPES as $typeName) { ?>
                                                    <label class="custom-field-type-card">
                                                        <input type="radio" class="visually-hidden" name="type" value="<?php echo $typeName; ?>"
                                                               data-translated="<?php echo in_array($typeName, CustomFields::TRANSLATED_TYPES, true) ? '1' : '0'; ?>"
                                                               <?php if ($typeName === $type) echo 'checked'; ?>>
                                                        <span class="custom-field-type-icon"><i class="fa-light fa-fw fa-<?php echo $typeIcons[$typeName]; ?>"></i></span>
                                                        <span class="custom-field-type-text">
                                                            <strong><?php echo $typeNames[$typeName]; ?></strong>
                                                            <small><?php echo $text('CUSTOM_FIELD_TYPE_' . strtoupper($typeName) . '_HELP'); ?></small>
                                                        </span>
                                                    </label>
                                                <?php } ?>
                                            </div>
                                            <?php echo $error('type'); ?>
                                        </div>
                                    </div>

                                    <div class="row mb-3 js-custom-field-for" data-types="select">
                                        <label class="col-xl-3 col-xxl-2 col-form-label" for="custom-field-options">
                                            <?php echo $text('CUSTOM_FIELD_OPTIONS', 'Choices'); ?>&nbsp;<span class="text-danger">*</span>
                                        </label>
                                        <div class="col-xl-9 col-xxl-8">
                                            <div class="custom-field-options">
                                                <?php foreach ($languages as $index => $language) {
                                                    $langId = (int) $language['id']; ?>
                                                    <div class="custom-field-options-language<?php if ($index > 0) echo ' js-custom-field-translated'; ?>">
                                                        <?php if ($multilingual) { ?>
                                                            <div class="small text-muted mb-1">
                                                                <?php if ($language['image'] !== '') { ?><img src="<?php echo HtmlUtils::url($language['image']); ?>" alt="" width="16"><?php } ?>
                                                                <?php echo HtmlUtils::escape($language['title']); ?>
                                                            </div>
                                                        <?php } ?>
                                                        <textarea class="form-control<?php if ($index === 0 && isset($fieldErrors['options'])) echo ' is-invalid'; ?>"
                                                                  name="options[<?php echo $langId; ?>]" rows="5"
                                                                  <?php if ($index === 0) echo 'id="custom-field-options"'; ?>><?php echo HtmlUtils::escape(implode("\n", $field['options'][$langId] ?? [])); ?></textarea>
                                                    </div>
                                                <?php } ?>
                                            </div>
                                            <?php echo $error('options'); ?>
                                            <div class="form-text"><?php echo $text('CUSTOM_FIELD_OPTIONS_HELP', 'One choice per line.'); ?></div>
                                        </div>
                                    </div>

                                    <div class="row mb-3 js-custom-field-for" data-types="number">
                                        <label class="col-xl-3 col-xxl-2 col-form-label" for="custom-field-unit"><?php echo $text('CUSTOM_FIELD_UNIT', 'Unit'); ?></label>
                                        <div class="col-xl-9 col-xxl-8">
                                            <input type="text" class="form-control custom-field-unit" id="custom-field-unit" name="unit"
                                                   maxlength="<?php echo CustomFields::MAX_UNIT; ?>" value="<?php echo HtmlUtils::escape($field['unit']); ?>">
                                            <div class="form-text"><?php echo $text('CUSTOM_FIELD_UNIT_HELP', 'Shown after the number on the page: €, m², km…'); ?></div>
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <label class="col-xl-3 col-xxl-2 col-form-label" for="custom-field-help"><?php echo $text('CUSTOM_FIELD_HELP', 'Help text'); ?></label>
                                        <div class="col-xl-9 col-xxl-8">
                                            <input type="text" class="form-control" id="custom-field-help" name="help"
                                                   maxlength="<?php echo CustomFields::MAX_HELP; ?>" value="<?php echo HtmlUtils::escape($field['help']); ?>">
                                            <div class="form-text"><?php echo $text('CUSTOM_FIELD_HELP_HELP', 'Shown under the field, for whoever fills it in.'); ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-4 form-aside">
                            <div class="card admin-panel-card mb-3">
                                <div class="card-body">
                                    <legend><?php echo $text('SETTINGS', 'Settings'); ?></legend>

                                    <?php if ($multilingual) { ?>
                                        <div class="mb-3">
                                            <input type="hidden" name="multi" value="0">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" role="switch" id="custom-field-multi" name="multi" value="1"
                                                       <?php if ($field['multi']) echo 'checked'; ?>>
                                                <label class="form-check-label" for="custom-field-multi"><?php echo $text('CUSTOM_FIELD_TRANSLATED', 'Translated'); ?></label>
                                            </div>
                                            <div class="form-text"><?php echo $text('CUSTOM_FIELD_TRANSLATED_HELP'); ?></div>
                                        </div>
                                    <?php } ?>

                                    <div class="mb-4">
                                        <input type="hidden" name="shown" value="0">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch" id="custom-field-shown" name="shown" value="1"
                                                   <?php if ($field['shown']) echo 'checked'; ?>>
                                            <label class="form-check-label" for="custom-field-shown"><?php echo $text('CUSTOM_FIELD_SHOWN', 'Shown on the page'); ?></label>
                                        </div>
                                        <div class="form-text"><?php echo $text('CUSTOM_FIELD_SHOWN_HELP'); ?></div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label" for="custom-field-name"><?php echo $text('CUSTOM_FIELD_NAME', 'Identifier'); ?></label>
                                        <?php if ($isNew) { ?>
                                            <input type="text" class="form-control font-monospace<?php if (isset($fieldErrors['name'])) echo ' is-invalid'; ?>"
                                                   id="custom-field-name" name="name" maxlength="64" pattern="[a-z][a-z0-9_]*"
                                                   autocomplete="off" spellcheck="false"
                                                   value="<?php echo HtmlUtils::escape($field['name']); ?>">
                                            <?php echo $error('name'); ?>
                                            <div class="form-text"><?php echo $text('CUSTOM_FIELD_NAME_HELP'); ?></div>
                                        <?php } else { ?>
                                            <input type="text" class="form-control font-monospace" id="custom-field-name" readonly
                                                   value="<?php echo HtmlUtils::escape($field['name']); ?>">
                                            <div class="form-text"><?php echo $text('CUSTOM_FIELD_NAME_LOCKED'); ?></div>
                                        <?php } ?>
                                    </div>

                                    <div class="mb-3">
                                        <div class="form-label"><?php echo $text('CUSTOM_FIELD_CODE', 'Code for the theme'); ?></div>
                                        <div class="custom-field-code">
                                            <code class="js-custom-field-snippet"><?php echo HtmlUtils::escape($snippet($field['name'] !== '' ? $field['name'] : 'field')); ?></code>
                                            <button type="button" class="btn btn-sm btn-outline-secondary js-custom-field-copy"
                                                    data-copy="<?php echo HtmlUtils::escape($snippet($field['name'] !== '' ? $field['name'] : 'field')); ?>"
                                                    data-copied="<?php echo $text('COPIED', 'copied!'); ?>">
                                                <i class="fa-light fa-fw fa-copy"></i> <?php echo $text('COPY', 'Copy'); ?>
                                            </button>
                                        </div>
                                        <div class="form-text"><?php echo $text('CUSTOM_FIELD_CODE_HELP'); ?></div>
                                    </div>

                                    <div class="d-flex flex-wrap gap-2 pt-2">
                                        <button type="submit" class="btn btn-success">
                                            <i class="fa-light fa-fw fa-floppy-disk"></i> <?php echo $text('SAVE', 'Save'); ?>
                                        </button>
                                        <a href="<?php echo HtmlUtils::escape($listUrl); ?>" class="btn btn-outline-secondary"><?php echo $text('BACK_TO_LIST', 'Back to list'); ?></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            <?php } ?>
        </main>
    </div>
</div>
