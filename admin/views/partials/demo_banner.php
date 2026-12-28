<?php

use DevCarl\Common\Services\DemoMode;
use DevCarl\Common\Utils\HtmlUtils;

debug_backtrace() || die('Direct access not permitted');

if (DemoMode::isEnabled()):
    $_demoSeconds = DemoMode::secondsUntilReset();
    $_demoLocked = DemoMode::isLockedSession();
    $_demoRealAdmin = ($_SESSION['user']['type'] ?? '') === 'administrator' && !DemoMode::isDemoUser();
    $_demoFormatted = $_demoSeconds > 0
        ? gmdate($_demoSeconds >= 3600 ? 'H:i:s' : 'i:s', $_demoSeconds)
        : 'Due now';
?>
<div class="container-fluid" id="demo-mode-banner">
    <div class="row">
        <div class="col-md-9 ms-sm-auto col-lg-10 px-md-5 pt-3">
            <div class="alert <?php echo $_demoLocked ? 'alert-warning' : 'alert-info'; ?> d-flex flex-wrap align-items-center justify-content-between gap-2 mb-0 py-2" role="alert">
                <span class="small">
                    <i class="fa-light fa-flask me-1"></i>
                    <strong>Demo Mode Active</strong>
                    <?php if ($_demoLocked): ?>
                        — Test bookings, check-ins, and housekeeping freely. System settings, extensions, and users are locked.
                    <?php else: ?>
                        — Automatic database reset is enabled.
                    <?php endif; ?>
                    Next reset in <strong class="font-monospace" data-demo-countdown="<?php echo (int) $_demoSeconds; ?>" data-demo-enabled="1"><?php echo HtmlUtils::escape($_demoFormatted); ?></strong>.
                </span>
                <?php if ($_demoRealAdmin): ?>
                    <a href="module=demo" class="btn btn-sm btn-outline-dark py-0 px-2">Demo Settings</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    if (window.__demoCountdownStarted) return;
    window.__demoCountdownStarted = true;
    var els = document.querySelectorAll('[data-demo-countdown]');
    if (!els.length) return;
    function fmt(sec) {
        if (sec <= 0) return 'Due now';
        var h = Math.floor(sec / 3600);
        var m = Math.floor((sec % 3600) / 60);
        var s = sec % 60;
        var pad = function (n) { return n < 10 ? '0' + n : String(n); };
        return h > 0 ? pad(h) + ':' + pad(m) + ':' + pad(s) : pad(m) + ':' + pad(s);
    }
    setInterval(function () {
        document.querySelectorAll('[data-demo-countdown][data-demo-enabled="1"]').forEach(function (el) {
            var left = parseInt(el.getAttribute('data-demo-countdown') || '0', 10);
            if (left > 0) {
                left -= 1;
                el.setAttribute('data-demo-countdown', String(left));
                el.textContent = fmt(left);
            }
        });
    }, 1000);
})();
</script>
<?php
    unset($_demoSeconds, $_demoLocked, $_demoRealAdmin, $_demoFormatted);
endif;
