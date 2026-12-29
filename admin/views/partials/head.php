<?php

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Common\Utils\UrlUtils;
use DevCarl\Common\Services\BrandingService;

debug_backtrace() || die('Direct access not permitted');
$branding = BrandingService::current();

$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
$normalizeAdminMessage = [HtmlUtils::class, 'normalizeMessage'];
$adminMessages = [
    'error' => array_values(array_map($normalizeAdminMessage, (array) ($_SESSION['msg_error'] ?? []))),
    'success' => array_values(array_map($normalizeAdminMessage, (array) ($_SESSION['msg_success'] ?? []))),
    'notice' => array_values(array_map($normalizeAdminMessage, (array) ($_SESSION['msg_notice'] ?? [])))
];
?>
<!DOCTYPE html>
<html lang="<?php echo HtmlUtils::escape($adminContext->languageTag()); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>
    PH Hotelier
    <?php
    echo HtmlUtils::escape(TITLE_ELEMENT);
    if (defined('PMS_SITE_TITLE')) echo ' | ' . HtmlUtils::escape(PMS_SITE_TITLE); ?>
</title>

<?php
if(defined('PMS_TEMPLATE')){ ?>
    <link rel="icon" type="image/png" href="<?php echo HtmlUtils::url($branding->getAssetUrl('favicon')); ?>">
    <?php
} else {
    // The setup wizard: the site has no icon yet, and the browser would ask it for /favicon.ico.
    ?>
    <link rel="icon" href="data:,">
    <?php
} ?>
    
<?php // Pinned CDN files carry Subresource Integrity: a tampered file is refused. ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lato:ital,wght@0,300;0,400;0,700;0,900;1,400;1,700&display=swap">
<link rel="stylesheet" href="<?php echo HtmlUtils::url(UrlUtils::withTemplateAssetVersion(DOCBASE . 'common/css/shortcodes.css')); ?>">
<link rel="stylesheet" href="<?php echo HtmlUtils::url(UrlUtils::withTemplateAssetVersion(DOCBASE . 'common/icons/icons.css')); ?>">
<?php $layoutCss = PMS_ADMIN_FOLDER . '/assets/css/layout.css'; ?>
<link rel="stylesheet" href="<?php echo HtmlUtils::url(DOCBASE . $layoutCss . '?v=' . (int) @filemtime(SYSBASE . $layoutCss)); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.2.0/magnific-popup.min.css" integrity="sha384-JSGTK+ZGR9DhWzbh+WJSG1hBGxwNZPyHoHdQo5viwErpAbZd4YqizLOXVcFm1ECC" crossorigin="anonymous">

