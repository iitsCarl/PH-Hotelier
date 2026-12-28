<?php

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Common\Utils\UrlUtils;

debug_backtrace() || die('Direct access not permitted');

$lottieLibUrl = UrlUtils::withTemplateAssetVersion(DOCBASE . 'assets/vendor/lottie/lottie_light.min.js');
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
    background: var(--bs-body-bg, #ffffff);
    transition: opacity .32s ease, visibility .32s ease;
}
#site-preloader.is-hidden {
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
}
#site-preloader-anim {
    width: 110px;
    height: 110px;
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

    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var anim = null;

    if (!reduced && container && window.lottie && typeof window.lottie.loadAnimation === 'function') {
        var opts = {
            container: container,
            renderer: 'svg',
            loop: true,
            autoplay: true
        };
        <?php if ($lottieInlineJson !== '' && json_decode($lottieInlineJson) !== null) { ?>
        opts.animationData = <?php echo $lottieInlineJson; ?>;
        <?php } else { ?>
        opts.path = <?php echo json_encode($lottieDataUrl); ?>;
        <?php } ?>
        try { anim = window.lottie.loadAnimation(opts); } catch (e) {}
    }

    var hidden = false;
    function hide() {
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
        }, 360);
    }

    if (reduced || document.readyState === 'complete') {
        hide();
    } else {
        window.addEventListener('load', function () {
            window.setTimeout(hide, 180);
        }, { once: true });
        window.addEventListener('pageshow', function (ev) {
            if (ev.persisted) hide();
        });
        window.setTimeout(hide, 3000);
    }
})();
</script>
