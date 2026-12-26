<?php

use DevCarl\Common\Services\CustomFieldValues;
use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Models\Content;

/*
 * The custom fields of $customFieldsItem (the article or the page) marked "Shown on the page" (Articles › Custom
 * fields), in their order: a link as a link, a date in the format of the site, a number with its unit, a long text
 * with its line breaks, a box as yes or no. An empty field is left out. A child theme that shows them otherwise
 * reads them with $myArticle->field('name') or $myArticle->fields().
 */
if (isset($customFieldsItem) && $customFieldsItem instanceof Content) {
    $customFieldsShown = array_filter($customFieldsItem->fields(), static function (array $field) {
        return $field['shown'] && ($field['value'] !== null || $field['type'] === 'checkbox');
    });
    if ($customFieldsShown) {
        $customFieldsYesNo = [
            $siteContext->text('YES', ['fr' => 'Oui', 'en' => 'Yes', 'ar' => 'نعم', 'de' => 'Ja', 'es' => 'Sí', 'it' => 'Sì', 'pt' => 'Sim', 'nl' => 'Ja']),
            $siteContext->text('NO', ['fr' => 'Non', 'en' => 'No', 'ar' => 'لا', 'de' => 'Nein', 'es' => 'No', 'it' => 'No', 'pt' => 'Não', 'nl' => 'Nee'])
        ]; ?>
        <dl class="custom-fields">
            <?php foreach ($customFieldsShown as $customFieldName => $customField) { ?>
                <div class="custom-field custom-field-<?php echo HtmlUtils::escape($customField['type']); ?>" data-field="<?php echo HtmlUtils::escape($customFieldName); ?>">
                    <dt><?php echo HtmlUtils::escape($customField['label']); ?></dt>
                    <dd><?php echo CustomFieldValues::html($customField, $customFieldsYesNo); ?></dd>
                </div>
            <?php } ?>
        </dl>
        <?php
    }
}
unset($customFieldsItem);
