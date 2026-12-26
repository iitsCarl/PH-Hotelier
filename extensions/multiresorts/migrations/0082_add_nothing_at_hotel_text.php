<?php

use DevCarl\Extensions\Multiresorts\Setup\Translations;

/**
 * The text of a booking whose prepayment covers the whole stay and is not paid
 * yet: nothing is paid at the hotel, where the booking page and the e-mails said
 * the stay was fully paid. Other languages use the English text, then their
 * catalogue of translations; an existing text is left untouched.
 */
return static function (\PDO $db): void {
    $languages = $db->query('SELECT id, tag FROM pm_lang ORDER BY main DESC, `rank`, id')->fetchAll(\PDO::FETCH_ASSOC);
    if ($languages === []) {
        return;
    }

    $texts = [
        'MR_NOTHING_AT_HOTEL' => ['en' => 'Nothing to pay at the hotel', 'fr' => 'Rien à régler à l’hôtel']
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
