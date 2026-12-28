<?php

namespace DevCarl\Common\Services;

use PDO;

/**
 * Per-user module permission overrides stored in pm_option (scope: "admin",
 * key: "user_permissions.<user_id>").
 *
 * When a user has no override stored, their role's default <roles> matrix from
 * each module's config.xml applies. Administrators always keep full access so
 * they can never accidentally lock themselves out.
 */
final class UserPermissions
{
    public const SCOPE = 'admin';
    public const VALID = ['view', 'add', 'edit', 'delete', 'publish', 'upload'];

    /** @var array<int,array<string,string[]>|null> */
    private static $cache = [];

    private static function key(int $userId): string
    {
        return 'user_permissions.' . $userId;
    }

    /**
     * Load custom module permissions for a user, or null when using role defaults.
     *
     * @param PDO|false $db
     * @return array<string,string[]>|null
     */
    public static function get($db, int $userId): ?array
    {
        if ($userId <= 0 || $db === false || !$db instanceof PDO) {
            return null;
        }
        if (array_key_exists($userId, self::$cache)) {
            return self::$cache[$userId];
        }
        try {
            $raw = (new OptionStore($db))->get(self::SCOPE, self::key($userId), null);
        } catch (\Throwable $e) {
            $raw = null;
        }
        $parsed = is_array($raw) ? self::sanitizeMatrix($raw) : null;
        self::$cache[$userId] = $parsed;

        return $parsed;
    }

    /**
     * Save custom module permissions for a user.
     *
     * @param PDO|false $db
     * @param array<string,mixed> $matrix module_name => string[]
     */
    public static function save($db, int $userId, array $matrix): bool
    {
        if ($userId <= 0 || $db === false || !$db instanceof PDO) {
            return false;
        }
        $clean = self::sanitizeMatrix($matrix);
        unset(self::$cache[$userId]);
        try {
            return (new OptionStore($db))->set(self::SCOPE, self::key($userId), $clean);
        } catch (\Throwable $e) {
            error_log('Unable to save user permissions: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove a user's custom override so they inherit their role's defaults again.
     *
     * @param PDO|false $db
     */
    public static function reset($db, int $userId): bool
    {
        if ($userId <= 0 || $db === false || !$db instanceof PDO) {
            return false;
        }
        unset(self::$cache[$userId]);
        try {
            return (new OptionStore($db))->delete(self::SCOPE, self::key($userId));
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Default Receptionist front-desk matrix: walk-in bookings, confirming
     * bookings, recording payments, and read-only room/rate/property lookup.
     * Note: "room_block" (blocking dates for cleaning/maintenance) is restricted
     * to Administrator and Manager by default.
     *
     * @return array<string,string[]>
     */
    public static function receptionistPreset(): array
    {
        return [
            'booking' => ['view', 'edit'],
            'availability_request' => ['view', 'edit'],
            'rate' => ['view'],
            'room' => ['view'],
            'hotel' => ['view'],
            'hotel_activity' => ['view'],
            'hotel_activity_session' => ['view'],
            'service' => ['view'],
            'room_block' => ['view'],
        ];
    }

    /**
     * @param array<string,mixed> $matrix
     * @return array<string,string[]>
     */
    public static function sanitizeMatrix(array $matrix): array
    {
        $clean = [];
        foreach ($matrix as $module => $perms) {
            if (!is_string($module) || preg_match('/^[a-z][a-z0-9_]{0,60}$/', $module) !== 1) {
                continue;
            }
            if (!is_array($perms)) {
                $clean[$module] = ['no_access'];
                continue;
            }
            $list = [];
            foreach ($perms as $p) {
                if (is_string($p) && in_array($p, self::VALID, true) && !in_array($p, $list, true)) {
                    $list[] = $p;
                }
            }
            $clean[$module] = $list !== [] ? $list : ['no_access'];
        }

        return $clean;
    }
}
