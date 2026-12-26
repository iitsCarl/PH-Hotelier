<?php

/**
 * Payments by Xendit (Invoices API v2): cards, GCash, Maya, GrabPay, QRPh,
 * e-wallets and bank transfers. Inserts the front-office booking texts when
 * absent, leaving existing texts untouched.
 */
return static function (\PDO $db): void {
    $languages = $db->query('SELECT id, tag FROM pm_lang ORDER BY main DESC, `rank`, id')->fetchAll(\PDO::FETCH_ASSOC);
    if ($languages === []) {
        return;
    }

    $texts = [
        'MR_PAYMENT_XENDIT' => [
            'en' => 'Xendit',
            'fr' => 'Xendit'
        ],
        'MR_PAYMENT_XENDIT_NOTE' => [
            'en' => 'Card, GCash, Maya, GrabPay, QRPh, e-wallet or bank transfer, on the secure page of Xendit.',
            'fr' => 'Carte, portefeuille mobile ou virement bancaire, sur la page sécurisée de Xendit.'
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
            $insertText->execute([
                ':id' => $id,
                ':lang' => (int) $language['id'],
                ':name' => $name,
                ':value' => $values[$tag] ?? $values['en']
            ]);
        }
    }
};
