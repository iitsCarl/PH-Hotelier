<?php

namespace DevCarl\Admin\Controllers;

use DevCarl\Admin\Models\AdminContext;
use DevCarl\Common\Services\AuthHandler;
use DevCarl\Common\Services\Csrf;
use DevCarl\Common\Services\DemoMode;

/**
 * Administrator screen for configuring Interactive Demo Mode, managing
 * the baseline database snapshot & 1-hour auto-reset timer, and
 * provisioning/removing demo accounts across every active role.
 */
class DemoController extends Controller
{
    public function index($action = '', $display = '')
    {
        if (($_SESSION['user']['type'] ?? '') !== 'administrator' || DemoMode::isDemoUser()) {
            AdminContext::denyAccess();
        }

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
            $contentLen = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
            if ($contentLen > 0 && empty($_POST) && empty($_FILES)) {
                $_SESSION['msg_error'][] = sprintf(
                    'Upload exceeded server post_max_size (%s). Increase upload_max_filesize and post_max_size in PHP, or paste an external APK download URL below.',
                    (string) ini_get('post_max_size')
                );
            } elseif (!Csrf::verifyToken('post')) {
                $_SESSION['msg_error'][] = 'Invalid security token. Please try again.';
            } else {
                $this->handlePost((string) ($_POST['demo_action'] ?? ''));
            }
            header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=demo');
            exit;
        }

        $settings = DemoMode::settings(true);
        $newCredentials = $_SESSION['demo_new_credentials'] ?? [];
        unset($_SESSION['demo_new_credentials']);

        $availableRoles = [];
        foreach (array_keys(DemoMode::ROLE_PRESETS) as $role) {
            if ($role === 'registered' || in_array($role, AuthHandler::adminRoles(), true)) {
                $availableRoles[$role] = [
                    'role' => $role,
                    'label' => $role === 'registered' ? 'Guest / Customer (Mobile & Web)' : $this->adminContext->roleLabel($role),
                    'preset' => DemoMode::ROLE_PRESETS[$role],
                ];
            }
        }

        $demoDir = rtrim(DemoMode::dir(), '/');
        DemoMode::ensureStorageDir();
        $storageError = '';
        if (!is_dir($demoDir)) {
            $storageError = 'Could not create directory ' . $demoDir . '.';
        } elseif (!is_writable($demoDir)) {
            $storageError = 'Directory ' . $demoDir . ' exists but PHP cannot write to it.';
        } elseif (is_file(DemoMode::settingsPath()) && !is_writable(DemoMode::settingsPath())) {
            $storageError = 'File ' . DemoMode::settingsPath() . ' exists but PHP cannot write to it.';
        }

        $seederClass = '\\DevCarl\\Extensions\\Multiresorts\\Services\\DemoDataSeeder';
        $hasSeeder = class_exists($seederClass) && $this->pms_db instanceof \PDO;
        $demoDataCount = $hasSeeder ? (int) $seederClass::count($this->pms_db) : 0;

        $this->viewData = array_merge($this->viewData, [
            'demoSettings' => $settings,
            'demoDir' => $demoDir,
            'storageError' => $storageError,
            'hasSnapshot' => DemoMode::hasSnapshot(),
            'secondsUntilReset' => DemoMode::secondsUntilReset(),
            'availableRoles' => $availableRoles,
            'newCredentials' => is_array($newCredentials) ? $newCredentials : [],
            'hasDemoSeeder' => $hasSeeder,
            'demoDataCount' => $demoDataCount,
            'apkInfo' => DemoMode::apkInfo(true),
            'uploadMaxLabel' => (string) ini_get('upload_max_filesize'),
            'postMaxLabel' => (string) ini_get('post_max_size'),
            'liveXenditWarning' => $this->pms_db instanceof \PDO ? DemoMode::hasLiveXendit($this->pms_db) : false,
            'cronCommand' => '*/5 * * * * ' . PHP_BINARY . ' ' . SYSBASE . 'bin/demo-reset.php >/dev/null 2>&1',
            'csrf_token' => Csrf::generateToken(),
        ]);