<?php
foreach($assets_css as $css) { ?>
    <link rel="stylesheet" href="<?php echo HtmlUtils::url(UrlUtils::withTemplateAssetVersion($css)); ?>">
    <?php
}
$gogoThemeCss = PMS_ADMIN_FOLDER . '/assets/css/gogo-theme.css'; ?>
<link rel="stylesheet" href="<?php echo HtmlUtils::url(DOCBASE . $gogoThemeCss . '?v=' . (int) @filemtime(SYSBASE . $gogoThemeCss)); ?>">
<?php $gogoFormCardsCss = PMS_ADMIN_FOLDER . '/assets/css/gogo-form-cards.css'; ?>
<link rel="stylesheet" href="<?php echo HtmlUtils::url(DOCBASE . $gogoFormCardsCss . '?v=' . (int) @filemtime(SYSBASE . $gogoFormCardsCss)); ?>">
<script>
    (function () {
        var themeKey = 'pms-admin-theme';
        var colorKey = 'pms-admin-color';
        var menuKey = 'pms-admin-menu-mode';
        var validColors = ['purple', 'blue', 'green', 'orange'];

        function read(key) {
            try { return window.localStorage.getItem(key); } catch (e) { return null; }
        }
        function write(key, val) {
            try { window.localStorage.setItem(key, val); } catch (e) { /* ignored */ }
        }

        var isDark = read(themeKey) === 'dark';
        var color = read(colorKey);
        if (validColors.indexOf(color) === -1) { color = 'purple'; }
        var menuCollapsed = read(menuKey) === 'collapsed';

        var root = document.documentElement;
        if (isDark) { root.classList.add('dark'); }
        root.setAttribute('data-gogo-theme', isDark ? 'dark' : 'light');
        root.setAttribute('data-gogo-color', color);
        if (menuCollapsed) { root.classList.add('gogo-menu-collapsed'); }

        function syncControls() {
            var darkNow = root.classList.contains('dark');
            var colorNow = root.getAttribute('data-gogo-color') || 'purple';
            var collapsedNow = root.classList.contains('gogo-menu-collapsed');

            document.querySelectorAll('[data-gogo-theme-toggle]').forEach(function (btn) {
                btn.setAttribute('aria-pressed', darkNow ? 'true' : 'false');
                var label = darkNow ? btn.getAttribute('data-label-light') : btn.getAttribute('data-label-dark');
                if (label) {
                    btn.setAttribute('aria-label', label);
                    btn.setAttribute('title', label);
                }
            });
            document.querySelectorAll('[data-gogo-set-mode]').forEach(function (btn) {
                btn.classList.toggle('is-active', (btn.getAttribute('data-gogo-set-mode') === 'dark') === darkNow);
            });
            document.querySelectorAll('[data-gogo-set-color]').forEach(function (btn) {
                btn.classList.toggle('is-active', btn.getAttribute('data-gogo-set-color') === colorNow);
            });
            document.querySelectorAll('[data-gogo-set-menu]').forEach(function (btn) {
                btn.classList.toggle('is-active', (btn.getAttribute('data-gogo-set-menu') === 'collapsed') === collapsedNow);
            });
        }

        function setDark(dark) {
            root.classList.toggle('dark', dark);
            root.setAttribute('data-gogo-theme', dark ? 'dark' : 'light');
            write(themeKey, dark ? 'dark' : 'light');
            syncControls();
        }

        function setColor(next) {
            if (validColors.indexOf(next) === -1) { return; }
            root.setAttribute('data-gogo-color', next);
            write(colorKey, next);
            syncControls();
        }

        function setMenuCollapsed(collapsed) {
            root.classList.toggle('gogo-menu-collapsed', collapsed);
            write(menuKey, collapsed ? 'collapsed' : 'expanded');
            syncControls();
        }

        window.gogoSetMenuCollapsed = setMenuCollapsed;

        document.addEventListener('DOMContentLoaded', syncControls);

        document.addEventListener('click', function (event) {
            var target = event.target;
            if (!target.closest) { return; }

            var modeToggle = target.closest('[data-gogo-theme-toggle]');
            if (modeToggle) {
                event.preventDefault();
                setDark(!root.classList.contains('dark'));
                return;
            }
            var modeBtn = target.closest('[data-gogo-set-mode]');
            if (modeBtn) {
                event.preventDefault();
                setDark(modeBtn.getAttribute('data-gogo-set-mode') === 'dark');
                return;
            }
            var colorBtn = target.closest('[data-gogo-set-color]');
            if (colorBtn) {
                event.preventDefault();
                setColor(colorBtn.getAttribute('data-gogo-set-color'));
                return;
            }
            var menuBtn = target.closest('[data-gogo-set-menu]');
            if (menuBtn) {
                event.preventDefault();
                setMenuCollapsed(menuBtn.getAttribute('data-gogo-set-menu') === 'collapsed');
                return;
            }
            var configToggle = target.closest('[data-gogo-config-toggle]');
            if (configToggle) {
                event.preventDefault();
                var panel = document.getElementById('gogoConfigPanel');
                if (panel) {
                    panel.classList.toggle('is-open');
                    configToggle.setAttribute('aria-expanded', panel.classList.contains('is-open') ? 'true' : 'false');
                }
                return;
            }
            var configPanel = document.getElementById('gogoConfigPanel');
            if (configPanel && configPanel.classList.contains('is-open') && !target.closest('#gogoConfigPanel')) {
                configPanel.classList.remove('is-open');
                var toggle = document.querySelector('[data-gogo-config-toggle]');
                if (toggle) { toggle.setAttribute('aria-expanded', 'false'); }
            }
        });
    })();
</script>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script>
<script src="https://code.jquery.com/ui/1.14.0/jquery-ui.min.js" integrity="sha256-Fb0zP4jE3JHqu+IBB9YktLcSjI1Zc6J2b6gTjB0LpoM=" crossorigin="anonymous"></script>
<script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-ka7Sk0Gln4gmtz2MlQnikT1wXgYsOg+OMhuP+IlRH9sENBO0LRn5q+8nbTov4+1p" crossorigin="anonymous"></script>
<script defer src="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.2.0/jquery.magnific-popup.min.js" integrity="sha384-wVVS8+k4lj6Fb6yKFyaouEHfcfn8gNPYczmlw/HomGeeIMUb3Jt2JmTpXVmOxRI+" crossorigin="anonymous"></script>

<?php
foreach($assets_js as $js) { ?>
    <script defer src="<?php echo HtmlUtils::url(UrlUtils::withTemplateAssetVersion($js)); ?>"></script>
    <?php
} ?>

