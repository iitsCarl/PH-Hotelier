<?php

use DevCarl\Common\Utils\HtmlUtils;

debug_backtrace() || die('Direct access not permitted');

$adminLottieLibPath = PMS_ADMIN_FOLDER . '/assets/vendor/lottie/lottie_svg.min.js';
$adminLottieLibUrl = DOCBASE . $adminLottieLibPath . '?v=' . (int) @filemtime(SYSBASE . $adminLottieLibPath);
$adminLottieFile = SYSBASE . PMS_ADMIN_FOLDER . '/assets/lottie/preloader.json';
$adminLottieInlineJson = is_file($adminLottieFile) ? trim((string) file_get_contents($adminLottieFile)) : '';
$adminLottieJsonUrl = DOCBASE . PMS_ADMIN_FOLDER . '/assets/lottie/preloader.json?v=' . (int) @filemtime($adminLottieFile);
?>
<style id="admin-preloader-style">
#overlay {
    position: fixed;
    inset: 0;
    z-index: 99999;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fc;
    transition: opacity .3s ease, visibility .3s ease;
}
html.dark #overlay {
    background: #141824;
}
#overlay.is-hidden {
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
}
#overlay.loading {
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
    display: flex !important;
    background: rgba(248, 249, 252, .78);
}
html.dark #overlay.loading {
    background: rgba(20, 24, 36, .78);
}
#overlay .admin-lottie-loader {
    width: 112px;
    height: 112px;
    display: flex;
    align-items: center;
    justify-content: center;
}
#overlay .admin-lottie-loader svg {
    width: 100% !important;
    height: 100% !important;
    display: block;
}
</style>
<div id="overlay" role="status" aria-live="polite" aria-label="Loading">
    <div id="admin-lottie-loader" class="admin-lottie-loader" aria-hidden="true"></div>
</div>
<script src="<?php echo HtmlUtils::url($adminLottieLibUrl); ?>"></script>
<script>
(function () {
    var overlay = document.getElementById('overlay');
    var container = document.getElementById('admin-lottie-loader');
    if (!overlay) return;

    var startedAt = Date.now();
    var minShowMs = 420;
    var anim = null;

    function startAnim() {
        if (anim || !container || !window.lottie || typeof window.lottie.loadAnimation !== 'function') {
            return;
        }
        var opts = {
            container: container,
            renderer: 'svg',
            loop: true,
            autoplay: true,
            rendererSettings: {
                preserveAspectRatio: 'xMidYMid meet'
            }
        };
        <?php if ($adminLottieInlineJson !== '' && json_decode($adminLottieInlineJson) !== null) { ?>
        opts.animationData = <?php echo $adminLottieInlineJson; ?>;
        <?php } else { ?>
        opts.path = <?php echo json_encode($adminLottieJsonUrl); ?>;
        <?php } ?>
        try {
            anim = window.lottie.loadAnimation(opts);
        } catch (err) {
            if (window.console && console.warn) console.warn('Admin preloader Lottie error:', err);
        }
    }

    function hideOverlay() {
        overlay.classList.remove('loading');
        overlay.classList.add('is-hidden');
        if (anim && typeof anim.pause === 'function') {
            try { anim.pause(); } catch (e) {}
        }
    }

    function showOverlay() {
        startAnim();
        overlay.style.display = 'flex';
        overlay.classList.remove('is-hidden');
        overlay.classList.add('loading');
        if (anim && typeof anim.play === 'function') {
            try { anim.play(); } catch (e) {}
        }
    }

    window.adminPreloader = { show: showOverlay, hide: hideOverlay };
    startAnim();

    function scheduleHide() {
        var elapsed = Date.now() - startedAt;
        var wait = Math.max(0, minShowMs - elapsed);
        window.setTimeout(hideOverlay, wait);
    }

    if (document.readyState === 'complete') {
        scheduleHide();
    } else {
        window.addEventListener('load', scheduleHide, { once: true });
        window.setTimeout(hideOverlay, 2500);
    }
    window.addEventListener('pageshow', function (ev) {
        if (ev.persisted) hideOverlay();
    });
})();
</script>