        $this->render('demo', 'system');
    }

    private function handlePost(string $demoAction): void
    {
        $settings = DemoMode::settings(true);

        if ($demoAction === 'save_settings') {
            $wasEnabled = $settings['enabled'];
            $enable = !empty($_POST['enabled']);
            $interval = (int) ($_POST['reset_interval_minutes'] ?? DemoMode::DEFAULT_INTERVAL_MINUTES);
            $interval = max(DemoMode::MIN_INTERVAL_MINUTES, min(DemoMode::MAX_INTERVAL_MINUTES, $interval));
            $takeFresh = !empty($_POST['take_fresh_snapshot']);

            $settings['enabled'] = $enable;
            $settings['reset_interval_minutes'] = $interval;
            $settings['block_emails'] = !empty($_POST['block_emails']);
            $settings['guard_system_settings'] = !empty($_POST['guard_system_settings']);
            $settings['show_login_hint'] = !empty($_POST['show_login_hint']);

            if ($enable) {
                $now = time();
                $settings['next_reset_at'] = $now + ($interval * 60);
                if (!DemoMode::saveSettings($settings)) {
                    $_SESSION['msg_error'][] = 'Could not save config/demo/settings.json. Check folder permissions on ' . DemoMode::dir();
                    return;
                }

                if ($takeFresh || !DemoMode::hasSnapshot()) {
                    $snap = DemoMode::takeSnapshot($this->pms_db);
                    if ($snap['ok']) {
                        $_SESSION['msg_success'][] = sprintf(
                            'Demo Mode enabled! Baseline snapshot saved (%d tables, %d rows). Auto-resets every %d min.',
                            $snap['tables'],
                            $snap['rows'],
                            $interval
                        );
                    } else {
                        $_SESSION['msg_error'][] = 'Demo Mode saved, but snapshot failed: ' . ($snap['error'] ?? 'unknown error');
                    }
                } else {
                    $_SESSION['msg_success'][] = sprintf(
                        'Demo Mode %s. Auto-reset timer set to every %d min.',
                        $wasEnabled ? 'updated' : 'enabled',
                        $interval
                    );
                }
            } else {
                $settings['next_reset_at'] = 0;
                if (!DemoMode::saveSettings($settings)) {
                    $_SESSION['msg_error'][] = 'Could not save config/demo/settings.json. Check folder permissions on ' . DemoMode::dir();
                    return;
                }
                $_SESSION['msg_success'][] = 'Demo Mode disabled. The last baseline snapshot is kept on disk if you still want to restore it.';
            }
            return;
        }

        if ($demoAction === 'snapshot') {
            $snap = DemoMode::takeSnapshot($this->pms_db);
            if ($snap['ok']) {
                $s = DemoMode::settings(true);
                if ($s['enabled']) {
                    $s['next_reset_at'] = time() + ($s['reset_interval_minutes'] * 60);
                    DemoMode::saveSettings($s);
                }
                $_SESSION['msg_success'][] = sprintf(
                    'Baseline snapshot saved: %d tables, %d rows (%s).',
                    $snap['tables'],
                    $snap['rows'],
                    $this->formatBytes((int) $snap['bytes'])
                );
            } else {
                $_SESSION['msg_error'][] = 'Snapshot failed: ' . ($snap['error'] ?? 'unknown error');
            }
            return;
        }

        if ($demoAction === 'reset_now') {
            if (!DemoMode::hasSnapshot()) {
                $_SESSION['msg_error'][] = 'No baseline snapshot exists yet. Save a snapshot first.';
                return;
            }
            $res = DemoMode::restoreSnapshot($this->pms_db, true);
            if ($res['ok']) {
                $_SESSION['msg_success'][] = sprintf(
                    'System reset to baseline snapshot (%d tables, %d rows restored).',
                    $res['tables'],
                    $res['rows']
                );
            } else {
                $_SESSION['msg_error'][] = 'Reset failed: ' . ($res['error'] ?? 'unknown error');
            }
            return;
        }

        if ($demoAction === 'provision_users') {
            if (!$this->pms_db instanceof \PDO) {
                $_SESSION['msg_error'][] = 'Database connection unavailable.';
                return;
            }
            $requested = is_array($_POST['roles'] ?? null) ? array_map('strval', $_POST['roles']) : [];
            $validRoles = array_merge(AuthHandler::adminRoles(), ['registered']);
            $roles = array_values(array_intersect($requested, $validRoles));
            if ($roles === []) {
                $_SESSION['msg_error'][] = 'Select at least one role to create or reset.';
                return;
            }
            $sharedPass = trim((string) ($_POST['shared_password'] ?? ''));
            if ($sharedPass !== '' && strlen($sharedPass) < 8) {
                $_SESSION['msg_error'][] = 'Custom shared password must be at least 8 characters (or leave blank for random passwords).';
                return;
            }
            $creds = DemoMode::provisionDemoUsers($this->pms_db, $roles, $sharedPass);
            if ($creds === []) {
                $_SESSION['msg_error'][] = 'Unable to create demo accounts in pm_user. Please check the PHP error log.';
                return;
            }
            $_SESSION['demo_new_credentials'] = $creds;

            if (!is_file(DemoMode::settingsPath()) || !is_writable(DemoMode::dir())) {
                $_SESSION['msg_error'][] = 'Demo accounts were saved to the database, but config/demo/settings.json could not be written. Check permissions on ' . DemoMode::dir() . ' so login hints & auto-reset work.';
                return;
            }

            // Keep demo accounts inside the baseline snapshot so they survive auto-resets.
            if (DemoMode::hasSnapshot() && !empty($_POST['refresh_snapshot_for_users'])) {
                $snap = DemoMode::takeSnapshot($this->pms_db);
                if ($snap['ok']) {
                    $_SESSION['msg_success'][] = sprintf(
                        'Created/reset %d demo account(s) and updated baseline snapshot (%d tables, %d rows).',
                        count($creds),
                        $snap['tables'],
                        $snap['rows']
                    );
                    return;
                }
            }
            $_SESSION['msg_success'][] = sprintf(
                'Created/reset %d demo account(s).',
                count($creds)
            );
            return;
        }

        if ($demoAction === 'remove_users') {
            if (!$this->pms_db instanceof \PDO) {
                $_SESSION['msg_error'][] = 'Database connection unavailable.';
                return;
            }
            $removed = DemoMode::removeDemoUsers($this->pms_db);
            if (DemoMode::hasSnapshot() && DemoMode::isEnabled()) {
                DemoMode::takeSnapshot($this->pms_db);
            }
            $_SESSION['msg_success'][] = $removed > 0
                ? sprintf('Removed %d demo account(s).', $removed)
                : 'No demo accounts found to remove.';
            return;
        }

        if ($demoAction === 'seed_data') {
            $seederClass = '\\DevCarl\\Extensions\\Multiresorts\\Services\\DemoDataSeeder';
            if (!$this->pms_db instanceof \PDO || !class_exists($seederClass)) {
                $_SESSION['msg_error'][] = 'Demo data seeder is unavailable.';
                return;
            }
            $res = $seederClass::seed($this->pms_db);
            if (!$res['ok']) {
                $_SESSION['msg_error'][] = (string) ($res['error'] ?? 'Failed to seed demo data.');
                return;
            }
            $snapMsg = '';
            if (DemoMode::hasSnapshot() && !empty($_POST['refresh_snapshot_for_data'])) {
                $snap = DemoMode::takeSnapshot($this->pms_db);
                if ($snap['ok']) {
                    $snapMsg = ' Baseline snapshot updated so the sample data stays after auto-reset.';
                }
            }
            $_SESSION['msg_success'][] = sprintf(
                'Demo data ready on %s: %d new DEMO-* booking(s) created (%d total), plus housekeeping states.%s',
                $res['hotel'],
                $res['created'],
                $res['total'],
                $snapMsg
            );
            return;
        }

        if ($demoAction === 'remove_data') {
            $seederClass = '\\DevCarl\\Extensions\\Multiresorts\\Services\\DemoDataSeeder';
            if (!$this->pms_db instanceof \PDO || !class_exists($seederClass)) {
                $_SESSION['msg_error'][] = 'Demo data seeder is unavailable.';
                return;
            }
            $res = $seederClass::remove($this->pms_db);
            if (DemoMode::hasSnapshot() && DemoMode::isEnabled()) {
                DemoMode::takeSnapshot($this->pms_db);
            }
            $_SESSION['msg_success'][] = sprintf('Removed %d DEMO-* booking(s) and TR-DEMO group.', $res['removed']);
            return;
        }

        if ($demoAction === 'upload_apk') {
            $version = trim((string) ($_POST['apk_version'] ?? ''));
            $file = is_array($_FILES['demo_apk'] ?? null) ? $_FILES['demo_apk'] : [];
            $res = DemoMode::saveUploadedApk($file, $version);
            if (!$res['ok']) {
                $_SESSION['msg_error'][] = (string) ($res['error'] ?? 'Failed to upload APK.');
                return;
            }
            $_SESSION['msg_success'][] = sprintf(
                'Android demo APK uploaded: %s (%s). It now appears on the demo login page while Demo Mode is active.',
                $res['filename'] ?? 'android-demo.apk',
                $this->formatBytes((int) ($res['size_bytes'] ?? 0))
            );
            return;
        }

        if ($demoAction === 'save_apk_url') {
            $url = trim((string) ($_POST['apk_external_url'] ?? ''));
            $version = trim((string) ($_POST['apk_version'] ?? ''));
            $res = DemoMode::saveApkExternalUrl($url, $version);
            if (!$res['ok']) {
                $_SESSION['msg_error'][] = (string) ($res['error'] ?? 'Could not save APK link.');
                return;
            }
            $_SESSION['msg_success'][] = $url !== ''
                ? 'External APK download link saved for the demo login page.'
                : 'External APK download link cleared.';
            return;
        }

        if ($demoAction === 'remove_apk') {
            if (DemoMode::removeApk()) {
                $_SESSION['msg_success'][] = 'Android demo APK removed.';
            } else {
                $_SESSION['msg_error'][] = 'Could not update config/demo/settings.json.';
            }
        }
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }
}
