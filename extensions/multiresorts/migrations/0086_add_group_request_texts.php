<?php

use DevCarl\Extensions\Multiresorts\Setup\Translations;

/**
 * The request of a larger party than a hotel books online: on the hotel page,
 * under the message that asks it to get in touch, the request to the hotel with
 * its own title and introduction (templates/views/partials/multiresorts_unavailable.php).
 * Other languages use the English text, then their catalogue of translations; an
 * existing text is left untouched.
 */
return static function (\PDO $db): void {
    $languages = $db->query('SELECT id, tag FROM pm_lang ORDER BY main DESC, `rank`, id')->fetchAll(\PDO::FETCH_ASSOC);
    if ($languages === []) {
        return;
    }
    $texts = [
        'MR_GROUP_TITLE' => ['en' => 'Request a stay for your group', 'fr' => 'Demandez un séjour pour votre groupe'],
        'MR_GROUP_REQUEST_INTRO' => [
            'en' => 'Send your request with your dates and the size of your group: the hotel answers you by e-mail. Nothing is booked or paid now.',
            'fr' => "Envoyez votre demande avec vos dates et la taille de votre groupe : l'hôtel vous répond par e-mail. Rien n'est réservé ni payé maintenant."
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
