<?php
$demoCreds = ($display === 'login') ? \DevCarl\Common\Services\DemoMode::loginCredentials() : [];
$demoAdminCreds = [];
$demoGuestCreds = [];
foreach ($demoCreds as $_dc) {
    if ($_dc['role'] === 'registered') {
        $demoGuestCreds[] = $_dc;
    } else {
        $demoAdminCreds[] = $_dc;
    }
}
$demoSettingsHint = $demoCreds !== [] ? \DevCarl\Common\Services\DemoMode::settings() : [];
$demoIntervalLabel = '';
if (!empty($demoSettingsHint['reset_interval_minutes'])) {
    $_dm = (int) $demoSettingsHint['reset_interval_minutes'];
    $demoIntervalLabel = $_dm === 60 ? '1 hr' : ($_dm % 60 === 0 ? ($_dm / 60) . ' hrs' : $_dm . ' min');
}
$hasDemoCard = ($demoCreds !== []);
?>
<body class="bg-gray justify-content-center <?php echo $hasDemoCard ? 'min-vh-100 py-4' : 'vh-100'; ?>">
    <?php require __DIR__ . '/partials/preloader.php'; ?>
    <button type="button" class="gogo-theme-toggle gogo-login-theme-toggle" data-gogo-theme-toggle aria-pressed="false" aria-label="Switch to dark mode" title="Switch to dark mode" data-label-dark="Switch to dark mode" data-label-light="Switch to light mode">
        <i class="fa-light fa-fw fa-moon gogo-icon-moon" aria-hidden="true"></i>
        <i class="fa-light fa-fw fa-sun gogo-icon-sun" aria-hidden="true"></i>
    </button>
    <div class="container">
        <div class="row justify-content-center <?php echo $hasDemoCard ? 'min-vh-100 g-4' : 'vh-90'; ?> align-items-center">
            <div class="<?php echo $hasDemoCard ? 'col-sm-10 col-md-6 col-lg-5' : 'col-sm-6 col-md-4'; ?>">
                <form id="form" class="form-horizontal" role="form" action="module=login&action=<?php echo htmlspecialchars($display, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
                    <input type="hidden" name="return_to" value="<?php echo htmlspecialchars($return_to, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
                    <div id="login" class="card pt-4 pb-4 ps-5 pe-5 shadow-sm">
                        <div id="logo" class="text-center mb-4">
                            <img src="assets/images/logo-admin.png" alt="PH Hotelier" class="gogo-brand-logo">
                        </div>
                        <div class="alert-container">
                            <div class="alert alert-success alert-dismissible fade show" role="alert"></div>
                            <div class="alert alert-warning alert-dismissible fade show" role="alert"></div>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert"></div>
                        </div>
                        <?php if($display == 'reset_password'){ ?>
                            <input type="hidden" name="reset_token" value="<?php echo htmlspecialchars($reset_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
                            <p><?php echo $adminContext->texts['RESET_PASSWORD']; ?></p>
                            <div class="mb-3">
                                <label class="form-label"><?php echo $adminContext->texts['NEW_PASSWORD']; ?></label>
                                <div class="input-group">
                                    <input class="form-control" type="password" name="new_password" autocomplete="new-password" minlength="12" required>
                                    <button type="button" class="input-group-text toggle-password" aria-label="<?php echo htmlspecialchars($adminContext->texts['SHOW_PASSWORD'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" data-hide-label="<?php echo htmlspecialchars($adminContext->texts['HIDE_PASSWORD'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"></button>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label"><?php echo $adminContext->texts['PASSWORD_CONFIRM']; ?></label>
                                <div class="input-group">
                                    <input class="form-control" type="password" name="new_password2" autocomplete="new-password" minlength="12" required>
                                    <button type="button" class="input-group-text toggle-password" aria-label="<?php echo htmlspecialchars($adminContext->texts['SHOW_PASSWORD'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" data-hide-label="<?php echo htmlspecialchars($adminContext->texts['HIDE_PASSWORD'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"></button>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between">
                                <a href="module=login"><i class="fa-light fa-fw fa-arrow-left"></i> <?php echo $adminContext->texts['BACK_TO_LOGIN']; ?></a>
                                <button class="btn btn-secondary" type="submit" name="reset_password"><i class="fa-light fa-fw fa-key"></i> <?php echo $adminContext->texts['RESET_PASSWORD']; ?></button>
                            </div>
                        <?php } elseif($display == 'reset'){ ?>
                            <p><?php echo $adminContext->texts['PASSWORD_ENTER_EMAIL']; ?></p>
                            <div class="mb-3">
                                <label class="form-label"><?php echo $adminContext->texts['EMAIL']; ?></label>
                                <input class="form-control" type="email" value="" name="email" autocomplete="email" required>
                            </div>
                            <div class="d-flex justify-content-between">
                                <a href="module=login"><i class="fa-light fa-fw fa-arrow-left"></i> <?php echo $adminContext->texts['LOGIN']; ?></a>
                                <button class="btn btn-secondary" type="submit" value="" name="reset"><i class="fa-light fa-fw fa-sync"></i> <?php echo $adminContext->texts['NEW_PASSWORD']; ?></button>
                            </div>
                            <?php
                        } else {
                            if(defined('PMS_DEMO') && PMS_DEMO == 1) echo '<div class="alert alert-info text-center">DEMO &nbsp;&nbsp; <i class="fa fa-fw fa-user"></i> <i>admin</i>&nbsp; | &nbsp;<i class="fa fa-fw fa-lock"></i> <i>admin123</i></div>'; ?>
                            
                            <div class="mb-3">
                                <label class="form-label"><?php echo $adminContext->texts['USERNAME_EMAIL'] ?? 'Username / Email'; ?></label>
                                <input class="form-control" type="text" value="" name="username" autocomplete="username" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label"><?php echo $adminContext->texts['PASSWORD']; ?></label>

                                <div class="input-group">
                                    <input type="password" class="form-control" value="" name="password" autocomplete="current-password" required>
                                    <button type="button" class="input-group-text toggle-password" aria-label="<?php echo htmlspecialchars($adminContext->texts['SHOW_PASSWORD'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" data-hide-label="<?php echo htmlspecialchars($adminContext->texts['HIDE_PASSWORD'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"></button>
                                </div>
                            </div>
                            <div class="mb-3 d-grid">
                                <button class="btn btn-secondary" type="submit" value="" name="login"><i class="fa-light fa-fw fa-power-off"></i> <?php echo $adminContext->texts['LOGIN']; ?></button>
                            </div>
                            <div class="mb-3">
                                <i class="fa-light fa-lock fa-fw"></i> <a href="module=login&display=reset"><?php echo $adminContext->texts['FORGOTTEN_PASSWORD']; ?></a>
                            </div>
                            <?php
                        } ?>
                    </div>
                    <footer class="text-center pb-3 pt-3 text-muted">
                        &copy; <a href="https://ivancarl.dev" target="_blank" rel="noopener">DevCarl</a> 2024-<?php echo date('Y'); ?> - <?php echo $adminContext->texts['ALL_RIGHTS_RESERVED']; ?>
                    </footer>
                </form>
            </div>
            <?php if ($hasDemoCard): ?>
                <div class="col-sm-10 col-md-6 col-lg-5">
                    <div class="card shadow-sm border-0 p-4" id="demo-login-card">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <h6 class="fw-bold mb-0"><i class="fa-light fa-flask text-warning me-2"></i>Demo Accounts</h6>
                            <?php if ($demoIntervalLabel !== ''): ?>
                                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border">Resets every <?php echo htmlspecialchars($demoIntervalLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="small text-muted mb-3">Click <strong>Fill</strong> to sign in or copy any role below to test the system. System settings are locked for demo users.</p>
                        <div class="d-flex flex-column gap-2" id="demo-login-list">
                            <?php foreach ($demoAdminCreds as $_dc):
                                $_roleTitle = $adminContext->roleLabel($_dc['role']);
                                $_u = (string) $_dc['login'];
                                $_p = (string) $_dc['password'];
                            ?>
                                <div class="border rounded-3 px-3 py-2 bg-body-tertiary">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                        <span class="fw-semibold small"><?php echo htmlspecialchars($_roleTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span>
                                        <div class="d-flex gap-1">
                                            <?php if ($_p !== ''): ?>
                                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-demo-fill-user="<?php echo htmlspecialchars($_u, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" data-demo-fill-pass="<?php echo htmlspecialchars($_p, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">Fill</button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-demo-copy="<?php echo htmlspecialchars($_u . ($_p !== '' ? ' / ' . $_p : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" title="Copy credentials"><i class="fa-light fa-copy"></i></button>
                                        </div>
                                    </div>
                                    <div class="small font-monospace d-flex flex-wrap gap-x-3 gap-y-1 text-break" style="gap:.25rem 1rem">
                                        <span><span class="text-muted">User:</span> <span class="user-select-all fw-semibold"><?php echo htmlspecialchars($_u, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span></span>
                                        <span><span class="text-muted">Pass:</span> <?php if ($_p !== ''): ?><span class="user-select-all fw-semibold"><?php echo htmlspecialchars($_p, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span><?php else: ?><em class="text-muted">Re-reset in Demo Mode</em><?php endif; ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($demoGuestCreds !== []):
                            $_dg = $demoGuestCreds[0];
                        ?>
                            <div class="mt-3 pt-2 border-top small text-muted">
                                <i class="fa-light fa-mobile-screen-button me-1"></i>
                                <strong>Guest (Website / App):</strong>
                                <span class="font-monospace user-select-all"><?php echo htmlspecialchars($_dg['email'] !== '' ? $_dg['email'] : $_dg['login'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span>
                                <?php if ($_dg['password'] !== ''): ?>
                                    · <span class="font-monospace user-select-all"><?php echo htmlspecialchars($_dg['password'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <script>
                (function () {
                    var userInput = document.querySelector('#form input[name="username"]');
                    var passInput = document.querySelector('#form input[name="password"]');
                    document.querySelectorAll('[data-demo-fill-user]').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            if (userInput) userInput.value = btn.getAttribute('data-demo-fill-user') || '';
                            if (passInput) passInput.value = btn.getAttribute('data-demo-fill-pass') || '';
                            if (userInput) userInput.focus();
                        });
                    });
                    document.querySelectorAll('[data-demo-copy]').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            var text = btn.getAttribute('data-demo-copy') || '';
                            if (!text || !navigator.clipboard) return;
                            navigator.clipboard.writeText(text).then(function () {
                                var orig = btn.innerHTML;
                                btn.innerHTML = '<i class="fa-light fa-check"></i>';
                                setTimeout(function () { btn.innerHTML = orig; }, 1400);
                            });
                        });
                    });
                })();
                </script>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
