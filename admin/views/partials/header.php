<?php

use DevCarl\Common\Utils\HtmlUtils;

debug_backtrace() || die ("Direct access not permitted");

// Build GogoTemplate-style two-pane navigation groups dynamically from $adminContext->menu.
$_gogoRailGroups = [];
$_gogoHeadingIcons = [
    'bookings' => 'calendar-check',
    'catalogue' => 'hotel',
    'catalog' => 'hotel',
    'property' => 'hotel',
    'pricing' => 'tags',
    'extras' => 'sparkles',
    'tools' => 'wrench',
    'content' => 'layer-group',
];

$_gogoActiveGroupId = $view === 'dashboard' ? 'overview' : '';

foreach ($adminContext->menu as $_gogoMenuSection) {
    $_gogoSectionId = (string) ($_gogoMenuSection['id'] ?? 'core');
    $_gogoSectionTitle = (string) ($_gogoMenuSection['title'] ?? 'Modules');
    $_gogoSectionIcon = (string) ($_gogoMenuSection['icon'] ?? 'layer-group');
    $_gogoMenuItems = is_array($_gogoMenuSection['items'] ?? null) ? $_gogoMenuSection['items'] : [];

    // Check whether this section contains sub-headings (e.g. PH Hotelier groups).
    $_gogoHasHeadings = false;
    foreach ($_gogoMenuItems as $_gogoEntry) {
        if (is_array($_gogoEntry) && isset($_gogoEntry['heading'])) {
            $_gogoHasHeadings = true;
            break;
        }
    }

    if (!$_gogoHasHeadings) {
        $_gogoGroupItems = [];
        $_gogoGroupActive = false;
        foreach ($_gogoMenuItems as $_gogoMenuItem) {
            if (!is_object($_gogoMenuItem)) {
                continue;
            }
            $_gogoIsActive = ($adminContext->currModule !== null && $adminContext->currModule === $_gogoMenuItem)
                || (strpos((string) ($_gogoMenuItem->classname ?? ''), 'active') !== false);
            if ($_gogoIsActive) {
                $_gogoGroupActive = true;
            }
            $_gogoGroupItems[] = [
                'href' => 'module=' . rawurlencode($_gogoMenuItem->name) . '&amp;view=list',
                'icon' => (string) $_gogoMenuItem->icon,
                'label' => (string) $_gogoMenuItem->title,
                'active' => $_gogoIsActive,
                'class' => (string) ($_gogoMenuItem->classname ?? ''),
            ];
        }
        if ($_gogoGroupItems !== []) {
            $_gogoGid = $_gogoSectionId === 'core' ? 'content' : preg_replace('/[^a-z0-9_-]/i', '-', strtolower($_gogoSectionId));
            $_gogoShortMap = [
                'core' => 'Content',
                'communication' => 'Inbox',
                'configuration' => 'Config',
                'catalogue' => 'Catalogue',
            ];
            $_gogoShortLabel = $_gogoShortMap[strtolower($_gogoSectionId)] ?? $_gogoShortMap[strtolower($_gogoSectionTitle)] ?? $_gogoSectionTitle;
            $_gogoRailGroups[] = [
                'id' => $_gogoGid,
                'label' => $_gogoShortLabel,
                'title' => $_gogoSectionTitle,
                'icon' => $_gogoSectionId === 'core' ? 'layer-group' : $_gogoSectionIcon,
                'items' => $_gogoGroupItems,
                'active' => $_gogoGroupActive,
            ];
            if ($_gogoGroupActive) {
                $_gogoActiveGroupId = $_gogoGid;
            }
        }
        continue;
    }

    // Split sections with headings (Bookings, Catalogue, Pricing, Extras, Tools) into crisp rail tabs.
    $_gogoCurrentGroup = null;
    foreach ($_gogoMenuItems as $_gogoEntry) {
        if (is_array($_gogoEntry) && isset($_gogoEntry['heading'])) {
            if ($_gogoCurrentGroup !== null && $_gogoCurrentGroup['items'] !== []) {
                $_gogoRailGroups[] = $_gogoCurrentGroup;
                if ($_gogoCurrentGroup['active']) {
                    $_gogoActiveGroupId = $_gogoCurrentGroup['id'];
                }
            }
            $_gogoHeadingLabel = trim((string) $_gogoEntry['heading']);
            $_gogoHeadingShort = [
                'communication' => 'Inbox',
                'configuration' => 'Config',
            ][strtolower($_gogoHeadingLabel)] ?? $_gogoHeadingLabel;
            $_gogoSlug = trim(preg_replace('/[^a-z0-9]+/i', '-', strtolower($_gogoHeadingLabel)), '-');
            $_gogoGid = $_gogoSectionId . '-' . ($_gogoSlug !== '' ? $_gogoSlug : 'group');
            $_gogoIcon = $_gogoHeadingIcons[strtolower($_gogoHeadingLabel)] ?? $_gogoSectionIcon;
            $_gogoCurrentGroup = [
                'id' => $_gogoGid,
                'label' => $_gogoHeadingShort,
                'title' => $_gogoHeadingLabel,
                'icon' => $_gogoIcon,
                'items' => [],
                'active' => false,
            ];
            continue;
        }
        if (!is_object($_gogoEntry)) {
            continue;
        }
        if ($_gogoCurrentGroup === null) {
            $_gogoCurrentGroup = [
                'id' => $_gogoSectionId,
                'label' => $_gogoSectionTitle,
                'title' => $_gogoSectionTitle,
                'icon' => $_gogoSectionIcon,
                'items' => [],
                'active' => false,
            ];
        }
        $_gogoIsActive = ($adminContext->currModule !== null && $adminContext->currModule === $_gogoEntry)
            || (strpos((string) ($_gogoEntry->classname ?? ''), 'active') !== false);
        if ($_gogoIsActive) {
            $_gogoCurrentGroup['active'] = true;
        }
        $_gogoIsHkBooking = (($_SESSION['user']['type'] ?? '') === 'housekeeping' && (string) $_gogoEntry->name === 'booking');
        $_gogoCurrentGroup['items'][] = [
            'href' => $_gogoIsHkBooking ? 'module=booking&amp;view=housekeeping' : ('module=' . rawurlencode($_gogoEntry->name) . '&amp;view=list'),
            'icon' => $_gogoIsHkBooking ? 'broom' : (string) $_gogoEntry->icon,
            'label' => $_gogoIsHkBooking ? 'Housekeeping' : (string) $_gogoEntry->title,
            'active' => $_gogoIsActive,
            'class' => (string) ($_gogoEntry->classname ?? ''),
        ];
    }
    if ($_gogoCurrentGroup !== null && $_gogoCurrentGroup['items'] !== []) {
        $_gogoRailGroups[] = $_gogoCurrentGroup;
        if ($_gogoCurrentGroup['active']) {
            $_gogoActiveGroupId = $_gogoCurrentGroup['id'];
        }
    }
}

