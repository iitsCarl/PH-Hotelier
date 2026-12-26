<?php

use DevCarl\Extensions\Multiresorts\Setup\Translations;

/**
 * Payments by PayHere (Sri Lanka). A guest may be charged in rupees while the
 * booking stays in the currency of the site: each payment keeps the amount
 * and the currency charged beside its amount in the currency of the booking.
 * Texts of the booking page: the method, the choice of the rupee, the amount
 * charged. Other languages use the English text, then their catalogue of
 * translations; an existing text is left untouched.
 */
return static function (\PDO $db): void {
    $exists = $db->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column');
    foreach ([
        'charged_amount' => 'ADD COLUMN `charged_amount` decimal(14,2) NULL AFTER `currency`',
        'charged_currency' => 'ADD COLUMN `charged_currency` varchar(3) NULL AFTER `charged_amount`'
    ] as $column => $definition) {
        $exists->execute([':table' => 'pm_booking_payment', ':column' => $column]);
        if ($exists->fetchColumn() === false) {
            $db->exec('ALTER TABLE pm_booking_payment ' . $definition);
        }
    }

    $languages = $db->query('SELECT id, tag FROM pm_lang ORDER BY main DESC, `rank`, id')->fetchAll(\PDO::FETCH_ASSOC);
    if ($languages === []) {
        return;
    }

    $texts = [
        'MR_PAYMENT_PAYHERE' => ['en' => 'PayHere', 'fr' => 'PayHere'],
        'MR_PAYMENT_PAYHERE_NOTE' => ['en' => 'Card or mobile wallet, on the secure page of PayHere.', 'fr' => 'Carte ou portefeuille mobile, sur la page sécurisée de PayHere.'],
        'MR_PAY_IN_RUPEES' => ['en' => 'Pay in Sri Lankan rupees: %s (card issued in Sri Lanka)', 'fr' => 'Payer en roupies srilankaises : %s (carte émise au Sri Lanka)'],
        'MR_AMOUNT_CHARGED' => ['en' => 'Amount charged: %s', 'fr' => 'Montant débité : %s']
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