<?php // The words of the libraries (the photo viewer), in the language of the administration: read by utils.js. ?>
<script type="application/json" id="admin-texts"><?php echo json_encode([
    'close' => (string) ($adminContext->texts['CLOSE'] ?? ''),
    'loading' => (string) ($adminContext->texts['LOADING'] ?? ''),
    'loadError' => (string) ($adminContext->texts['LOAD_ERROR'] ?? ''),
    'prev' => (string) ($adminContext->texts['PREVIOUS'] ?? ''),
    'next' => (string) ($adminContext->texts['NEXT'] ?? '')
], $jsonFlags); ?></script>
<script type="application/json" id="admin-messages-data"><?php echo json_encode($adminMessages, $jsonFlags); ?></script>
<script defer src="<?php echo HtmlUtils::url(DOCBASE . PMS_ADMIN_FOLDER . '/assets/js/utils.js'); ?>"></script>
<script defer src="<?php echo HtmlUtils::url(DOCBASE . PMS_ADMIN_FOLDER . '/assets/js/gogo-calendars.js?v=' . (int) @filemtime(SYSBASE . PMS_ADMIN_FOLDER . '/assets/js/gogo-calendars.js')); ?>"></script>
<script defer src="<?php echo HtmlUtils::url(DOCBASE . PMS_ADMIN_FOLDER . '/assets/js/gogo-time-picker.js?v=' . (int) @filemtime(SYSBASE . PMS_ADMIN_FOLDER . '/assets/js/gogo-time-picker.js')); ?>"></script>
<script defer src="<?php echo HtmlUtils::url(DOCBASE . PMS_ADMIN_FOLDER . '/assets/js/gogo-confirm.js?v=' . (int) @filemtime(SYSBASE . PMS_ADMIN_FOLDER . '/assets/js/gogo-confirm.js')); ?>"></script>
<script defer src="<?php echo HtmlUtils::url(DOCBASE . PMS_ADMIN_FOLDER . '/assets/js/no-load-save.js?v=' . (int) @filemtime(SYSBASE . PMS_ADMIN_FOLDER . '/assets/js/no-load-save.js')); ?>"></script>
<script defer src="<?php echo HtmlUtils::url(DOCBASE . PMS_ADMIN_FOLDER . '/assets/js/gogo-form-tabs.js?v=' . (int) @filemtime(SYSBASE . PMS_ADMIN_FOLDER . '/assets/js/gogo-form-tabs.js')); ?>"></script>
<script defer src="<?php echo HtmlUtils::url(DOCBASE . PMS_ADMIN_FOLDER . '/assets/js/gogo-dual-select.js?v=' . (int) @filemtime(SYSBASE . PMS_ADMIN_FOLDER . '/assets/js/gogo-dual-select.js')); ?>"></script>
<script defer src="<?php echo HtmlUtils::url(DOCBASE . PMS_ADMIN_FOLDER . '/assets/js/gogo-select.js?v=' . (int) @filemtime(SYSBASE . PMS_ADMIN_FOLDER . '/assets/js/gogo-select.js')); ?>"></script>
<script defer src="<?php echo HtmlUtils::url(UrlUtils::withTemplateAssetVersion(DOCBASE . 'common/js/utils.min.js')); ?>"></script>

<script>
    $(function(){

        const messages = <?php echo json_encode($adminMessages, $jsonFlags); ?>;
        const showMessages = function (selector, values) {
            if (!Array.isArray(values) || values.length === 0) {
                return;
            }
            const alert = $(selector);
            if (!alert.length) {
                return;
            }
            alert.empty()
                .text(values.join('\n'))
                .css('white-space', 'pre-line')
                .append($('<button>', {
                    type: 'button',
                    class: 'btn-close',
                    'data-bs-dismiss': 'alert',
                    'aria-label': <?php echo json_encode((string) ($adminContext->texts['CLOSE'] ?? ''), $jsonFlags); ?>
                }))
                .show();
        };
        showMessages('.alert-container .alert-danger', messages.error);
        showMessages('.alert-container .alert-success', messages.success);
        showMessages('.alert-container .alert-warning, .alert-container .alert-info', messages.notice);
        
        
        $('select[data-filter]').each(function(){
            var target = $(this);
            var currval = $(this).val();
            var curropt = target.find('option').filter(function () {
                return $(this).val() === currval;
            });
            const moduleName = <?php echo json_encode(defined('MODULE') ? MODULE : '', $jsonFlags); ?>;
            const fieldName = target.attr('data-filter');
            var input = $('select').filter(function () {
                const name = $(this).attr('name') || '';
                return name === fieldName || (moduleName !== '' && name.indexOf(moduleName + '_' + fieldName) === 0);
            });
            input.on('change', function(){
                var val = $(this).val();
                target.find('option').filter(function () {
                    return $(this).val() !== '';
                }).hide().prop('selected', false);
                target.find('option').filter(function () {
                    return $(this).attr('rel') === val;
                }).show();
                if(curropt.attr('rel') == val) curropt.prop('selected', true);
            });
            input.trigger('change');
        });
    })
</script>
<?php DevCarl\Common\Core\Extensions\Hooks::dispatch('admin.head', $adminContext); ?>
<?php if(!isset($headModulePath)) echo '</head>';
