#!/usr/bin/env php
<?php

/**
 * CLI & Cron runner for Interactive Demo Mode auto-reset.
 *
 * Usage:
 *   php bin/demo-reset.php            # Reset only if Demo Mode is enabled and reset timer is due
 *   php bin/demo-reset.php --force    # Reset immediately from the saved baseline snapshot
 *   php bin/demo-reset.php --snapshot # Save a fresh baseline snapshot of all pm_* tables
 *   php bin/demo-reset.php --status   # Print current Demo Mode state and countdown
 *
 * Recommended cron entry (runs every 5 minutes, resets cleanly on the hour):
 *   * /5 * * * * php /path/to/bin/demo-reset.php >/dev/null 2>&1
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
use DevCarl\Common\Services\DemoMode;

$args = array_slice($argv, 1);
$db = new Database(PMS_DB_HOST, PMS_DB_NAME, PMS_DB_PORT, PMS_DB_USER, PMS_DB_PASS);
if (!$db->isConnected) {
    fwrite(STDERR, "Unable to connect to the database.\n");
    exit(1);
}

if (in_array('--status', $args, true)) {
    $s = DemoMode::settings(true);
    $left = DemoMode::secondsUntilReset();
    echo 'Enabled: ' . ($s['enabled'] ? 'yes' : 'no') . "\n";
    echo 'Interval: ' . $s['reset_interval_minutes'] . " min\n";
    echo 'Snapshot: ' . (DemoMode::hasSnapshot() ? date('c', (int) $s['snapshot_at']) . ' (' . $s['snapshot_table_count'] . ' tables, ' . $s['snapshot_row_count'] . ' rows)' : 'none') . "\n";
    echo 'Next reset: ' . ($s['enabled'] && $s['next_reset_at'] > 0 ? date('c', (int) $s['next_reset_at']) . " ({$left}s left)" : 'n/a') . "\n";
    echo 'Last reset: ' . ($s['last_reset_at'] > 0 ? date('c', (int) $s['last_reset_at']) . ' [' . $s['last_reset_status'] . '] ' . $s['last_reset_message'] : 'never') . "\n";
    echo 'Reset count: ' . (int) $s['reset_count'] . "\n";
    exit(0);
}

if (in_array('--snapshot', $args, true)) {
    $res = DemoMode::takeSnapshot($db);
    if (!$res['ok']) {
        fwrite(STDERR, 'Snapshot failed: ' . ($res['error'] ?? 'unknown error') . "\n");
        exit(1);
    }
    echo sprintf("Snapshot saved: %d tables, %d rows, %d bytes.\n", $res['tables'], $res['rows'], $res['bytes']);
    exit(0);
}

if (in_array('--force', $args, true)) {
    $res = DemoMode::restoreSnapshot($db, true);
    if (!$res['ok']) {
        fwrite(STDERR, 'Reset failed: ' . ($res['error'] ?? 'unknown error') . "\n");
        exit(1);
    }
    echo sprintf("Database reset: %d tables, %d rows restored.\n", $res['tables'], $res['rows']);
    exit(0);
}

if (!DemoMode::isDue()) {
    exit(0);
}

$ok = DemoMode::maybeAutoReset($db);
if (!$ok) {
    $s = DemoMode::settings(true);
    if (($s['last_reset_status'] ?? '') === 'error') {
        fwrite(STDERR, 'Auto-reset failed: ' . ($s['last_reset_message'] ?? 'unknown error') . "\n");
        exit(1);
    }
    exit(0);
}
$s = DemoMode::settings(true);
echo 'Auto-reset complete: ' . ($s['last_reset_message'] ?? 'ok') . "\n";
exit(0);
