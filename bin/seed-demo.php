#!/usr/bin/env php
<?php

/**
 * Presentation Demo Data Seeder for PH Hotelier (CLI only).
 *
 * Adapts automatically to your existing published hotel and room(s).
 * Every seeded booking uses a "DEMO-" reference prefix so it is:
 *  - Idempotent (safe to re-run without creating duplicates)
 *  - Completely removable with `--remove` (never touches real bookings)
 *
 * Usage:
 *   sudo -u ivancarl-hotel php bin/seed-demo.php          # Seed demo data
 *   sudo -u ivancarl-hotel php bin/seed-demo.php --remove # Remove only DEMO-* data
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$root = str_replace('\\', '/', dirname(__DIR__));
if (!is_file($root . '/config/config.php')) {
    fwrite(STDERR, "config/config.php not found. Run setup first.\n");
    exit(1);
}

require $root . '/config/config.php';
define('SYSBASE', $root . '/');
define('DOCBASE', defined('PMS_BASE_PATH') ? (string) PMS_BASE_PATH : '/');
define('ADMIN', false);
if (defined('PMS_TIME_ZONE') && PMS_TIME_ZONE !== '') {
    date_default_timezone_set(PMS_TIME_ZONE);
}

require $root . '/common/core/Autoloader.php';
if (is_file($root . '/vendor/autoload.php')) {
    require_once $root . '/vendor/autoload.php';
}

use DevCarl\Common\Core\Database;
use DevCarl\Common\Core\Extensions\ExtensionManager;
use DevCarl\Extensions\Multiresorts\Services\DemoDataSeeder;

$db = new Database(PMS_DB_HOST, PMS_DB_NAME, PMS_DB_PORT, PMS_DB_USER, PMS_DB_PASS);
if (!$db->isConnected) {
    fwrite(STDERR, "Unable to connect to the database.\n");
    exit(1);
}

$manager = new ExtensionManager($db);
$manager->boot();

if (in_array('--remove', $argv, true)) {
    $res = DemoDataSeeder::remove($db);
    fwrite(STDOUT, 'Removed ' . $res['removed'] . " DEMO-* booking(s) and TR-DEMO group.\n");
    exit(0);
}

$res = DemoDataSeeder::seed($db);
if (!$res['ok']) {
    fwrite(STDERR, ($res['error'] ?? 'Failed to seed demo data.') . "\n");
    exit(1);
}

fwrite(STDOUT, "✓ Demo data ready on '{$res['hotel']}' ({$res['currency']}).\n");
fwrite(STDOUT, "  Created {$res['created']} new DEMO-* booking(s) ({$res['total']} total DEMO-* present).\n");
fwrite(STDOUT, "  Highlights to present:\n");
fwrite(STDOUT, "   • Front Desk:      DEMO-ARR1 (GCash + Pre-Check-In), DEMO-ARR2 (QRPh 30%), DEMO-DEP1 (Auto-Dirty Checkout)\n");
fwrite(STDOUT, "   • Cash Today:      DEMO-INH2\n");
fwrite(STDOUT, "   • SC/PWD + Folio:  DEMO-INH1 (Great for live Extend Stay & Transfer Room demo!)\n");
fwrite(STDOUT, "   • Room Transfer:   DEMO-TR01 → DEMO-TR02 (Shared OR {$res['transferOr']})\n");
fwrite(STDOUT, "   • Pending/Hold:    DEMO-AWT1 (awaiting Xendit), DEMO-PND1 (pending request)\n");
fwrite(STDOUT, "   • Reports & HK:    6 historical bookings + mixed Clean/Inspected/Dirty/OOO units\n");
fwrite(STDOUT, "  To remove later: sudo -u ivancarl-hotel php bin/seed-demo.php --remove\n");
