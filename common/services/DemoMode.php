<?php

namespace DevCarl\Common\Services;

use PDO;

/**
 * Interactive Demo Mode with scheduled database snapshot & restore.
 *
 * Stores settings and gzipped JSON snapshots on disk under config/demo/
 * (outside the database so restoring tables never overwrites Demo Mode state
 * or turns Demo Mode off).
 *
 * Zero database migrations required.
 */
final class DemoMode
{
    private const DIR_REL = 'config/demo/';
    private const SETTINGS_FILE = 'settings.json';
    private const SNAPSHOT_FILE = 'snapshot.json.gz';
    private const LOCK_FILE = 'reset.lock';
    private const APK_FILE = 'android-demo.apk';

    public const DEFAULT_INTERVAL_MINUTES = 60;
    public const MIN_INTERVAL_MINUTES = 5;
    public const MAX_INTERVAL_MINUTES = 1440;

    /** Demo accounts provisioned across core and extension roles. */
    public const ROLE_PRESETS = [
        'administrator' => ['login' => 'demo_admin', 'email' => 'demo.admin@example.test', 'firstname' => 'Demo', 'lastname' => 'Administrator'],
        'manager' => ['login' => 'demo_manager', 'email' => 'demo.manager@example.test', 'firstname' => 'Demo', 'lastname' => 'Manager'],
        'editor' => ['login' => 'demo_editor', 'email' => 'demo.editor@example.test', 'firstname' => 'Demo', 'lastname' => 'Editor'],
        'receptionist' => ['login' => 'demo_receptionist', 'email' => 'demo.receptionist@example.test', 'firstname' => 'Demo', 'lastname' => 'Receptionist'],
        'housekeeping' => ['login' => 'demo_housekeeping', 'email' => 'demo.housekeeping@example.test', 'firstname' => 'Demo', 'lastname' => 'Housekeeping'],
        'hotel' => ['login' => 'demo_hotel', 'email' => 'demo.hotel@example.test', 'firstname' => 'Demo', 'lastname' => 'Owner'],
        'registered' => ['login' => 'demo_guest', 'email' => 'demo.guest@example.test', 'firstname' => 'Demo', 'lastname' => 'Guest'],
    ];

    /** Admin modules locked for demo accounts so system configuration cannot be altered. */
    public const PROTECTED_MODULES = ['demo', 'settings', 'extensions', 'import', 'diagnostic', 'user', 'trash'];

    /** Tables skipped from snapshot/restore (ephemeral rate-limit counters). */
    private const SKIP_TABLES = ['pm_rate_limit'];

    /** @var array<string,mixed>|null */
    private static $settingsCache = null;

    public static function dir(): string
    {
        $base = defined('SYSBASE') ? SYSBASE : (dirname(__DIR__, 2) . '/');
        return rtrim(str_replace('\\', '/', $base), '/') . '/' . self::DIR_REL;
    }

    public static function settingsPath(): string
    {
        return self::dir() . self::SETTINGS_FILE;
    }

    public static function snapshotPath(): string
    {
        return self::dir() . self::SNAPSHOT_FILE;
    }

    public static function lockPath(): string
    {
        return self::dir() . self::LOCK_FILE;
    }

    public static function apkPath(): string
    {
        return self::dir() . self::APK_FILE;
    }

    public static function defaults(): array
    {
        return [
            'enabled' => false,
            'reset_interval_minutes' => self::DEFAULT_INTERVAL_MINUTES,
            'block_emails' => true,
            'guard_system_settings' => true,
            'show_login_hint' => true,
            'snapshot_at' => 0,
            'snapshot_size_bytes' => 0,
            'snapshot_table_count' => 0,
            'snapshot_row_count' => 0,
            'last_reset_at' => 0,
            'next_reset_at' => 0,
            'last_reset_status' => '',
            'last_reset_message' => '',
            'reset_count' => 0,
            'demo_user_ids' => [],
            'demo_users' => [],
            'apk_filename' => '',
            'apk_size_bytes' => 0,
            'apk_uploaded_at' => 0,
            'apk_version' => '',
            'apk_external_url' => '',
        ];
    }

