<?php

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Common\Utils\UrlUtils;

debug_backtrace() || die('Direct access not permitted');

$lottieLibUrl = UrlUtils::withTemplateAssetVersion(DOCBASE . 'assets/vendor/lottie/lottie_svg.min.js');
$lottieDataUrl = UrlUtils::withTemplateAssetVersion(DOCBASE . 'assets/lottie/preloader.json');
$lottieFile = SYSBASE . 'public/assets/lottie/preloader.json';
if (!is_file($lottieFile)) {
    $lottieFile = dirname(__DIR__, 2) . '/assets/lottie/preloader.json';
}
$lottieInlineJson = is_file($lottieFile) ? trim((string) file_get_contents($lottieFile)) : '';
?>
<style id="site-preloader-style">
#site-preloader {
    position: fixed;
    inset: 0;
    z-index: 99999;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: .75rem;
    background: #ffffff;
    transition: opacity .35s ease, visibility .35s ease;
}
#site-preloader.is-hidden {
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
}
#site-preloader-anim {
    width: 120px;
    height: 120px;
    display: flex;
    align-items: center;
    justify-content: center;
}
#site-preloader-anim svg {
    width: 100% !important;
    height: 100% !important;
    display: block;
}
@media (prefers-reduced-motion: reduce) {
    #site-preloader { transition: none; }
}
</style>
<div id="site-preloader" role="status" aria-live="polite" aria-label="Loading">
    <div id="site-preloader-anim" aria-hidden="true"></div>
</div>
<script src="<?php echo HtmlUtils::url($lottieLibUrl); ?>"></script>
<script>
(function () {
    var overlay = document.getElementById('site-preloader');
    var container = document.getElementById('site-preloader-anim');
    if (!overlay) return;

    var startedAt = Date.now();
    var minShowMs = 500;
    var anim = null;

    if (container && window.lottie && typeof window.lottie.loadAnimation === 'function') {
        var opts = {
            container: container,
            renderer: 'svg',
            loop: true,
            autoplay: true,
            rendererSettings: {
                preserveAspectRatio: 'xMidYMid meet'
            }
        };
        <?php if ($lottieInlineJson !== '' && json_decode($lottieInlineJson) !== null) { ?>
        opts.animationData = <?php echo $lottieInlineJson; ?>;
        <?php } else { ?>
        opts.path = <?php echo json_encode($lottieDataUrl); ?>;
        <?php } ?>
        try {
            anim = window.lottie.loadAnimation(opts);
        } catch (err) {
            if (window.console && console.warn) console.warn('Preloader Lottie error:', err);
        }
    }

    var hidden = false;
    function doHide() {
        if (hidden) return;
        hidden = true;
        overlay.classList.add('is-hidden');
        window.setTimeout(function () {
            if (anim && typeof anim.destroy === 'function') {
                try { anim.destroy(); } catch (e) {}
            }
            if (overlay && overlay.parentNode) {
                overlay.parentNode.removeChild(overlay);
            }
        }, 380);
    }

    function scheduleHide() {
        var elapsed = Date.now() - startedAt;
        var wait = Math.max(0, minShowMs - elapsed);
        window.setTimeout(doHide, wait);
    }

    if (document.readyState === 'complete') {
        scheduleHide();
    } else {
        window.addEventListener('load', scheduleHide, { once: true });
        window.addEventListener('pageshow', function (ev) {
            if (ev.persisted) doHide();
        });
        window.setTimeout(doHide, 3000);
    }
})();
</script>
