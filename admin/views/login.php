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
$adminLogoVer = (int) @filemtime(SYSBASE . PMS_ADMIN_FOLDER . '/assets/images/logo-admin.png');
$adminLogoSrc = 'assets/images/logo-admin.png' . ($adminLogoVer > 0 ? '?v=' . $adminLogoVer : '');
?>
<body class="bg-gray gl-login-body">
    <?php require __DIR__ . '/partials/preloader.php'; ?>
    <button type="button" class="gogo-theme-toggle gogo-login-theme-toggle" data-gogo-theme-toggle aria-pressed="false" aria-label="Switch to dark mode" title="Switch to dark mode" data-label-dark="Switch to dark mode" data-label-light="Switch to light mode">
        <i class="fa-light fa-fw fa-moon gogo-icon-moon" aria-hidden="true"></i>
        <i class="fa-light fa-fw fa-sun gogo-icon-sun" aria-hidden="true"></i>
    </button>

    <style>
        .gl-login-body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 2rem 1rem;
            background:
                radial-gradient(circle at 12% 18%, rgba(21, 74, 40, 0.08), transparent 42%),
                radial-gradient(circle at 88% 82%, rgba(200, 155, 60, 0.09), transparent 44%),
                #f3f7f4;
        }
        html.dark .gl-login-body {
            background:
                radial-gradient(circle at 12% 18%, rgba(35, 122, 66, 0.16), transparent 45%),
                radial-gradient(circle at 88% 82%, rgba(200, 155, 60, 0.1), transparent 46%),
                #12171d;
        }
        .gl-login-wrap {
            width: 100%;
            max-width: <?php echo $hasDemoCard ? '960px' : '440px'; ?>;
            margin: 0 auto;
        }
        .gl-login-card,
        .gl-demo-card {
            border: 1px solid rgba(21, 74, 40, 0.1) !important;
            border-radius: 1.35rem !important;
            background: #ffffff;
            box-shadow: 0 22px 54px rgba(15, 37, 25, 0.09) !important;
            height: 100%;
        }
        html.dark .gl-login-card,
        html.dark .gl-demo-card {
            background: var(--gogo-paper, #1e2430);
            border-color: rgba(255, 255, 255, 0.1) !important;
            box-shadow: 0 22px 56px rgba(0, 0, 0, 0.4) !important;
        }
        .gl-login-card {
            padding: 2.5rem 2.35rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .gl-demo-card {
            padding: 1.9rem 2rem;
            display: flex;
            flex-direction: column;
        }
        .gl-login-brand {
            text-align: center;
            padding-bottom: 1.35rem;
            margin-bottom: 1.5rem;
            border-bottom: 1px dashed rgba(21, 74, 40, 0.14);
        }
        html.dark .gl-login-brand {
            border-bottom-color: rgba(255, 255, 255, 0.12);
        }
        .gl-login-logo {
            width: 245px;
            max-width: 100%;
            height: auto;
            display: inline-block;
        }
        html.dark .gl-login-logo {
            filter: brightness(0) invert(1);
            background: transparent !important;
            padding: 0 !important;
        }
        .gl-login-sub {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #4f6558;
            margin-top: 0.65rem;
        }
        html.dark .gl-login-sub {
            color: #94a3b8;
        }
        .gl-demo-row {
            border: 1px solid rgba(21, 74, 40, 0.1);
            border-radius: 0.85rem;
            padding: 0.62rem 0.9rem;
            background: #f6faf7;
            transition: border-color 160ms ease, background-color 160ms ease;
        }
        .gl-demo-row:hover {
            border-color: rgba(21, 74, 40, 0.28);
            background: #eef5f0;
        }
        html.dark .gl-demo-row {
            background: rgba(255, 255, 255, 0.04);
            border-color: rgba(255, 255, 255, 0.09);
        }
        html.dark .gl-demo-row:hover {
            background: rgba(255, 255, 255, 0.08);
        }
        .gl-login-footer {
            margin-top: 1.5rem;
            text-align: center;
            font-size: 0.84rem;
            color: #5b6d62;
        }
        html.dark .gl-login-footer {
            color: #94a3b8;
        }
        @media (max-width: 575.98px) {
            .gl-login-card {
                padding: 1.85rem 1.4rem;
            }
            .gl-demo-card {
                padding: 1.5rem 1.25rem;
            }
            .gl-login-logo {
                width: 210px;
            }
        }
    </style>

    <div class="gl-login-wrap">
        <div class="row g-4 align-items-stretch justify-content-center">
            <div class="<?php echo $hasDemoCard ? 'col-12 col-lg-6' : 'col-12'; ?>">
                <form id="form" class="form-horizontal h-100" role="form" action="module=login&action=<?php echo htmlspecialchars($display, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
                    <input type="hidden" name="return_to" value="<?php echo htmlspecialchars($return_to, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
                    <div id="login" class="card gl-login-card">
                        <div id="logo" class="gl-login-brand">
                            <img src="<?php echo htmlspecialchars($adminLogoSrc, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" alt="Greenleaf Hotel" class="gl-login-logo">
                            <div class="gl-login-sub">Staff &amp; Management Portal</div>
                        </div>
                        <div class="alert-container">
                            <div class="alert alert-success alert-dismissible fade show" role="alert"></div>
                            <div class="alert alert-warning alert-dismissible fade show" role="alert"></div>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert"></div>
                        </div>
                        <?php if ($display == 'reset_password') { ?>
                            <input type="hidden" name="reset_token" value="<?php echo htmlspecialchars($reset_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
                            <p class="small text-muted mb-3"><?php echo $adminContext->texts['RESET_PASSWORD']; ?></p>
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
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <a href="module=login"><i class="fa-light fa-fw fa-arrow-left"></i> <?php echo $adminContext->texts['BACK_TO_LOGIN']; ?></a>
                                <button class="btn btn-secondary" type="submit" name="reset_password"><i class="fa-light fa-fw fa-key"></i> <?php echo $adminContext->texts['RESET_PASSWORD']; ?></button>
                            </div>
                        <?php } elseif ($display == 'reset') { ?>
                            <p class="small text-muted mb-3"><?php echo $adminContext->texts['PASSWORD_ENTER_EMAIL']; ?></p>
                            <div class="mb-3">
                                <label class="form-label"><?php echo $adminContext->texts['EMAIL']; ?></label>
                                <input class="form-control" type="email" value="" name="email" autocomplete="email" required>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <a href="module=login"><i class="fa-light fa-fw fa-arrow-left"></i> <?php echo $adminContext->texts['LOGIN']; ?></a>
                                <button class="btn btn-secondary" type="submit" value="" name="reset"><i class="fa-light fa-fw fa-sync"></i> <?php echo $adminContext->texts['NEW_PASSWORD']; ?></button>
                            </div>
                        <?php } else {
                            if (defined('PMS_DEMO') && PMS_DEMO == 1) echo '<div class="alert alert-info text-center">DEMO &nbsp;&nbsp; <i class="fa fa-fw fa-user"></i> <i>admin</i>&nbsp; | &nbsp;<i class="fa fa-fw fa-lock"></i> <i>admin123</i></div>'; ?>

                            <div class="mb-3">
                                <label class="form-label fw-semibold"><?php echo $adminContext->texts['USERNAME_EMAIL'] ?? 'Username / Email'; ?></label>
                                <input class="form-control" type="text" value="" name="username" autocomplete="username" placeholder="Enter username or email" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold"><?php echo $adminContext->texts['PASSWORD']; ?></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" value="" name="password" autocomplete="current-password" placeholder="Enter password" required>
                                    <button type="button" class="input-group-text toggle-password" aria-label="<?php echo htmlspecialchars($adminContext->texts['SHOW_PASSWORD'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" data-hide-label="<?php echo htmlspecialchars($adminContext->texts['HIDE_PASSWORD'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"></button>
                                </div>
                            </div>
                            <div class="mb-3 d-grid">
                                <button class="btn btn-secondary py-2 fw-bold" type="submit" value="" name="login"><i class="fa-light fa-fw fa-power-off me-1"></i> <?php echo $adminContext->texts['LOGIN']; ?></button>
                            </div>
                            <div class="text-center mt-2">
                                <a href="module=login&display=reset" class="small text-decoration-none"><i class="fa-light fa-lock fa-fw me-1"></i><?php echo $adminContext->texts['FORGOTTEN_PASSWORD']; ?></a>
                            </div>
                        <?php } ?>
                    </div>
                </form>
            </div>

            <?php if ($hasDemoCard): ?>
                <div class="col-12 col-lg-6">
                    <div class="card gl-demo-card" id="demo-login-card">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <h6 class="fw-bold mb-0"><i class="fa-light fa-flask text-warning me-2"></i>Demo Accounts</h6>
                            <?php if ($demoIntervalLabel !== ''): ?>
                                <span class="badge rounded-pill bg-warning text-dark">Resets every <?php echo htmlspecialchars($demoIntervalLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="small text-muted mb-3">Click <strong>Fill</strong> to sign in or copy any role below to test the system. System settings are locked for demo users.</p>
                        <div class="d-flex flex-column gap-2 flex-grow-1 justify-content-center" id="demo-login-list">
                            <?php foreach ($demoAdminCreds as $_dc):
                                $_roleTitle = $adminContext->roleLabel($_dc['role']);
                                $_u = (string) $_dc['login'];
                                $_p = (string) $_dc['password'];
                            ?>
                                <div class="gl-demo-row">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                        <span class="fw-semibold small"><?php echo htmlspecialchars($_roleTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span>
                                        <div class="d-flex gap-1">
                                            <?php if ($_p !== ''): ?>
                                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-demo-fill-user="<?php echo htmlspecialchars($_u, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" data-demo-fill-pass="<?php echo htmlspecialchars($_p, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">Fill</button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-demo-copy="<?php echo htmlspecialchars($_u . ($_p !== '' ? ' / ' . $_p : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" title="Copy credentials"><i class="fa-light fa-copy"></i></button>
                                        </div>
                                    </div>
                                    <div class="small font-monospace d-flex flex-wrap text-break" style="gap:.25rem 1rem">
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
                                <i class="fa-light fa-mobile me-1"></i>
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

        <footer class="gl-login-footer">
            &copy; <a href="https://ivancarl.dev" target="_blank" rel="noopener">DevCarl</a> 2024-<?php echo date('Y'); ?> - <?php echo $adminContext->texts['ALL_RIGHTS_RESERVED']; ?>
        </footer>
    </div>
</body>
</html>