    public static function settings(bool $fresh = false): array
    {
        if (!$fresh && self::$settingsCache !== null) {
            return self::$settingsCache;
        }
        $defaults = self::defaults();
        $path = self::settingsPath();
        if (!is_file($path)) {
            self::$settingsCache = $defaults;
            return $defaults;
        }
        $raw = @file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            self::$settingsCache = $defaults;
            return $defaults;
        }
        $merged = array_replace($defaults, $decoded);
        $merged['enabled'] = !empty($merged['enabled']);
        $merged['block_emails'] = !empty($merged['block_emails']);
        $merged['guard_system_settings'] = !empty($merged['guard_system_settings']);
        $merged['show_login_hint'] = !empty($merged['show_login_hint']);
        $merged['reset_interval_minutes'] = max(
            self::MIN_INTERVAL_MINUTES,
            min(self::MAX_INTERVAL_MINUTES, (int) $merged['reset_interval_minutes'])
        );
        $merged['demo_user_ids'] = array_values(array_unique(array_map('intval', is_array($merged['demo_user_ids']) ? $merged['demo_user_ids'] : [])));
        $merged['demo_users'] = is_array($merged['demo_users']) ? array_values($merged['demo_users']) : [];
        $merged['apk_filename'] = trim((string) ($merged['apk_filename'] ?? ''));
        $merged['apk_size_bytes'] = max(0, (int) ($merged['apk_size_bytes'] ?? 0));
        $merged['apk_uploaded_at'] = max(0, (int) ($merged['apk_uploaded_at'] ?? 0));
        $merged['apk_version'] = trim((string) ($merged['apk_version'] ?? ''));
        $merged['apk_external_url'] = trim((string) ($merged['apk_external_url'] ?? ''));
        self::$settingsCache = $merged;
        return $merged;
    }

    public static function ensureStorageDir(): void
    {
        $dir = self::dir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $htaccess = $dir . '.htaccess';
        if (!is_file($htaccess)) {
            $rules = "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
                . "<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n";
            @file_put_contents($htaccess, $rules);
        }
        $index = $dir . 'index.php';
        if (!is_file($index)) {
            @file_put_contents($index, "<?php\nhttp_response_code(403);\nexit;\n");
        }
    }

    public static function saveSettings(array $settings): bool
    {
        self::ensureStorageDir();
        $clean = array_replace(self::defaults(), $settings);
        $clean['enabled'] = !empty($clean['enabled']);
        $clean['block_emails'] = !empty($clean['block_emails']);
        $clean['guard_system_settings'] = !empty($clean['guard_system_settings']);
        $clean['show_login_hint'] = !empty($clean['show_login_hint']);
        $clean['reset_interval_minutes'] = max(
            self::MIN_INTERVAL_MINUTES,
            min(self::MAX_INTERVAL_MINUTES, (int) $clean['reset_interval_minutes'])
        );
        $clean['demo_user_ids'] = array_values(array_unique(array_filter(array_map('intval', is_array($clean['demo_user_ids']) ? $clean['demo_user_ids'] : []), static fn(int $id): bool => $id > 0)));
        $clean['demo_users'] = is_array($clean['demo_users']) ? array_values($clean['demo_users']) : [];
        $clean['apk_filename'] = trim((string) ($clean['apk_filename'] ?? ''));
        $clean['apk_size_bytes'] = max(0, (int) ($clean['apk_size_bytes'] ?? 0));
        $clean['apk_uploaded_at'] = max(0, (int) ($clean['apk_uploaded_at'] ?? 0));
        $clean['apk_version'] = trim((string) ($clean['apk_version'] ?? ''));
        $clean['apk_external_url'] = trim((string) ($clean['apk_external_url'] ?? ''));

        $json = json_encode($clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json)) {
            return false;
        }
        $path = self::settingsPath();
        $tmp = $path . '.tmp.' . getmypid();
        if (@file_put_contents($tmp, $json, LOCK_EX) === false) {
            return false;
        }
        @chmod($tmp, 0640);
        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            return false;
        }
        self::$settingsCache = $clean;
        return true;
    }

    public static function isEnabled(): bool
    {
        return self::settings()['enabled'] === true;
    }

    public static function blocksEmails(): bool
    {
        $s = self::settings();
        return $s['enabled'] === true && $s['block_emails'] === true;
    }

    public static function guardsSystem(): bool
    {
        $s = self::settings();
        return $s['enabled'] === true && $s['guard_system_settings'] === true;
    }

    /**
     * Return demo account credentials to display on the login page when
     * Demo Mode is enabled and "Show demo credentials on login page" is on.
     *
     * @return array<int,array{role:string,login:string,email:string,password:string}>
     */
    public static function loginCredentials(): array
    {
        $s = self::settings();
        if (!$s['enabled'] || empty($s['show_login_hint']) || $s['demo_users'] === []) {
            return [];
        }
        $out = [];
        foreach ($s['demo_users'] as $meta) {
            if (!is_array($meta) || empty($meta['role']) || empty($meta['login'])) {
                continue;
            }
            $out[] = [
                'role' => (string) $meta['role'],
                'login' => (string) $meta['login'],
                'email' => (string) ($meta['email'] ?? ''),
                'password' => (string) ($meta['demo_password'] ?? ''),
            ];
        }
        return $out;
    }

    public static function hasSnapshot(): bool
    {
        $path = self::snapshotPath();
        return is_file($path) && filesize($path) > 0;
    }

    /**
     * Seconds remaining until the next automatic reset (0 when due or disabled).
     */
    public static function secondsUntilReset(?int $now = null): int
    {
        $s = self::settings();
        if (!$s['enabled']) {
            return 0;
        }
        $next = (int) ($s['next_reset_at'] ?? 0);
        if ($next <= 0) {
            return 0;
        }
        return max(0, $next - ($now ?? time()));
    }

    public static function isDue(?int $now = null): bool
    {
        $s = self::settings();
        if (!$s['enabled'] || !self::hasSnapshot()) {
            return false;
        }
        $next = (int) ($s['next_reset_at'] ?? 0);
        return $next > 0 && ($now ?? time()) >= $next;
    }

    /**
     * Determine whether the active session belongs to a flagged demo account.
     */
    public static function isDemoUser(?array $user = null): bool
    {
        $u = $user ?? ($_SESSION['user'] ?? null);
        if (!is_array($u)) {
            return false;
        }
        $s = self::settings();
        $id = (int) ($u['id'] ?? 0);
        if ($id > 0 && in_array($id, $s['demo_user_ids'], true)) {
            return true;
        }
        $login = strtolower(trim((string) ($u['login'] ?? '')));
        if ($login !== '') {
            foreach (self::ROLE_PRESETS as $preset) {
                if ($login === strtolower($preset['login'])) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * True when the current request is from a demo account and system guards are active.
     */
    public static function isLockedSession(?array $user = null): bool
    {
        return self::guardsSystem() && self::isDemoUser($user);
    }

    /**
     * Capture a gzipped JSON snapshot of every pm_* database table.
     *
     * @param PDO|false $db
     * @return array{ok:bool,error?:string,tables:int,rows:int,bytes:int,timestamp:int}
     */
    public static function takeSnapshot($db): array
    {
        if (!$db instanceof PDO) {
            return ['ok' => false, 'error' => 'Database connection unavailable.', 'tables' => 0, 'rows' => 0, 'bytes' => 0, 'timestamp' => 0];
        }
        self::ensureStorageDir();

        $tables = self::listTables($db);
        if ($tables === []) {
            return ['ok' => false, 'error' => 'No pm_* tables found to snapshot.', 'tables' => 0, 'rows' => 0, 'bytes' => 0, 'timestamp' => 0];
        }

        $now = time();
        $payload = [
            'version' => 1,
            'created_at' => $now,
            'tables' => [],
        ];
        $totalRows = 0;

        foreach ($tables as $table) {
            if (in_array(strtolower($table), self::SKIP_TABLES, true)) {
                continue;
            }
            $colStmt = $db->query('SHOW COLUMNS FROM `' . $table . '`');
            if ($colStmt === false) {
                continue;
            }
            $columns = [];
            foreach ($colStmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
                $columns[] = (string) $col['Field'];
            }
            if ($columns === []) {
                continue;
            }

            $rows = [];
            $rowStmt = $db->query('SELECT * FROM `' . $table . '`');
            if ($rowStmt !== false) {
                while (($row = $rowStmt->fetch(PDO::FETCH_ASSOC)) !== false) {
                    $encodedRow = [];
                    foreach ($columns as $colName) {
                        $val = $row[$colName] ?? null;
                        if (is_string($val) && !mb_check_encoding($val, 'UTF-8')) {
                            $encodedRow[] = ['__b64' => base64_encode($val)];
                        } else {
                            $encodedRow[] = $val;
                        }
                    }
                    $rows[] = $encodedRow;
                    $totalRows++;
                }
            }

            $payload['tables'][$table] = [
                'columns' => $columns,
                'rows' => $rows,
            ];
        }

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            return ['ok' => false, 'error' => 'Unable to encode snapshot JSON.', 'tables' => 0, 'rows' => 0, 'bytes' => 0, 'timestamp' => 0];
        }
        $gz = gzencode($json, 6);
        if (!is_string($gz)) {
            return ['ok' => false, 'error' => 'Unable to compress snapshot.', 'tables' => 0, 'rows' => 0, 'bytes' => 0, 'timestamp' => 0];
        }

        $path = self::snapshotPath();
        $tmp = $path . '.tmp.' . getmypid();
        if (@file_put_contents($tmp, $gz, LOCK_EX) === false) {
            return ['ok' => false, 'error' => 'Unable to write snapshot file. Check permissions on config/demo/.', 'tables' => 0, 'rows' => 0, 'bytes' => 0, 'timestamp' => 0];
        }
        @chmod($tmp, 0640);
        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            return ['ok' => false, 'error' => 'Unable to finalize snapshot file.', 'tables' => 0, 'rows' => 0, 'bytes' => 0, 'timestamp' => 0];
        }

        $tableCount = count($payload['tables']);
        $bytes = strlen($gz);
        $s = self::settings(true);
        $s['snapshot_at'] = $now;
        $s['snapshot_size_bytes'] = $bytes;
        $s['snapshot_table_count'] = $tableCount;
        $s['snapshot_row_count'] = $totalRows;
        self::saveSettings($s);

        return [
            'ok' => true,
            'tables' => $tableCount,
            'rows' => $totalRows,
            'bytes' => $bytes,
            'timestamp' => $now,
        ];
    }

    /**
     * Restore the database to the saved snapshot.
     *
     * @param PDO|false $db
     * @return array{ok:bool,error?:string,tables:int,rows:int}
     */
    public static function restoreSnapshot($db, bool $advanceTimer = true): array
    {
        if (!$db instanceof PDO) {
            return ['ok' => false, 'error' => 'Database connection unavailable.', 'tables' => 0, 'rows' => 0];
        }
        $path = self::snapshotPath();
        if (!is_file($path)) {
            return ['ok' => false, 'error' => 'No snapshot file found yet.', 'tables' => 0, 'rows' => 0];
        }

        $gz = @file_get_contents($path);
        $json = is_string($gz) ? @gzdecode($gz) : false;
        $data = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($data) || !is_array($data['tables'] ?? null) || $data['tables'] === []) {
            return ['ok' => false, 'error' => 'Snapshot file is corrupted or unreadable.', 'tables' => 0, 'rows' => 0];
        }

        $existingTables = array_flip(self::listTables($db));
        $restoredTables = 0;
        $restoredRows = 0;

        $db->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($data['tables'] as $table => $spec) {
                if (!is_string($table) || preg_match('/^pm_[a-z0-9_]+$/i', $table) !== 1) {
                    continue;
                }
                if (in_array(strtolower($table), self::SKIP_TABLES, true) || !isset($existingTables[$table])) {
                    continue;
                }
                $snapCols = is_array($spec['columns'] ?? null) ? $spec['columns'] : [];
                $snapRows = is_array($spec['rows'] ?? null) ? $spec['rows'] : [];
                if ($snapCols === []) {
                    continue;
                }

                // Match only columns that exist on the live table.
                $colStmt = $db->query('SHOW COLUMNS FROM `' . $table . '`');
                if ($colStmt === false) {
                    continue;
                }
                $liveCols = [];
                foreach ($colStmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
                    $liveCols[(string) $col['Field']] = true;
                }
                $keepIndexes = [];
                $insertCols = [];
                foreach ($snapCols as $idx => $colName) {
                    if (is_string($colName) && isset($liveCols[$colName])) {
                        $keepIndexes[] = $idx;
                        $insertCols[] = $colName;
                    }
                }
                if ($insertCols === []) {
                    continue;
                }

                if ($db->exec('TRUNCATE TABLE `' . $table . '`') === false) {
                    $db->exec('DELETE FROM `' . $table . '`');
                }

                if ($snapRows !== []) {
                    $quotedCols = '`' . implode('`, `', $insertCols) . '`';
                    $rowPlaceholder = '(' . implode(', ', array_fill(0, count($insertCols), '?')) . ')';
                    $batchSize = 100;
                    $chunks = array_chunk($snapRows, $batchSize);

                    foreach ($chunks as $chunk) {
                        $placeholders = implode(', ', array_fill(0, count($chunk), $rowPlaceholder));
                        $stmt = $db->prepare("INSERT INTO `{$table}` ({$quotedCols}) VALUES {$placeholders}");
                        if ($stmt === false) {
                            continue;
                        }
                        $params = [];
                        foreach ($chunk as $rawRow) {
                            foreach ($keepIndexes as $idx) {
                                $val = $rawRow[$idx] ?? null;
                                if (is_array($val) && array_key_exists('__b64', $val)) {
                                    $decoded = base64_decode((string) $val['__b64'], true);
                                    $params[] = $decoded === false ? '' : $decoded;
                                } else {
                                    $params[] = $val;
                                }
                            }
                        }
                        if ($stmt->execute($params)) {
                            $restoredRows += count($chunk);
                        }
                    }
                }
                $restoredTables++;
            }
        } catch (\Throwable $e) {
            error_log('DemoMode restore failed: ' . $e->getMessage());
            $s = self::settings(true);
            $s['last_reset_status'] = 'error';
            $s['last_reset_message'] = $e->getMessage();
            self::saveSettings($s);
            return ['ok' => false, 'error' => $e->getMessage(), 'tables' => $restoredTables, 'rows' => $restoredRows];
        } finally {
            $db->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        $now = time();
        $s = self::settings(true);
        $s['last_reset_at'] = $now;
        if ($advanceTimer && $s['enabled']) {
            $s['next_reset_at'] = $now + ($s['reset_interval_minutes'] * 60);
        }
        $s['last_reset_status'] = 'ok';
        $s['last_reset_message'] = sprintf('Restored %d tables (%d rows).', $restoredTables, $restoredRows);
        $s['reset_count'] = (int) ($s['reset_count'] ?? 0) + 1;
        self::saveSettings($s);

        return ['ok' => true, 'tables' => $restoredTables, 'rows' => $restoredRows];
    }

    /**
     * Check if the scheduled demo reset is due and run it safely under a file lock.
     *
     * @param PDO|false $db
     */
    public static function maybeAutoReset($db): bool
    {
        if (!$db instanceof PDO || !self::isDue()) {
            return false;
        }
        self::ensureStorageDir();
        $lock = @fopen(self::lockPath(), 'c');
        if ($lock === false) {
            return false;
        }
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            return false;
        }
        try {
            if (!self::isDue()) {
                return false;
            }
            @set_time_limit(120);
            $res = self::restoreSnapshot($db, true);
            return $res['ok'];
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * Create or reset demo accounts for all active roles.
     * Returns newly created/reset credentials so the admin can copy them once.
     *
     * @param PDO $db
     * @param string[] $roles List of role keys (from AuthHandler::adminRoles() + 'registered').
     * @param string $password Optional shared password; random per account if empty.
     * @return array<int,array{id:int,role:string,login:string,email:string,password:string}>
     */
    public static function provisionDemoUsers(PDO $db, array $roles, string $password = ''): array
    {
        $now = time();
        $s = self::settings(true);
        $existingIds = $s['demo_user_ids'];
        $existingMeta = [];
        foreach ($s['demo_users'] as $meta) {
            if (is_array($meta) && !empty($meta['role'])) {
                $existingMeta[(string) $meta['role']] = $meta;
            }
        }

        $credentials = [];
        $sharedPass = trim($password);

        foreach ($roles as $role) {
            if (!isset(self::ROLE_PRESETS[$role])) {
                continue;
            }
            $preset = self::ROLE_PRESETS[$role];
            $plainPass = $sharedPass !== '' ? $sharedPass : self::generatePassword();
            $hash = password_hash($plainPass, PASSWORD_DEFAULT);

            $check = $db->prepare('SELECT id FROM pm_user WHERE login = :login OR email = :email LIMIT 1');
            $userId = 0;
            if ($check !== false && $check->execute([':login' => $preset['login'], ':email' => $preset['email']])) {
                $userId = (int) $check->fetchColumn();
            }

            if ($userId > 0) {
                $upd = $db->prepare('UPDATE pm_user SET firstname = :fn, lastname = :ln, email = :email, pass = :pass, type = :type, edit_date = :edit_date, checked = 1 WHERE id = :id');
                if ($upd !== false) {
                    if (!$upd->execute([
                        ':fn' => $preset['firstname'],
                        ':ln' => $preset['lastname'],
                        ':email' => $preset['email'],
                        ':pass' => $hash,
                        ':type' => $role,
                        ':edit_date' => $now,
                        ':id' => $userId,
                    ])) {
                        error_log('DemoMode update demo user failed (' . $role . '): ' . json_encode($upd->errorInfo()));
                        $userId = 0;
                    }
                } else {
                    $userId = 0;
                }
            } else {
                $ins = $db->prepare('INSERT INTO pm_user (firstname, lastname, email, login, pass, type, add_date, edit_date, checked) VALUES (:fn, :ln, :email, :login, :pass, :type, :add_date, :edit_date, 1)');
                if ($ins !== false && $ins->execute([
                    ':fn' => $preset['firstname'],
                    ':ln' => $preset['lastname'],
                    ':email' => $preset['email'],
                    ':login' => $preset['login'],
                    ':pass' => $hash,
                    ':type' => $role,
                    ':add_date' => $now,
                    ':edit_date' => $now,
                ])) {
                    $userId = (int) $db->lastInsertId();
                } else {
                    error_log('DemoMode insert demo user failed (' . $role . '): ' . json_encode($ins !== false ? $ins->errorInfo() : $db->errorInfo()));
                }
            }

            if ($userId > 0) {
                $existingIds[] = $userId;
                $existingMeta[$role] = [
                    'id' => $userId,
                    'role' => $role,
                    'login' => $preset['login'],
                    'email' => $preset['email'],
                    'demo_password' => $plainPass,
                ];
                $credentials[] = [
                    'id' => $userId,
                    'role' => $role,
                    'login' => $preset['login'],
                    'email' => $preset['email'],
                    'password' => $plainPass,
                ];
            }
        }

        $s['demo_user_ids'] = array_values(array_unique($existingIds));
        $s['demo_users'] = array_values($existingMeta);
        self::saveSettings($s);

        return $credentials;
    }

    /**
     * Remove all flagged demo accounts from pm_user and Demo Mode metadata.
     */
    public static function removeDemoUsers(PDO $db): int
    {
        $s = self::settings(true);
        $removed = 0;
        $logins = array_map(static fn(array $p): string => $p['login'], self::ROLE_PRESETS);

        $stmt = $db->prepare('SELECT id FROM pm_user WHERE login = :login LIMIT 1');
        $del = $db->prepare('DELETE FROM pm_user WHERE id = :id');
        $ids = $s['demo_user_ids'];

        foreach ($logins as $login) {
            if ($stmt !== false && $stmt->execute([':login' => $login])) {
                $id = (int) $stmt->fetchColumn();
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        }

        foreach (array_unique(array_filter(array_map('intval', $ids))) as $id) {
            if ($del !== false && $del->execute([':id' => $id]) && $del->rowCount() > 0) {
                $removed++;
            }
        }

        $s['demo_user_ids'] = [];
        $s['demo_users'] = [];
        self::saveSettings($s);

        return $removed;
    }

    /**
     * Return true if the database has a live (non-sandbox) Xendit secret key configured.
     */
    public static function hasLiveXendit(PDO $db): bool
    {
        try {
            $opts = new OptionStore($db);
            $secret = trim((string) $opts->get('multiresorts', 'xendit_secret_key', ''));
            $sandbox = !empty($opts->get('multiresorts', 'xendit_sandbox', false));
            if ($secret !== '' && !$sandbox && str_starts_with($secret, 'xnd_production_')) {
                return true;
            }
        } catch (\Throwable $e) {
            // Ignore lookup errors in banner checks.
        }
        return false;
    }

    private static function listTables(PDO $db): array
    {
        $stmt = $db->query('SHOW TABLES');
        if ($stmt === false) {
            return [];
        }
        $tables = [];
        while (($row = $stmt->fetch(PDO::FETCH_NUM)) !== false) {
            $name = (string) ($row[0] ?? '');
            if ($name !== '' && preg_match('/^pm_[a-z0-9_]+$/i', $name) === 1) {
                $tables[] = $name;
            }
        }
        sort($tables);
        return $tables;
    }

    private static function generatePassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $len = strlen($alphabet);
        $out = 'Demo-';
        for ($i = 0; $i < 8; $i++) {
            $out .= $alphabet[random_int(0, $len - 1)];
        }
        return $out;
    }

    /**
     * Metadata about the configured Android demo APK (local upload or HTTPS URL).
     *
     * @return array{available:bool,source:string,url:string,filename:string,size_bytes:int,uploaded_at:int,version:string,external_url:string}
     */
    public static function apkInfo(bool $ignoreEnabled = false): array
    {
        $s = self::settings();
        $empty = [
            'available' => false,
            'source' => 'none',
            'url' => '',
            'filename' => '',
            'size_bytes' => 0,
            'uploaded_at' => 0,
            'version' => (string) ($s['apk_version'] ?? ''),
            'external_url' => (string) ($s['apk_external_url'] ?? ''),
        ];
        if (!$ignoreEnabled && empty($s['enabled'])) {
            return $empty;
        }

        $localPath = self::apkPath();
        if (is_file($localPath) && is_readable($localPath)) {
            $size = (int) @filesize($localPath);
            $filename = (string) ($s['apk_filename'] !== '' ? $s['apk_filename'] : 'greenleaf-hotel-demo.apk');
            return [
                'available' => true,
                'source' => 'local',
                'url' => 'module=login&action=download_apk',
                'filename' => $filename,
                'size_bytes' => $size > 0 ? $size : (int) ($s['apk_size_bytes'] ?? 0),
                'uploaded_at' => (int) ($s['apk_uploaded_at'] ?: @filemtime($localPath)),
                'version' => (string) ($s['apk_version'] ?? ''),
                'external_url' => (string) ($s['apk_external_url'] ?? ''),
            ];
        }

        $extUrl = trim((string) ($s['apk_external_url'] ?? ''));
        if ($extUrl !== '' && self::isValidApkUrl($extUrl)) {
            return [
                'available' => true,
                'source' => 'url',
                'url' => $extUrl,
                'filename' => (string) ($s['apk_filename'] !== '' ? $s['apk_filename'] : 'greenleaf-hotel-demo.apk'),
                'size_bytes' => 0,
                'uploaded_at' => (int) ($s['apk_uploaded_at'] ?? 0),
                'version' => (string) ($s['apk_version'] ?? ''),
                'external_url' => $extUrl,
            ];
        }

        return $empty;
    }

    public static function isValidApkUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return $scheme === 'https' || $scheme === 'http';
    }

    /**
     * Validates and stores an uploaded Android APK inside config/demo/.
     * Checks extension (.apk) and ZIP/APK magic header (PK\x03\x04).
     *
     * @return array{ok:bool,error?:string,filename?:string,size_bytes?:int}
     */
    public static function saveUploadedApk(array $file, string $version = ''): array
    {
        self::ensureStorageDir();
        if (!is_dir(self::dir()) || !is_writable(self::dir())) {
            return ['ok' => false, 'error' => 'Storage folder ' . self::dir() . ' is not writable.'];
        }

        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK) {
            $map = [
                UPLOAD_ERR_INI_SIZE => 'APK exceeds PHP upload_max_filesize (' . ini_get('upload_max_filesize') . '). Increase upload_max_filesize/post_max_size or paste an external download URL.',
                UPLOAD_ERR_FORM_SIZE => 'APK exceeds the maximum allowed upload size.',
                UPLOAD_ERR_PARTIAL => 'Upload was interrupted. Please try again.',
                UPLOAD_ERR_NO_FILE => 'Please choose an .apk file to upload.',
                UPLOAD_ERR_NO_TMP_DIR => 'Server temporary upload folder is missing.',
                UPLOAD_ERR_CANT_WRITE => 'Server could not write the uploaded file to disk.',
            ];
            return ['ok' => false, 'error' => $map[$err] ?? ('Upload failed (error code ' . $err . ').')];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'error' => 'Invalid uploaded file.'];
        }

        $origName = basename((string) ($file['name'] ?? 'greenleaf-hotel-demo.apk'));
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if ($ext !== 'apk') {
            return ['ok' => false, 'error' => 'Only Android .apk files are allowed.'];
        }

        $size = (int) @filesize($tmp);
        if ($size < 1024) {
            return ['ok' => false, 'error' => 'The uploaded file is too small to be a valid APK.'];
        }

        $fh = @fopen($tmp, 'rb');
        $magic = $fh ? @fread($fh, 4) : '';
        if ($fh) {
            @fclose($fh);
        }
        if ($magic !== "PK\x03\x04") {
            return ['ok' => false, 'error' => 'Invalid APK package format (missing ZIP/APK archive header).'];
        }

        $safeBase = preg_replace('/[^A-Za-z0-9._-]+/', '-', pathinfo($origName, PATHINFO_FILENAME));
        $safeBase = trim((string) $safeBase, '.-_');
        if ($safeBase === '') {
            $safeBase = 'greenleaf-hotel-demo';
        }
        $safeFilename = $safeBase . '.apk';

        $dest = self::apkPath();
        $destTmp = $dest . '.tmp.' . getmypid();
        if (!@move_uploaded_file($tmp, $destTmp)) {
            return ['ok' => false, 'error' => 'Could not save APK into ' . self::dir() . '. Check folder permissions.'];
        }
        @chmod($destTmp, 0644);
        if (!@rename($destTmp, $dest)) {
            @unlink($destTmp);
            return ['ok' => false, 'error' => 'Could not finalize APK file in ' . self::dir() . '.'];
        }

        $cleanVersion = trim((string) preg_replace('/[^A-Za-z0-9._+ -]+/', '', $version));
        $s = self::settings(true);
        $s['apk_filename'] = $safeFilename;
        $s['apk_size_bytes'] = $size;
        $s['apk_uploaded_at'] = time();
        $s['apk_version'] = substr($cleanVersion, 0, 32);
        $s['apk_external_url'] = '';
        if (!self::saveSettings($s)) {
            return ['ok' => false, 'error' => 'APK file saved, but could not update settings.json.'];
        }

        return ['ok' => true, 'filename' => $safeFilename, 'size_bytes' => $size];
    }

    public static function saveApkExternalUrl(string $url, string $version = ''): array
    {
        $url = trim($url);
        if ($url !== '' && !self::isValidApkUrl($url)) {
            return ['ok' => false, 'error' => 'Please enter a valid http:// or https:// download URL.'];
        }
        $cleanVersion = trim((string) preg_replace('/[^A-Za-z0-9._+ -]+/', '', $version));
        $s = self::settings(true);
        $s['apk_external_url'] = $url;
        $s['apk_version'] = substr($cleanVersion, 0, 32);
        if ($url !== '' && !is_file(self::apkPath())) {
            $s['apk_uploaded_at'] = time();
            $pathPart = (string) parse_url($url, PHP_URL_PATH);
            $base = basename($pathPart);
            if ($base !== '' && strtolower(pathinfo($base, PATHINFO_EXTENSION)) === 'apk') {
                $s['apk_filename'] = preg_replace('/[^A-Za-z0-9._-]+/', '-', $base);
            }
        }
        if (!self::saveSettings($s)) {
            return ['ok' => false, 'error' => 'Could not save config/demo/settings.json.'];
        }
        return ['ok' => true];
    }

    public static function removeApk(): bool
    {
        $path = self::apkPath();
        if (is_file($path)) {
            @unlink($path);
        }
        $s = self::settings(true);
        $s['apk_filename'] = '';
        $s['apk_size_bytes'] = 0;
        $s['apk_uploaded_at'] = 0;
        $s['apk_version'] = '';
        $s['apk_external_url'] = '';
        return self::saveSettings($s);
    }
}
