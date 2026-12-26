<?php

use DevCarl\Extensions\Multiresorts\Setup\Translations;

/**
 * How many adults and children one booking takes online: a setting of the site
 * (tab Booking, 12 adults and 8 children by default, as before), which each hotel
 * may replace (pm_hotel.search_adults and search_children, empty to follow the
 * site; see src/Booking/GuestLimits.php), such as a group house rented as a whole.
 * A larger party reads why the search shows nothing, in the texts below. Other
 * languages use the English text, then their catalogue of translations; an
 * existing text is left untouched.
 */
return static function (\PDO $db): void {
    $exists = $db->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column');
    $after = 'standard_cancellation';
    foreach (['search_adults', 'search_children'] as $column) {
        $exists->execute([':table' => 'pm_hotel', ':column' => $column]);
        if ($exists->fetchColumn() === false) {
            $db->exec('ALTER TABLE pm_hotel ADD COLUMN `' . $column . '` varchar(3) NULL AFTER `' . $after . '`');
        }
        $after = $column;
    }

    $languages = $db->query('SELECT id, tag FROM pm_lang ORDER BY main DESC, `rank`, id')->fetchAll(\PDO::FETCH_ASSOC);
    if ($languages === []) {
        return;
    }
    $texts = [
        // %1$s and %2$s are "12 adults" and "8 children" (MR_N_ADULTS, MR_N_CHILD…), singular or plural.
        'MR_ERROR_SEARCH_GUESTS' => [
            'en' => 'Online bookings are limited to %1$s and %2$s. For larger groups, please contact us.',
            'fr' => 'La réservation en ligne est limitée à %1$s et %2$s. Pour un groupe plus nombreux, contactez-nous.'
        ],
        'MR_ERROR_SEARCH_ADULTS' => [
            'en' => 'Online bookings are limited to %s. For larger groups, please contact us.',
            'fr' => 'La réservation en ligne est limitée à %s. Pour un groupe plus nombreux, contactez-nous.'
        ]
    ];
    $found = $db->prepare('SELECT 1 FROM pm_text WHERE name = :name LIMIT 1');
    $insertText = $db->prepare('INSERT INTO pm_text (id, lang, name, value) VALUES (:id, :lang, :name, :value)');
    foreach ($texts as $name => $values) {
        $found->execute([':name' => $name]);
        if ($found->fetchColumn() !== false) {
            continue;
        }
        $id = (int) $db->query('SELECT COALESCE(MAX(id), 0) + 1 FROM pm_text')->fetchColumn();
        foreach ($languages as $language) {
            $tag = strtolower(substr((string) $language['tag'], 0, 2));
            $insertText->execute([':id' => $id, ':lang' => (int) $language['id'], ':name' => $name, ':value' => $values[$tag] ?? $values['en']]);
        }
    }

    Translations::apply($db);
};
