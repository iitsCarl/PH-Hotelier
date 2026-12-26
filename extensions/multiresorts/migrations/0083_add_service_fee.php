<?php

/**
 * One-time fee of a service (module Services), VAT included: counted once
 * per stay on top of a price per night, for each room, guest or quantity
 * chosen, like the price (cleaning after a pet). A price per stay takes it
 * in. Empty: no fee.
 */
return static function (\PDO $db): void {
    $exists = $db->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column');
    $exists->execute([':table' => 'pm_service', ':column' => 'fee']);
    if ($exists->fetchColumn() === false) {
        $db->exec('ALTER TABLE pm_service ADD COLUMN `fee` decimal(10,2) DEFAULT NULL AFTER `price`');
    }
};