// Add System group (Trash, Extensions, Settings, Diagnostic) keeping all existing permission checks.
$_gogoTrashVisible = false;
foreach ($adminContext->modules as $_gogoTrashModule) {
    if (
        !in_array($_gogoTrashModule->name, ['media', 'lang'], true)
        && $adminContext->can($_gogoTrashModule->name, 'delete')
    ) {
        $_gogoTrashVisible = true;
        break;
    }
}

$_gogoSystemItems = [];
$_gogoSystemActive = false;
if ($_gogoTrashVisible) {
    $_gogoIsAct = ($view == 'trash');
    if ($_gogoIsAct) { $_gogoSystemActive = true; }
    $_gogoSystemItems[] = [
        'href' => DOCBASE . PMS_ADMIN_FOLDER . '/module=trash',
        'icon' => 'trash-alt',
        'label' => (string) ($adminContext->texts['TRASH'] ?? 'Trash'),
        'active' => $_gogoIsAct,
        'class' => $_gogoIsAct ? 'active' : '',
    ];
}
if ($_SESSION['user']['type'] == 'administrator') {
    $_gogoSysLinks = [
        ['view' => 'extensions', 'module' => 'extensions', 'icon' => 'puzzle-piece', 'label' => (string) ($adminContext->texts['EXTENSIONS'] ?? 'Extensions')],
        ['view' => 'settings', 'module' => 'settings', 'icon' => 'cog', 'label' => (string) ($adminContext->texts['SETTINGS'] ?? 'Settings')],
        ['view' => 'diagnostic', 'module' => 'diagnostic', 'icon' => 'stethoscope', 'label' => (string) ($adminContext->texts['DIAGNOSTIC'] ?? 'Diagnostic')],
    ];
    if (!\DevCarl\Common\Services\DemoMode::isDemoUser()) {
        $_gogoSysLinks[] = ['view' => 'demo', 'module' => 'demo', 'icon' => 'flask', 'label' => 'Demo Mode'];
    }
    foreach ($_gogoSysLinks as $_gogoSys) {
        $_gogoIsAct = ($view == $_gogoSys['view']);
        if ($_gogoIsAct) { $_gogoSystemActive = true; }
        $_gogoSystemItems[] = [
            'href' => DOCBASE . PMS_ADMIN_FOLDER . '/module=' . $_gogoSys['module'],
            'icon' => $_gogoSys['icon'],
            'label' => $_gogoSys['label'],
            'active' => $_gogoIsAct,
            'class' => $_gogoIsAct ? 'active' : '',
        ];
    }
}
if ($_gogoSystemItems !== []) {
    $_gogoRailGroups[] = [
        'id' => 'system',
        'label' => 'Admin',
        'title' => 'Administration',
        'icon' => 'cog',
        'items' => $_gogoSystemItems,
        'active' => $_gogoSystemActive,
    ];
    if ($_gogoSystemActive) {
        $_gogoActiveGroupId = 'system';
    }
}

