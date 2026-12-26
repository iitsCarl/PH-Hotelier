<?php

use DevCarl\Common\Utils\HtmlUtils;

debug_backtrace() || die('Direct access not permitted');

/*
 * The custom fields in the tab of a language of the form of an item ($model->customFields, $id_lang): the translated
 * fields in every tab, the others in the tab of the main language only.
 */
$customFieldEditor = $model->customFields;
$customFieldsOfTab = $customFieldEditor->fieldsOfTab((int) $id_lang);
if ($customFieldsOfTab) {
    $customFieldText = static function ($key, $fallback = '') use ($adminContext) {
        $value = $adminContext->texts[$key] ?? '';
        return is_string($value) && $value !== '' ? $value : $fallback;
    };
    $customFieldsShared = count($languages) > 1;
    // The labels are in the main language of the site, which their hyphenation follows.
    $customFieldsLabelLang = '';
    foreach ($languages as $customFieldsTag => $customFieldsLanguage) {
        if (defined('PMS_DEFAULT_LANG') && (int) ($customFieldsLanguage['id'] ?? 0) === (int) PMS_DEFAULT_LANG && is_string($customFieldsTag)) {
            $customFieldsLabelLang = ' lang="' . HtmlUtils::escape($customFieldsTag) . '"';
        }
    } ?>
    <fieldset class="custom-fields-block mt-5">
        <legend>
            <span><?php echo HtmlUtils::escape($customFieldText('CUSTOM_FIELDS', 'Custom fields')); ?></span>
            <?php if (($_SESSION['user']['type'] ?? '') === 'administrator') { ?>
                <a class="custom-fields-manage" href="module=<?php echo HtmlUtils::escape(rawurlencode(MODULE)); ?>&amp;view=fields">
                    <i class="fa-light fa-fw fa-sliders"></i> <?php echo HtmlUtils::escape($customFieldText('CUSTOM_FIELDS_MANAGE', 'Manage the fields')); ?>
                </a>
            <?php } ?>
        </legend>
        <?php
        foreach ($customFieldsOfTab as $customFieldId => $customField) {
            $customFieldLang = $customFieldEditor->storageLang($customField, (int) $id_lang);
            $customFieldName = 'custom_field[' . (int) $customFieldId . '][' . $customFieldLang . ']';
            $customFieldInput = 'custom-field-' . (int) $customFieldId . '-' . (int) $id_lang;
            $customFieldValue = $customFieldEditor->value((int) $customFieldId, $customFieldLang);
            $customFieldError = $customFieldEditor->error((int) $customFieldId, $customFieldLang);
            $customFieldInvalid = $customFieldError !== '' ? ' is-invalid' : '';
            $customFieldHelpId = $customField['help'] !== '' ? $customFieldInput . '-help' : '';
            $customFieldDescribed = $customFieldHelpId !== '' ? ' aria-describedby="' . $customFieldHelpId . '"' : ''; ?>
            <div class="row mb-3">
                <label class="col-xl-3 col-xxl-2 col-form-label" for="<?php echo $customFieldInput; ?>" id="<?php echo $customFieldInput; ?>-label">
                    <span<?php echo $customFieldsLabelLang; ?>><?php echo HtmlUtils::escape($customFieldEditor->label($customField)); ?></span>
                    <?php if ($customFieldsShared && $customFieldLang === 0) { ?>
                        <span class="custom-field-scope d-block" title="<?php echo HtmlUtils::escape($customFieldText('CUSTOM_FIELD_ALL_LANGUAGES_HELP')); ?>">
                            <i class="fa-light fa-fw fa-globe"></i> <?php echo HtmlUtils::escape($customFieldText('CUSTOM_FIELD_ALL_LANGUAGES', 'All languages')); ?>
                        </span>
                    <?php } ?>
                </label>
                <div class="col-xl-9 col-xxl-7">
                    <?php
                    switch ($customField['type']) {
                        case 'textarea': ?>
                            <textarea class="form-control<?php echo $customFieldInvalid; ?>" id="<?php echo $customFieldInput; ?>"
                                      name="<?php echo $customFieldName; ?>" rows="4"<?php echo $customFieldDescribed; ?>><?php echo HtmlUtils::escape($customFieldValue); ?></textarea>
                            <?php break;

                        case 'number': ?>
                            <div class="input-group custom-field-number">
                                <input type="text" inputmode="decimal" class="form-control<?php echo $customFieldInvalid; ?>" id="<?php echo $customFieldInput; ?>"
                                       name="<?php echo $customFieldName; ?>" value="<?php echo HtmlUtils::escape($customFieldValue); ?>"<?php echo $customFieldDescribed; ?>>
                                <?php if ($customField['unit'] !== '') { ?>
                                    <span class="input-group-text"><?php echo HtmlUtils::escape($customField['unit']); ?></span>
                                <?php } ?>
                            </div>
                            <?php break;

                        case 'url': ?>
                            <input type="text" inputmode="url" class="form-control<?php echo $customFieldInvalid; ?>" id="<?php echo $customFieldInput; ?>"
                                   name="<?php echo $customFieldName; ?>" value="<?php echo HtmlUtils::escape($customFieldValue); ?>"
                                   placeholder="https://" autocomplete="off" spellcheck="false"<?php echo $customFieldDescribed; ?>>
                            <?php break;

                        case 'date': ?>
                            <input type="date" class="form-control custom-field-date<?php echo $customFieldInvalid; ?>" id="<?php echo $customFieldInput; ?>"
                                   name="<?php echo $customFieldName; ?>" value="<?php echo HtmlUtils::escape($customFieldValue); ?>"<?php echo $customFieldDescribed; ?>>
                            <?php break;

                        case 'checkbox': ?>
                            <input type="hidden" name="<?php echo $customFieldName; ?>" value="">
                            <div class="form-check form-switch pt-2">
                                <input type="checkbox" role="switch" class="form-check-input" id="<?php echo $customFieldInput; ?>"
                                       name="<?php echo $customFieldName; ?>" value="1"<?php if ($customFieldValue === '1') echo ' checked'; ?>
                                       aria-labelledby="<?php echo $customFieldInput; ?>-label"<?php echo $customFieldDescribed; ?>>
                            </div>
                            <?php break;

                        case 'select':
                            $customFieldOptions = $customFieldEditor->options($customField, $customFieldLang);
                            if ($customFieldValue !== '' && !in_array($customFieldValue, $customFieldOptions, true)) {
                                $customFieldOptions[] = $customFieldValue;
                            } ?>
                            <select class="form-select<?php echo $customFieldInvalid; ?>" id="<?php echo $customFieldInput; ?>"
                                    name="<?php echo $customFieldName; ?>"<?php echo $customFieldDescribed; ?>>
                                <option value="">–</option>
                                <?php foreach ($customFieldOptions as $customFieldOption) { ?>
                                    <option value="<?php echo HtmlUtils::escape($customFieldOption); ?>"<?php if ($customFieldOption === $customFieldValue) echo ' selected'; ?>><?php echo HtmlUtils::escape($customFieldOption); ?></option>
                                <?php } ?>
                            </select>
                            <?php break;

                        default: ?>
                            <input type="text" class="form-control<?php echo $customFieldInvalid; ?>" id="<?php echo $customFieldInput; ?>"
                                   name="<?php echo $customFieldName; ?>" value="<?php echo HtmlUtils::escape($customFieldValue); ?>"<?php echo $customFieldDescribed; ?>>
                            <?php
                    }
                    if ($customFieldError !== '') { ?>
                        <p class="text-danger w-100 mb-0" data-field-error><?php echo HtmlUtils::escape($customFieldText($customFieldError, $customFieldError)); ?></p>
                    <?php }
                    if ($customFieldHelpId !== '') { ?>
                        <div class="form-text" id="<?php echo $customFieldHelpId; ?>"><?php echo HtmlUtils::escape($customField['help']); ?></div>
                    <?php } ?>
                </div>
            </div>
            <?php
        } ?>
    </fieldset>
    <?php
}
