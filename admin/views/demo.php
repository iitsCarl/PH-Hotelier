<?php

use DevCarl\Common\Utils\HtmlUtils;

debug_backtrace() || die('Direct access not permitted');

$e = static fn($v): string => HtmlUtils::escape((string) $v);
$s = $demoSettings;
$enabled = !empty($s['enabled']);
$interval = (int) ($s['reset_interval_minutes'] ?? 60);
$snapAt = (int) ($s['snapshot_at'] ?? 0);
$lastResetAt = (int) ($s['last_reset_at'] ?? 0);
$nextResetAt = (int) ($s['next_reset_at'] ?? 0);
$snapBytes = (int) ($s['snapshot_size_bytes'] ?? 0);
$snapSizeLabel = $snapBytes >= 1048576
    ? number_format($snapBytes / 1048576, 2) . ' MB'
    : ($snapBytes >= 1024 ? number_format($snapBytes / 1024, 1) . ' KB' : $snapBytes . ' B');
$existingUsersByRole = [];
foreach (($s['demo_users'] ?? []) as $du) {
    if (is_array($du) && !empty($du['role'])) {
        $existingUsersByRole[(string) $du['role']] = $du;
    }
}
?>
<style>
.demo-shell .demo-kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .85rem; margin-bottom: 1.25rem; }
.demo-shell .demo-kpi { border: 1px solid rgba(15, 23, 42, .08); border-radius: 1rem; padding: 1rem 1.15rem; background: var(--bs-body-bg, #fff); box-shadow: 0 4px 16px rgba(15, 23, 42, .04); display: flex; align-items: center; gap: .8rem; }
.demo-shell .demo-kpi__icon { width: 42px; height: 42px; border-radius: .8rem; display: inline-flex; align-items: center; justify-content: center; flex: none; font-size: 1.1rem; background: rgba(22, 36, 61, .09); color: #16243d; }
.demo-shell .demo-kpi--on .demo-kpi__icon { background: rgba(16, 185, 129, .14); color: #059669; }
.demo-shell .demo-kpi--timer .demo-kpi__icon { background: rgba(245, 158, 45, .18); color: #b45309; }
.demo-shell .demo-kpi__label { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--bs-secondary-color, #64748b); }
.demo-shell .demo-kpi__val { font-size: 1.2rem; font-weight: 800; line-height: 1.2; color: var(--bs-body-color, #0f172a); }
.demo-shell .demo-card { border: 1px solid rgba(15, 23, 42, .08); border-radius: 1rem; overflow: hidden; box-shadow: 0 6px 22px rgba(15, 23, 42, .04); background: var(--bs-body-bg, #fff); }
.demo-shell .demo-mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .82rem; }
html.dark .demo-shell .demo-kpi,
html.dark .demo-shell .demo-card { background: var(--gogo-paper, #1f2430); border-color: var(--gogo-border-soft, rgba(255, 255, 255, .1)); }
html.dark .demo-shell .demo-kpi__icon { background: rgba(245, 158, 45, .16); color: #f59e2d; }
@media (max-width: 1199.98px) { .demo-shell .demo-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 575.98px) { .demo-shell .demo-kpi-grid { grid-template-columns: 1fr; } }
</style>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5 demo-shell">
            <?php
            $contentHeaderTitle = 'Demo Mode & Auto-Reset';
            $contentHeaderIcon = 'flask';
            $contentHeaderSubtitle = '<p class="text-muted small mb-0">Let clients test bookings, check-ins, room transfers, and housekeeping safely — then automatically restore the database to your saved baseline snapshot.</p>';
            $contentHeaderActions = '';
            require SYSBASE . PMS_ADMIN_FOLDER . '/views/partials/content_header.php';
            ?>

            <div class="alert-container">
                <div class="alert alert-success alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-warning alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-danger alert-dismissible fade show" role="alert"></div>
            </div>

            <?php if (!empty($storageError)): ?>
                <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                    <i class="fa-light fa-triangle-exclamation mt-1"></i>
                    <div>
                        <strong>Storage folder is not writable:</strong> <?php echo $e($storageError); ?>
                        <div class="small mt-1">Fix permissions on your server: <code class="user-select-all">sudo mkdir -p <?php echo $e($demoDir); ?> &amp;&amp; sudo chmod 775 <?php echo $e($demoDir); ?></code> (owned by your PHP/web user).</div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($liveXenditWarning)): ?>
                <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                    <i class="fa-light fa-triangle-exclamation mt-1"></i>
                    <div>
                        <strong>Warning: Live Xendit Secret Key Detected.</strong>
                        Switch Xendit to <strong>Sandbox / Test Mode</strong> in <em>Extensions → Multiresorts → Settings → Payment</em> before giving clients demo access, so test bookings never trigger real charges.
                    </div>
                </div>
            <?php endif; ?>

            <div class="demo-kpi-grid">
                <div class="demo-kpi <?php echo $enabled ? 'demo-kpi--on' : ''; ?>">
                    <span class="demo-kpi__icon"><i class="fa-light fa-<?php echo $enabled ? 'circle-check' : 'circle-pause'; ?>"></i></span>
                    <div>
                        <div class="demo-kpi__label">Status</div>
                        <div class="demo-kpi__val"><?php echo $enabled ? 'Active' : 'Disabled'; ?></div>
                    </div>
                </div>
                <div class="demo-kpi demo-kpi--timer">
                    <span class="demo-kpi__icon"><i class="fa-light fa-hourglass-half"></i></span>
                    <div>
                        <div class="demo-kpi__label">Next Auto-Reset</div>
                        <div class="demo-kpi__val demo-mono" id="demo-settings-countdown" data-demo-countdown="<?php echo (int) $secondsUntilReset; ?>" data-demo-enabled="<?php echo $enabled ? '1' : '0'; ?>">
                            <?php echo $enabled ? ($secondsUntilReset > 0 ? gmdate($secondsUntilReset >= 3600 ? 'H:i:s' : 'i:s', (int) $secondsUntilReset) : 'Due now') : 'Off'; ?>
                        </div>
                        <div class="small text-muted">Every <?php echo $interval; ?> min</div>
                    </div>
                </div>
                <div class="demo-kpi">
                    <span class="demo-kpi__icon"><i class="fa-light fa-database"></i></span>
                    <div>
                        <div class="demo-kpi__label">Baseline Snapshot</div>
                        <div class="demo-kpi__val"><?php echo $hasSnapshot ? $e($snapSizeLabel) : 'None'; ?></div>
                        <div class="small text-muted">
                            <?php echo $snapAt > 0 ? $e(date('M j, g:i A', $snapAt)) . ' · ' . (int) ($s['snapshot_table_count'] ?? 0) . ' tbl' : 'Not saved yet'; ?>
                        </div>
                    </div>
                </div>
                <div class="demo-kpi">
                    <span class="demo-kpi__icon"><i class="fa-light fa-rotate-left"></i></span>
                    <div>
                        <div class="demo-kpi__label">Total Resets</div>
                        <div class="demo-kpi__val"><?php echo (int) ($s['reset_count'] ?? 0); ?></div>
                        <div class="small text-muted"><?php echo $lastResetAt > 0 ? 'Last: ' . $e(date('M j, g:i A', $lastResetAt)) : 'No reset yet'; ?></div>
                    </div>
                </div>
            </div>

            <?php if (!empty($newCredentials)): ?>
                <div class="alert alert-success border-success shadow-sm mb-4" role="alert">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <h6 class="fw-bold mb-0"><i class="fa-light fa-key me-2"></i>Demo Credentials Created</h6>
                        <button type="button" class="btn btn-sm btn-outline-success" id="demo-copy-creds"><i class="fa-light fa-copy me-1"></i>Copy All</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 align-middle" id="demo-creds-table">
                            <thead><tr><th>Role</th><th>Username</th><th>Email</th><th>Password</th></tr></thead>
                            <tbody>
                                <?php foreach ($newCredentials as $cred): ?>
                                    <tr>
                                        <td class="fw-semibold"><?php echo $e($availableRoles[$cred['role']]['label'] ?? $cred['role']); ?></td>
                                        <td class="demo-mono"><?php echo $e($cred['login']); ?></td>
                                        <td class="demo-mono"><?php echo $e($cred['email']); ?></td>
                                        <td class="demo-mono fw-bold"><?php echo $e($cred['password']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-4 mb-4">
                <div class="col-lg-6">
                    <div class="card demo-card h-100">
                        <div class="card-header fw-bold"><i class="fa-light fa-sliders me-2"></i>Demo Mode &amp; Reset Timer</div>
                        <div class="card-body">
                            <form method="post" action="module=demo">
                                <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                <input type="hidden" name="demo_action" value="save_settings">

                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch" id="demo-enabled" name="enabled" value="1" <?php echo $enabled ? 'checked' : ''; ?>>
                                    <label class="form-check-label fw-bold" for="demo-enabled">Enable Demo Mode (with automatic database reset)</label>
                                    <div class="form-text">When enabled for the first time, a snapshot of the current database is saved automatically as the reset baseline.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold" for="demo-interval">Reset Interval (minutes)</label>
                                    <input type="number" min="5" max="1440" step="1" class="form-control" id="demo-interval" name="reset_interval_minutes" value="<?php echo $interval; ?>" required>
                                    <div class="d-flex flex-wrap gap-1 mt-2">
                                        <?php foreach ([15 => '15 min', 30 => '30 min', 60 => '1 hour', 120 => '2 hours', 360 => '6 hours', 1440 => '24 hours'] as $mins => $lbl): ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-demo-preset="<?php echo $mins; ?>"><?php echo $lbl; ?></button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="demo-guard" name="guard_system_settings" value="1" <?php echo !empty($s['guard_system_settings']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="demo-guard">
                                        <strong>Lock system settings for demo accounts</strong>
                                        <div class="form-text">Blocks demo users from changing Settings, Extensions, Users, Import, Diagnostic, Trash, or Demo Mode itself — while still allowing bookings, check-ins, room transfers, and housekeeping.</div>
                                    </label>
                                </div>

                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="demo-emails" name="block_emails" value="1" <?php echo !empty($s['block_emails']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="demo-emails">
                                        <strong>Block outgoing emails while Demo Mode is active</strong>
                                        <div class="form-text">Prevents test reservations from sending real emails to guests or staff.</div>
                                    </label>
                                </div>

                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="demo-login-hint" name="show_login_hint" value="1" <?php echo !empty($s['show_login_hint']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="demo-login-hint">
                                        <strong>Show demo credentials on the admin login page</strong>
                                        <div class="form-text">Displays a copy-and-paste / one-click fill card for your demo accounts while Demo Mode is active.</div>
                                    </label>
                                </div>

                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="demo-fresh-snap" name="take_fresh_snapshot" value="1">
                                    <label class="form-check-label" for="demo-fresh-snap">Also overwrite baseline snapshot with current database state on save</label>
                                </div>

                                <button type="submit" class="btn btn-primary w-100"><i class="fa-light fa-floppy-disk me-1"></i>Save Demo Mode Settings</button>
                            </form>

                            <hr class="my-4">
                            <div class="d-flex flex-wrap gap-2">
                                <form method="post" action="module=demo" class="flex-grow-1" data-gogo-confirm="Save the current database state as the new reset baseline snapshot?">
                                    <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                    <input type="hidden" name="demo_action" value="snapshot">
                                    <button type="submit" class="btn btn-outline-primary w-100"><i class="fa-light fa-camera me-1"></i>Take Snapshot Now</button>
                                </form>
                                <form method="post" action="module=demo" class="flex-grow-1" data-gogo-confirm="Immediately restore EVERY table back to the saved baseline snapshot? Any test bookings made since the snapshot will be wiped.">
                                    <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                    <input type="hidden" name="demo_action" value="reset_now">
                                    <button type="submit" class="btn btn-outline-danger w-100" <?php echo $hasSnapshot ? '' : 'disabled'; ?>><i class="fa-light fa-rotate-left me-1"></i>Reset Database Now</button>
                                </form>
                            </div>
                            <?php if (!empty($s['last_reset_message'])): ?>
                                <div class="small mt-2 <?php echo ($s['last_reset_status'] ?? '') === 'error' ? 'text-danger' : 'text-muted'; ?>">
                                    Last reset: <?php echo $e($s['last_reset_message']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card demo-card h-100">
                        <div class="card-header fw-bold"><i class="fa-light fa-users me-2"></i>Demo Role Accounts</div>
                        <div class="card-body">
                            <form method="post" action="module=demo">
                                <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                <input type="hidden" name="demo_action" value="provision_users">

                                <p class="small text-muted mb-2">Create or reset test logins for every role. System protections apply automatically to these accounts while Demo Mode is active.</p>

                                <div class="list-group mb-3">
                                    <?php foreach ($availableRoles as $roleKey => $info):
                                        $exists = isset($existingUsersByRole[$roleKey]);
                                    ?>
                                        <label class="list-group-item d-flex align-items-center justify-content-between gap-2">
                                            <span class="d-flex align-items-center gap-2">
                                                <input class="form-check-input mt-0" type="checkbox" name="roles[]" value="<?php echo $e($roleKey); ?>" checked>
                                                <span>
                                                    <span class="fw-semibold"><?php echo $e($info['label']); ?></span>
                                                    <span class="d-block small text-muted demo-mono"><?php echo $e($info['preset']['login']); ?> · <?php echo $e($info['preset']['email']); ?></span>
                                                </span>
                                            </span>
                                            <?php if ($exists): ?>
                                                <span class="badge bg-success text-white">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-light text-muted border">Not created</span>
                                            <?php endif; ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold" for="demo-shared-pass">Optional Shared Password</label>
                                    <input type="text" class="form-control demo-mono" id="demo-shared-pass" name="shared_password" placeholder="Leave blank to generate random passwords">
                                    <div class="form-text">Minimum 8 characters if set. Stored hashed in the database and saved in protected <code>config/demo/settings.json</code> so the login page can display them while Demo Mode is active.</div>
                                </div>

                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="demo-refresh-snap-users" name="refresh_snapshot_for_users" value="1" checked>
                                    <label class="form-check-label small" for="demo-refresh-snap-users">Include updated demo accounts in baseline snapshot (recommended so they survive auto-resets)</label>
                                </div>

                                <button type="submit" class="btn btn-success w-100"><i class="fa-light fa-user-plus me-1"></i>Create / Reset Selected Demo Accounts</button>
                            </form>

                            <?php if ($existingUsersByRole !== []): ?>
                                <form method="post" action="module=demo" class="mt-2" data-gogo-confirm="Delete all demo role accounts from pm_user?">
                                    <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                    <input type="hidden" name="demo_action" value="remove_users">
                                    <button type="submit" class="btn btn-sm btn-outline-danger w-100"><i class="fa-light fa-trash me-1"></i>Remove All Demo Accounts</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!empty($hasDemoSeeder)): ?>
                <div class="card demo-card mb-4">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 fw-bold">
                        <span><i class="fa-light fa-database me-2"></i>Sample Demo Data (<code>DEMO-*</code>)</span>
                        <span class="badge <?php echo $demoDataCount > 0 ? 'bg-success text-white' : 'bg-light text-muted'; ?> border">
                            <?php echo (int) $demoDataCount; ?> demo booking<?php echo (int) $demoDataCount === 1 ? '' : 's'; ?> in DB
                        </span>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-3">
                            Adds realistic sample reservations (idempotent — safe to re-run, never touches real bookings):
                            today's arrivals (<code>DEMO-ARR1</code> with Pre-Check-In + OR# &amp; <code>DEMO-ARR2</code>),
                            in-house stays (<code>DEMO-INH1</code> with mini-bar/restaurant folio &amp; SC/PWD discount, <code>DEMO-INH2</code> cash today),
                            today's check-out (<code>DEMO-DEP1</code>), awaiting/pending holds (<code>DEMO-AWT1</code>, <code>DEMO-PND1</code>),
                            linked room transfer (<code>DEMO-TR01 → DEMO-TR02</code>),
                            6 historical bookings for Revenue Reports, and mixed Housekeeping unit statuses (Inspected, Dirty, Out of Order).
                        </p>
                        <div class="d-flex flex-wrap align-items-end gap-2">
                            <form method="post" action="module=demo" class="d-flex flex-wrap align-items-center gap-3 flex-grow-1">
                                <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                <input type="hidden" name="demo_action" value="seed_data">
                                <button type="submit" class="btn btn-primary"><i class="fa-light fa-wand-magic-sparkles me-1"></i>Add / Refresh Sample Demo Data</button>
                                <label class="form-check-label small d-inline-flex align-items-center gap-2">
                                    <input class="form-check-input mt-0" type="checkbox" name="refresh_snapshot_for_data" value="1" checked>
                                    Update baseline snapshot after seeding (keeps sample data after auto-reset)
                                </label>
                            </form>
                            <?php if ($demoDataCount > 0): ?>
                                <form method="post" action="module=demo" data-gogo-confirm="Delete all DEMO-* bookings and TR-DEMO room transfer group? Real bookings will NOT be touched.">
                                    <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                    <input type="hidden" name="demo_action" value="remove_data">
                                    <button type="submit" class="btn btn-outline-danger"><i class="fa-light fa-trash me-1"></i>Remove DEMO-* Data</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php
            $apk = is_array($apkInfo ?? null) ? $apkInfo : ['available' => false, 'source' => 'none', 'filename' => '', 'size_bytes' => 0, 'uploaded_at' => 0, 'version' => '', 'external_url' => '', 'url' => ''];
            $apkSizeBytes = (int) ($apk['size_bytes'] ?? 0);
            $apkSizeLabel = $apkSizeBytes >= 1048576
                ? number_format($apkSizeBytes / 1048576, 2) . ' MB'
                : ($apkSizeBytes >= 1024 ? number_format($apkSizeBytes / 1024, 1) . ' KB' : '');
            ?>
            <div class="card demo-card mb-4" id="demo-apk-card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 fw-bold">
                    <span><i class="fa-brands fa-android text-success me-2"></i>Android Demo App (APK Download)</span>
                    <?php if (!empty($apk['available'])): ?>
                        <span class="badge bg-success text-white">Published on Login Page<?php echo !empty($apk['version']) ? ' · ' . $e($apk['version']) : ''; ?></span>
                    <?php else: ?>
                        <span class="badge bg-light text-muted border">Not uploaded</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-3">
                        Upload your built Android <code>.apk</code> (or paste an external download link) so clients can install and test the mobile app directly from the demo admin login page.
                        Only shown while <strong>Demo Mode</strong> is active.
                    </p>

                    <?php if (!empty($apk['available'])): ?>
                        <div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3">
                            <div class="small">
                                <i class="fa-light fa-mobile-screen-button me-1"></i>
                                <strong><?php echo $e($apk['source'] === 'local' ? $apk['filename'] : 'External APK link'); ?></strong>
                                <?php if (!empty($apk['version'])): ?> · <span class="badge bg-dark-subtle text-dark"><?php echo $e($apk['version']); ?></span><?php endif; ?>
                                <?php if ($apkSizeLabel !== ''): ?> · <?php echo $e($apkSizeLabel); ?><?php endif; ?>
                                <?php if (!empty($apk['uploaded_at'])): ?> · Updated <?php echo $e(date('M j, g:i A', (int) $apk['uploaded_at'])); ?><?php endif; ?>
                                <?php if ($apk['source'] === 'url'): ?>
                                    <div class="demo-mono text-break mt-1"><?php echo $e($apk['external_url']); ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex gap-2">
                                <a class="btn btn-sm btn-success" href="<?php echo $e($apk['url']); ?>"<?php echo $apk['source'] === 'url' ? ' target="_blank" rel="noopener"' : ' download'; ?>>
                                    <i class="fa-light fa-download me-1"></i>Test Download
                                </a>
                                <form method="post" action="module=demo" data-gogo-confirm="Remove the Android demo APK from the login page?">
                                    <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                    <input type="hidden" name="demo_action" value="remove_apk">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-light fa-trash me-1"></i>Remove</button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-lg-6">
                            <form method="post" action="module=demo" enctype="multipart/form-data" class="border rounded-3 p-3 h-100">
                                <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                <input type="hidden" name="demo_action" value="upload_apk">
                                <div class="fw-semibold small mb-2"><i class="fa-light fa-upload me-1"></i>Upload APK File</div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold mb-1" for="demo-apk-file">Android APK (<code>.apk</code>)</label>
                                    <input type="file" class="form-control form-control-sm" id="demo-apk-file" name="demo_apk" accept=".apk,application/vnd.android.package-archive" required>
                                    <div class="form-text">Server PHP limits: <code>upload_max_filesize=<?php echo $e($uploadMaxLabel ?? ''); ?></code>, <code>post_max_size=<?php echo $e($postMaxLabel ?? ''); ?></code>.</div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold mb-1" for="demo-apk-ver">Version Label (optional)</label>
                                    <input type="text" class="form-control form-control-sm" id="demo-apk-ver" name="apk_version" value="<?php echo $e($apk['version'] ?? ''); ?>" placeholder="e.g. v1.0.0" maxlength="32">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fa-light fa-cloud-arrow-up me-1"></i>Upload &amp; Publish APK</button>
                            </form>
                        </div>
                        <div class="col-lg-6">
                            <form method="post" action="module=demo" class="border rounded-3 p-3 h-100">
                                <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                <input type="hidden" name="demo_action" value="save_apk_url">
                                <div class="fw-semibold small mb-2"><i class="fa-light fa-link me-1"></i>Or Use External Download URL</div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold mb-1" for="demo-apk-url">Direct HTTPS Link (fallback for large APKs)</label>
                                    <input type="url" class="form-control form-control-sm demo-mono" id="demo-apk-url" name="apk_external_url" value="<?php echo $e($apk['external_url'] ?? ''); ?>" placeholder="https://example.com/greenleaf-demo.apk">
                                    <div class="form-text">Used automatically if no local APK file is uploaded (e.g., GitHub Releases / cloud storage).</div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold mb-1" for="demo-apk-ver2">Version Label (optional)</label>
                                    <input type="text" class="form-control form-control-sm" id="demo-apk-ver2" name="apk_version" value="<?php echo $e($apk['version'] ?? ''); ?>" placeholder="e.g. v1.0.0" maxlength="32">
                                </div>
                                <button type="submit" class="btn btn-outline-primary btn-sm w-100"><i class="fa-light fa-floppy-disk me-1"></i>Save External APK Link</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card demo-card mb-4">
                <div class="card-header fw-bold"><i class="fa-light fa-terminal me-2"></i>Optional Cron Job (Recommended for Exact Timing)</div>
                <div class="card-body">
                    <p class="small text-muted mb-2">
                        Auto-reset already triggers automatically on the first web/admin request after the timer expires. For exact 1-hour resets even when nobody visits the site, add this cron entry on your server:
                    </p>
                    <div class="input-group">
                        <input type="text" class="form-control demo-mono" readonly value="<?php echo $e($cronCommand); ?>" id="demo-cron-cmd">
                        <button type="button" class="btn btn-outline-secondary" id="demo-copy-cron"><i class="fa-light fa-copy me-1"></i>Copy</button>
                    </div>
                    <?php if ($enabled && $nextResetAt > 0): ?>
                        <div class="small text-muted mt-2">Next scheduled reset: <strong><?php echo $e(date('M j, Y g:i:s A', $nextResetAt)); ?></strong></div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
(function () {
    var intervalInput = document.getElementById('demo-interval');
    document.querySelectorAll('[data-demo-preset]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (intervalInput) intervalInput.value = btn.getAttribute('data-demo-preset');
        });
    });

    var copyCron = document.getElementById('demo-copy-cron');
    var cronInput = document.getElementById('demo-cron-cmd');
    if (copyCron && cronInput) {
        copyCron.addEventListener('click', function () {
            navigator.clipboard && navigator.clipboard.writeText(cronInput.value);
            copyCron.innerHTML = '<i class="fa-light fa-check me-1"></i>Copied';
            setTimeout(function () { copyCron.innerHTML = '<i class="fa-light fa-copy me-1"></i>Copy'; }, 1600);
        });
    }

    var copyCreds = document.getElementById('demo-copy-creds');
    var credsTable = document.getElementById('demo-creds-table');
    if (copyCreds && credsTable) {
        copyCreds.addEventListener('click', function () {
            var lines = [];
            credsTable.querySelectorAll('tbody tr').forEach(function (tr) {
                var cells = tr.querySelectorAll('td');
                if (cells.length >= 4) {
                    lines.push(cells[0].textContent.trim() + ' | User: ' + cells[1].textContent.trim() + ' | Pass: ' + cells[3].textContent.trim());
                }
            });
            navigator.clipboard && navigator.clipboard.writeText(lines.join('\n'));
            copyCreds.innerHTML = '<i class="fa-light fa-check me-1"></i>Copied';
            setTimeout(function () { copyCreds.innerHTML = '<i class="fa-light fa-copy me-1"></i>Copy All'; }, 1600);
        });
    }
})();
</script>