// Order admin rail groups intuitively for hotel operations (preserving relative order for extras/extensions).
$_gogoGroupPriority = [
    'bookings' => 10,
    'catalogue' => 20,
    'catalog' => 20,
    'property' => 20,
    'venues' => 25,
    'pricing' => 30,
    'extras' => 40,
    'inbox' => 60,
    'communication' => 60,
    'content' => 70,
    'core' => 70,
    'config' => 80,
    'configuration' => 80,
    'tools' => 85,
    'admin' => 90,
    'system' => 90,
];
foreach ($_gogoRailGroups as $_gogoIdx => &$_gogoGroupRef) {
    $_gogoLabelKey = strtolower(trim((string) ($_gogoGroupRef['label'] ?? '')));
    $_gogoTitleKey = strtolower(trim((string) ($_gogoGroupRef['title'] ?? '')));
    $_gogoIdKey = strtolower(trim((string) ($_gogoGroupRef['id'] ?? '')));
    $_gogoGroupRef['_order'] = $_gogoGroupPriority[$_gogoLabelKey]
        ?? $_gogoGroupPriority[$_gogoTitleKey]
        ?? $_gogoGroupPriority[$_gogoIdKey]
        ?? 50;
    $_gogoGroupRef['_orig'] = $_gogoIdx;
}
unset($_gogoGroupRef);
usort($_gogoRailGroups, static function (array $a, array $b): int {
    return ($a['_order'] <=> $b['_order']) ?: ($a['_orig'] <=> $b['_orig']);
});

// Default drawer group when on Dashboard so the panel feels inviting and populated.
$_gogoInitialDrawerId = ($_gogoActiveGroupId !== '' && $_gogoActiveGroupId !== 'overview')
    ? $_gogoActiveGroupId
    : ($_gogoRailGroups[0]['id'] ?? '');
?>

