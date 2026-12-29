<?php

namespace DevCarl\Extensions\Venues;

use PDO;
use DevCarl\Common\Core\Extensions\ExtensionRegistry;
use DevCarl\Extensions\Venues\Controllers\VenuesController;

/**
 * Entry point of the Events & Venues extension.
 *
 * Enabling activates the Venues page and main navigation menu item.
 * Disabling hides both cleanly while keeping all venues and bookings intact.
 */
class Extension extends \DevCarl\Common\Core\Extensions\Extension
{
    public const PAGE_MODEL = 'venues_list';

    public function register(ExtensionRegistry $registry): void
    {
        $registry->frontRoute(self::PAGE_MODEL, [
            'GET' => [VenuesController::class, 'index'],
            'POST' => [VenuesController::class, 'submit'],
        ]);
    }

    public function onEnable($db): void
    {
        $this->setMenuVisibility($db, true);
    }

    public function onDisable($db): void
    {
        $this->setMenuVisibility($db, false);
    }

    private function setMenuVisibility($db, bool $visible): void
    {
        if (!$db instanceof PDO) {
            return;
        }
        $flag = $visible ? 1 : 0;

        $pageStmt = $db->prepare('SELECT id FROM pm_page WHERE page_model = :model');
        if (!$pageStmt || !$pageStmt->execute([':model' => self::PAGE_MODEL])) {
            return;
        }
        $pageIds = array_map('intval', array_unique($pageStmt->fetchAll(PDO::FETCH_COLUMN) ?: []));
        if ($pageIds === []) {
            return;
        }

        $updPage = $db->prepare('UPDATE pm_page SET checked = :flag WHERE page_model = :model');
        $updPage->execute([':flag' => $flag, ':model' => self::PAGE_MODEL]);

        $inIds = implode(',', $pageIds);
        $updMenu = $db->prepare("UPDATE pm_menu SET checked = :flag WHERE item_type = 'page' AND id_item IN ({$inIds})");
        $updMenu->execute([':flag' => $flag]);
    }
}