<body class="d-flex flex-column gogo-shell">
<?php require __DIR__ . '/preloader.php'; ?>
<div class="gogo-sidebar-backdrop" data-gogo-mobile-close aria-hidden="true"></div>
<main class="flex-fill">
<header class="navbar gogo-navbar sticky-top flex-md-nowrap p-0 shadow">
    <div class="d-flex align-items-center gogo-navbar-left">
        <button class="gogo-mobile-menu-btn d-md-none" type="button" data-gogo-mobile-toggle aria-controls="sidebarMenu" aria-expanded="false" aria-label="<?php echo HtmlUtils::escape($adminContext->texts['MENU_TOGGLE'] ?? 'Toggle menu'); ?>">
            <i class="fa-light fa-fw fa-bars" aria-hidden="true"></i>
        </button>
        <a class="navbar-brand gogo-navbar-brand me-0 px-3" href="<?php echo DOCBASE . PMS_ADMIN_FOLDER; ?>/" aria-label="<?php echo HtmlUtils::escape(PMS_SITE_TITLE); ?>">
            <img src="<?php echo HtmlUtils::url(DOCBASE . PMS_ADMIN_FOLDER . '/assets/images/logo-admin.png?v=' . (int) @filemtime(SYSBASE . PMS_ADMIN_FOLDER . '/assets/images/logo-admin.png')); ?>" alt="<?php echo HtmlUtils::escape(PMS_SITE_TITLE); ?>" class="gogo-navbar-logo">
        </a>
    </div>
    <div class="navbar-nav ms-auto position-relative">
        <div class="nav-item text-nowrap text-end">
            <div class="hidden-xs" id="info-header">
                <button type="button" class="gogo-theme-toggle" data-gogo-config-toggle aria-expanded="false" aria-controls="gogoConfigPanel" aria-label="Theme &amp; layout settings" title="Theme &amp; layout settings">
                    <i class="fa-light fa-fw fa-sliders" aria-hidden="true"></i>
                </button>
                <button type="button" class="gogo-theme-toggle" data-gogo-theme-toggle aria-pressed="false" aria-label="Switch to dark mode" title="Switch to dark mode" data-label-dark="Switch to dark mode" data-label-light="Switch to light mode">
                    <i class="fa-light fa-fw fa-moon gogo-icon-moon" aria-hidden="true"></i>
                    <i class="fa-light fa-fw fa-sun gogo-icon-sun" aria-hidden="true"></i>
                </button>
                <a class="me-1" href="<?php echo DOCBASE; ?>" target="_blank" rel="noopener" title="<?php echo HtmlUtils::escape($adminContext->texts['PREVIEW']); ?>"><i class="fa-light fa-fw fa-eye"></i><span class="d-none d-sm-inline"> <?php echo HtmlUtils::escape($adminContext->texts['PREVIEW']); ?></span></a>
                <span class="d-none d-md-inline-block"><?php echo HtmlUtils::escape($adminContext->texts['CONNECTED_AS']); ?> </span><a href="module=settings#profile"><i class="fa-light fa-fw fa-user"></i> <b><?php echo HtmlUtils::escape($_SESSION['user']['login']); ?></b> <span class="d-none d-lg-inline">(<?php echo HtmlUtils::escape($adminContext->roleLabel($_SESSION['user']['type'])); ?>)</span></a>
                <form class="d-inline" method="post" action="module=login&amp;action=logout">
                    <input type="hidden" name="csrf_token" value="<?php echo HtmlUtils::escape($csrf_token); ?>">
                    <button class="btn btn-link nav-link d-inline p-0" type="submit"><i class="fa-light fa-fw fa-power-off"></i> <span class="d-none d-sm-inline"><?php echo HtmlUtils::escape($adminContext->texts['LOG_OUT']); ?></span></button>
                </form>
            </div>
        </div>

        <!-- GogoTemplate Live Configuration Panel -->
        <div id="gogoConfigPanel" class="gogo-config-panel" role="dialog" aria-label="Theme and layout settings">
            <div class="gogo-config-title">Gogo Theme Config</div>
            <div class="gogo-config-section">
                <div class="gogo-config-label">Color Preset</div>
                <div class="gogo-color-grid">
                    <button type="button" class="gogo-color-swatch gogo-color-swatch--purple" data-gogo-set-color="purple" title="Purple"><span></span>Purple</button>
                    <button type="button" class="gogo-color-swatch gogo-color-swatch--blue" data-gogo-set-color="blue" title="Blue"><span></span>Blue</button>
                    <button type="button" class="gogo-color-swatch gogo-color-swatch--green" data-gogo-set-color="green" title="Green"><span></span>Green</button>
                    <button type="button" class="gogo-color-swatch gogo-color-swatch--orange" data-gogo-set-color="orange" title="Orange"><span></span>Orange</button>
                </div>
            </div>
            <div class="gogo-config-section">
                <div class="gogo-config-label">Mode</div>
                <div class="gogo-seg-group">
                    <button type="button" class="gogo-seg-btn" data-gogo-set-mode="light"><i class="fa-light fa-fw fa-sun"></i> Light</button>
                    <button type="button" class="gogo-seg-btn" data-gogo-set-mode="dark"><i class="fa-light fa-fw fa-moon"></i> Dark</button>
                </div>
            </div>
            <div class="gogo-config-section mb-0">
                <div class="gogo-config-label">Navigation</div>
                <div class="gogo-seg-group">
                    <button type="button" class="gogo-seg-btn" data-gogo-set-menu="expanded">Rail + Panel</button>
                    <button type="button" class="gogo-seg-btn" data-gogo-set-menu="collapsed">Rail Only</button>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- GogoTemplate Two-Pane Navigation: Icon Rail + Slide-out Submenu Panel -->
<nav id="sidebarMenu" class="gogo-nav" aria-label="Main navigation">
    <div class="gogo-rail admin-scroll">
        <a class="gogo-rail-item<?php if ($view == 'dashboard') echo ' is-active'; ?>" href="<?php echo DOCBASE . PMS_ADMIN_FOLDER; ?>/" data-gogo-rail="overview" title="<?php echo HtmlUtils::escape($adminContext->texts['DASHBOARD'] ?? 'Overview'); ?>">
            <span class="gogo-rail-icon" aria-hidden="true"><i class="fa-light fa-fw fa-gauge"></i></span>
            <span class="gogo-rail-label"><?php echo HtmlUtils::escape($adminContext->texts['DASHBOARD'] ?? 'Overview'); ?></span>
        </a>
        <?php foreach ($_gogoRailGroups as $_gogoGroup): ?>
            <button
                type="button"
                class="gogo-rail-item<?php if ($_gogoGroup['active'] || $_gogoInitialDrawerId === $_gogoGroup['id']) echo ' is-current'; ?><?php if ($_gogoGroup['active']) echo ' is-active'; ?>"
                data-gogo-rail-target="<?php echo HtmlUtils::escape($_gogoGroup['id']); ?>"
                aria-controls="gogo-drawer-<?php echo HtmlUtils::escape($_gogoGroup['id']); ?>"
                aria-expanded="<?php echo $_gogoInitialDrawerId === $_gogoGroup['id'] ? 'true' : 'false'; ?>"
                title="<?php echo HtmlUtils::escape($_gogoGroup['title']); ?>"
            >
                <span class="gogo-rail-icon" aria-hidden="true"><i class="fa-light fa-fw fa-<?php echo HtmlUtils::classNames($_gogoGroup['icon']); ?>"></i></span>
                <span class="gogo-rail-label"><?php echo HtmlUtils::escape($_gogoGroup['label']); ?></span>
            </button>
        <?php endforeach; ?>
    </div>

    <div class="gogo-drawer" id="gogoDrawer">
        <div class="gogo-drawer-inner admin-scroll">
            <?php foreach ($_gogoRailGroups as $_gogoGroup): ?>
                <section
                    class="gogo-drawer-panel<?php echo $_gogoInitialDrawerId === $_gogoGroup['id'] ? ' is-open' : ''; ?>"
                    id="gogo-drawer-<?php echo HtmlUtils::escape($_gogoGroup['id']); ?>"
                    data-gogo-drawer-panel="<?php echo HtmlUtils::escape($_gogoGroup['id']); ?>"
                >
                    <div class="gogo-drawer-header">
                        <h2 class="gogo-drawer-title"><?php echo HtmlUtils::escape($_gogoGroup['title']); ?></h2>
                        <button type="button" class="gogo-drawer-close" data-gogo-drawer-close aria-label="Collapse menu" title="Collapse menu">
                            <i class="fa-light fa-fw fa-xmark" aria-hidden="true"></i>
                        </button>
                    </div>
                    <ul class="gogo-drawer-list list-unstyled mb-0">
                        <?php foreach ($_gogoGroup['items'] as $_gogoItem): ?>
                            <li>
                                <a class="gogo-drawer-link<?php echo $_gogoItem['active'] ? ' active' : ''; ?> <?php echo HtmlUtils::classNames($_gogoItem['class']); ?>" href="<?php echo $_gogoItem['href']; ?>">
                                    <i class="fa-light fa-fw fa-<?php echo HtmlUtils::classNames($_gogoItem['icon']); ?>" aria-hidden="true"></i>
                                    <span><?php echo HtmlUtils::escape($_gogoItem['label']); ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
</nav>

<script>
    (function () {
        var root = document.documentElement;
        var nav = document.getElementById('sidebarMenu');
        if (!nav) { return; }

        function showPanel(id) {
            nav.querySelectorAll('[data-gogo-drawer-panel]').forEach(function (panel) {
                panel.classList.toggle('is-open', panel.getAttribute('data-gogo-drawer-panel') === id);
            });
            nav.querySelectorAll('[data-gogo-rail-target]').forEach(function (btn) {
                var match = btn.getAttribute('data-gogo-rail-target') === id;
                btn.classList.toggle('is-current', match);
                btn.setAttribute('aria-expanded', match && !root.classList.contains('gogo-menu-collapsed') ? 'true' : 'false');
            });
            if (window.gogoSetMenuCollapsed) {
                window.gogoSetMenuCollapsed(false);
            } else {
                root.classList.remove('gogo-menu-collapsed');
            }
        }

        function collapseDrawer() {
            if (window.gogoSetMenuCollapsed) {
                window.gogoSetMenuCollapsed(true);
            } else {
                root.classList.add('gogo-menu-collapsed');
            }
            nav.querySelectorAll('[data-gogo-rail-target]').forEach(function (btn) {
                btn.setAttribute('aria-expanded', 'false');
            });
        }

        nav.querySelectorAll('[data-gogo-rail-target]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetId = btn.getAttribute('data-gogo-rail-target');
                var alreadyOpen = !root.classList.contains('gogo-menu-collapsed')
                    && document.getElementById('gogo-drawer-' + targetId)?.classList.contains('is-open');
                if (alreadyOpen && window.innerWidth >= 768) {
                    collapseDrawer();
                } else {
                    showPanel(targetId);
                }
            });
        });

        nav.querySelectorAll('[data-gogo-drawer-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (window.innerWidth < 768) {
                    root.classList.remove('gogo-mobile-nav-open');
                } else {
                    collapseDrawer();
                }
            });
        });

        document.querySelectorAll('[data-gogo-mobile-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var open = root.classList.toggle('gogo-mobile-nav-open');
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });

        document.querySelectorAll('[data-gogo-mobile-close]').forEach(function (el) {
            el.addEventListener('click', function () {
                root.classList.remove('gogo-mobile-nav-open');
                document.querySelectorAll('[data-gogo-mobile-toggle]').forEach(function (b) {
                    b.setAttribute('aria-expanded', 'false');
                });
            });
        });
    })();
</script>
<?php
unset(
    $_gogoRailGroups, $_gogoHeadingIcons, $_gogoActiveGroupId, $_gogoMenuSection,
    $_gogoSectionId, $_gogoSectionTitle, $_gogoSectionIcon, $_gogoMenuItems,
    $_gogoHasHeadings, $_gogoEntry, $_gogoGroupItems, $_gogoGroupActive,
    $_gogoMenuItem, $_gogoIsActive, $_gogoGid, $_gogoShortLabel, $_gogoShortMap,
    $_gogoCurrentGroup, $_gogoHeadingLabel, $_gogoSlug, $_gogoIcon,
    $_gogoTrashVisible, $_gogoTrashModule, $_gogoSystemItems, $_gogoSystemActive,
    $_gogoIsAct, $_gogoSys, $_gogoInitialDrawerId, $_gogoGroup, $_gogoItem
);
require __DIR__ . '/pending_updates.php';
require __DIR__ . '/demo_banner.php'; ?>
