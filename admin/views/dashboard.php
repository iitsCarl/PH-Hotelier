<?php

use DevCarl\Common\Utils\DateUtils;
use DevCarl\Common\Utils\HtmlUtils;

debug_backtrace() || die('Direct access not permitted');

$text = static function ($key, $fallback = '') use ($adminContext) {
    $value = $adminContext->texts[$key] ?? '';
    return is_string($value) && $value !== '' ? $value : $fallback;
};
$formatText = static function ($key, $fallback, array $values) use ($text) {
    $format = $text($key, $fallback);
    try {
        return vsprintf($format, $values);
    } catch (\Throwable $exception) {
        return trim($format . ' ' . implode(' ', $values));
    }
};
$absoluteTime = static function ($timestamp) {
    $timestamp = max(0, (int) $timestamp);
    return $timestamp > 0
        ? DateUtils::strftime(PMS_DATE_FORMAT . ' ' . PMS_TIME_FORMAT, $timestamp, true)
        : '';
};

$e = static fn($v): string => HtmlUtils::escape((string) $v);

$modules = is_array($modulesData ?? null) ? $modulesData : [];
$activity = is_array($recentActivity ?? null) ? $recentActivity : [];
$editorialDrafts = is_array($drafts ?? null) ? $drafts : [];
$messages = is_array($recentMessages ?? null) ? $recentMessages : [];
$showMessages = !empty($messagesVisible);
$hd = is_array($hotelDashboard ?? null) ? $hotelDashboard : null;

$userDisplayName = trim((string) ($_SESSION['user']['firstname'] ?? ''));
if ($userDisplayName === '') {
    $userDisplayName = trim((string) ($_SESSION['user']['login'] ?? 'Admin'));
}
$roleLabel = (string) $adminContext->roleLabel($_SESSION['user']['type'] ?? '');

$moduleThemes = [
    'page' => 'page',
    'article' => 'article',
    'slide' => 'slide',
    'widget' => 'widget',
    'menu' => 'menu',
    'media' => 'media',
    'comment' => 'comment',
    'message' => 'message'
];

$hdFmtMoney = static function (float $amount, string $currency): string {
    return $currency . number_format($amount, $amount >= 1000 ? 0 : 2);
};
$hdInitials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $out .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $out !== '' ? $out : 'G';
};
$hdStatusBadge = static function (string $status, string $stage = ''): array {
    if ($stage === 'checked_in') {
        return ['Checked in', 'hd-pill--info'];
    }
    if ($stage === 'checked_out') {
        return ['Checked out', 'hd-pill--muted'];
    }
    switch ($status) {
        case 'confirmed':
            return ['Confirmed', 'hd-pill--ok'];
        case 'pending':
            return ['Pending', 'hd-pill--warn'];
        case 'awaiting_payment':
            return ['Awaiting payment', 'hd-pill--info'];
        case 'cancelled':
            return ['Cancelled', 'hd-pill--bad'];
        default:
            return [ucfirst($status ?: 'Unknown'), 'hd-pill--muted'];
    }
};
$hdSpark = static function (array $series, string $color): string {
    $max = max(1, max($series ?: [0]));
    $html = '<div class="hd-spark" aria-hidden="true">';
    foreach ($series as $val) {
        $pct = max(14, (int) round(($val / $max) * 100));
        $html .= '<span style="height:' . $pct . '%;background:' . $color . ';"></span>';
    }
    return $html . '</div>';
};
$hdRadial = static function (int $pct, string $stroke): string {
    $pct = max(0, min(100, $pct));
    $r = 30;
    $circ = 2 * M_PI * $r;
    $offset = $circ * (1 - ($pct / 100));
    return '<div class="hd-radial-ring">'
        . '<svg viewBox="0 0 74 74" width="74" height="74" style="transform:rotate(-90deg);">'
        . '<circle cx="37" cy="37" r="' . $r . '" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="6"/>'
        . '<circle cx="37" cy="37" r="' . $r . '" fill="none" stroke="' . $stroke . '" stroke-width="6" stroke-linecap="round"'
        . ' stroke-dasharray="' . round($circ, 2) . '" stroke-dashoffset="' . round($offset, 2) . '"/>'
        . '</svg>'
        . '<span>' . $pct . '%</span>'
        . '</div>';
};
?>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5<?php echo $hd !== null ? ' pt-4 hd-shell' : ''; ?>">

            <?php if ($hd === null): ?>
                <?php
                $contentHeaderTitle = $text('DASHBOARD', 'Dashboard');
                $contentHeaderIcon = 'gauge';
                require __DIR__ . '/partials/content_header.php';
                ?>
            <?php endif; ?>

            <div class="alert-container">
                <div class="alert alert-success alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-warning alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-danger alert-dismissible fade show" role="alert"></div>
            </div>

            <?php if ($hd !== null):
                $k = $hd['kpis'];
                $cur = $hd['currency'];
                $year = (int) $hd['year'];
                $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                $barMax = 1;
                for ($m = 1; $m <= 12; $m++) {
                    $sum = (int) ($hd['monthly']['confirmed'][$m] + $hd['monthly']['pending'][$m] + $hd['monthly']['cancelled'][$m]);
                    if ($sum > $barMax) {
                        $barMax = $sum;
                    }
                }
                $slides = $hd['slides'];
                $channels = $hd['channels'];
                $channelTotal = (int) $hd['channelTotal'];
                $hk = $hd['hkCounts'];
            ?>
                <!-- ROW 1: Welcome Hero + Featured Live Highlights -->
                <div class="row g-3 g-lg-4 mb-4">
                    <div class="col-12 col-xl-8">
                        <section class="hd-hero h-100">
                            <div class="hd-hero__content">
                                <span class="hd-hero__eyebrow">
                                    <i class="fa-light fa-hotel" aria-hidden="true"></i>
                                    <?php echo $e($roleLabel !== '' ? $roleLabel : 'Operations'); ?> &middot; <?php echo $e(date('D, M j, Y', strtotime($hd['today'] . ' 12:00:00'))); ?>
                                </span>
                                <h1 class="hd-hero__title">Welcome back, <?php echo $e($userDisplayName); ?></h1>
                                <p class="hd-hero__sub">
                                    <?php echo (int) $k['arrivalsCount']; ?> arrival<?php echo $k['arrivalsCount'] === 1 ? '' : 's'; ?>,
                                    <?php echo (int) $k['departuresCount']; ?> departure<?php echo $k['departuresCount'] === 1 ? '' : 's'; ?>, and
                                    <?php echo (int) $k['inHouseCount']; ?> in-house stay<?php echo $k['inHouseCount'] === 1 ? '' : 's'; ?>
                                    across <?php echo (int) $hd['totalUnits']; ?> room units.
                                </p>
                                <div class="hd-hero__actions">
                                    <?php if ($hd['canFrontDesk']): ?>
                                        <a href="module=booking&amp;view=frontdesk" class="hd-btn-emerald">
                                            <i class="fa-light fa-bell" aria-hidden="true"></i> Open Front Desk
                                        </a>
                                    <?php elseif ($hd['canBookings']): ?>
                                        <a href="module=booking&amp;view=list" class="hd-btn-emerald">
                                            <i class="fa-light fa-calendar-check" aria-hidden="true"></i> View Bookings
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($hd['canPlanning']): ?>
                                        <a href="module=booking&amp;view=planning" class="hd-btn-ghost">
                                            <i class="fa-light fa-calendar-days" aria-hidden="true"></i> Planning Grid
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="hd-hero__visual" aria-hidden="true">
                                <div class="hd-hero__orb">
                                    <div class="hd-hero__orb-val"><?php echo (int) $k['occTodayPct']; ?>%</div>
                                    <div class="hd-hero__orb-label">Occupied Today</div>
                                </div>
                            </div>
                        </section>
                    </div>

                    <div class="col-12 col-xl-4">
                        <section class="hd-feature h-100" id="hd-feature-slider" aria-label="Live highlights">
                            <svg class="hd-feature__wave" viewBox="0 0 400 220" preserveAspectRatio="none" aria-hidden="true">
                                <path d="M0,160 C80,100 160,210 250,140 C320,90 360,120 400,85 L400,220 L0,220 Z" fill="rgba(0,167,111,0.22)"/>
                                <path d="M0,185 C95,130 185,205 280,150 C340,115 375,135 400,110 L400,220 L0,220 Z" fill="rgba(255,171,0,0.16)"/>
                                <path d="M0,145 C110,95 190,175 300,120 C350,95 380,105 400,72" fill="none" stroke="rgba(91,228,155,0.45)" stroke-width="2"/>
                            </svg>
                            <div class="hd-feature__top">
                                <div class="hd-feature__dots" role="tablist">
                                    <?php foreach ($slides as $idx => $s): ?>
                                        <button type="button" class="hd-feature__dot<?php echo $idx === 0 ? ' is-active' : ''; ?>" data-hd-dot="<?php echo $idx; ?>" aria-label="Slide <?php echo $idx + 1; ?>"></button>
                                    <?php endforeach; ?>
                                </div>
                                <div class="hd-feature__nav">
                                    <button type="button" data-hd-prev aria-label="Previous highlight"><i class="fa-light fa-chevron-left"></i></button>
                                    <button type="button" data-hd-next aria-label="Next highlight"><i class="fa-light fa-chevron-right"></i></button>
                                </div>
                            </div>
                            <div>
                                <?php foreach ($slides as $idx => $s): ?>
                                    <div class="hd-feature__slide<?php echo $idx === 0 ? ' is-active' : ''; ?>" data-hd-slide="<?php echo $idx; ?>">
                                        <div class="hd-feature__eyebrow"><?php echo $e($s['eyebrow']); ?></div>
                                        <h2 class="hd-feature__title"><?php echo $e($s['title']); ?></h2>
                                        <p class="hd-feature__body"><?php echo $e($s['body']); ?></p>
                                        <a href="<?php echo $e($s['href']); ?>" class="hd-feature__link">
                                            <?php echo $e($s['cta']); ?> <i class="fa-light fa-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    </div>
                </div>

                <!-- ROW 2: 3 KPI Cards with Mini Sparklines -->
                <div class="row g-3 g-lg-4 mb-4">
                    <?php if ($hd['canReports']):
                        $kpiItems = [
                            [
                                'label' => 'Revenue (last 30 days)',
                                'value' => $hdFmtMoney($k['curRevenue'], $cur),
                                'delta' => $k['revDelta'],
                                'note' => 'vs prev 30 days',
                                'spark' => $k['revSpark'],
                                'color' => '#00a76f',
                            ],
                            [
                                'label' => 'Bookings (last 30 days)',
                                'value' => number_format((int) $k['curBookings']),
                                'delta' => $k['bkDelta'],
                                'note' => 'vs prev 30 days',
                                'spark' => $k['bkSpark'],
                                'color' => '#00b8d9',
                            ],
                            [
                                'label' => 'Occupancy (last 30 days)',
                                'value' => number_format((float) $k['occ30Pct'], 1) . '%',
                                'delta' => $k['occDelta'],
                                'note' => 'pts vs prev 30 days',
                                'spark' => $k['occSpark'],
                                'color' => '#ff5630',
                            ],
                        ];
                    else:
                        $kpiItems = [
                            [
                                'label' => 'Arrivals today',
                                'value' => number_format((int) $k['arrivalsCount']),
                                'delta' => null,
                                'note' => (int) $k['checkedInToday'] . ' already checked in',
                                'spark' => $k['bkSpark'],
                                'color' => '#00a76f',
                            ],
                            [
                                'label' => 'In-house rooms',
                                'value' => number_format((int) $k['occupiedToday']),
                                'delta' => null,
                                'note' => 'of ' . (int) $hd['totalUnits'] . ' total units',
                                'spark' => $k['occSpark'],
                                'color' => '#00b8d9',
                            ],
                            [
                                'label' => 'Departures today',
                                'value' => number_format((int) $k['departuresCount']),
                                'delta' => null,
                                'note' => (int) $hk['dirty'] . ' rooms need cleaning',
                                'spark' => [max(1, $hk['clean']), max(1, $hk['inspected']), max(1, $hk['dirty']), max(1, $hk['out_of_order']), max(1, $k['arrivalsCount']), max(1, $k['departuresCount']), max(1, $k['inHouseCount']), max(1, $hd['totalUnits'])],
                                'color' => '#ffab00',
                            ],
                        ];
                    endif; ?>
                    <?php foreach ($kpiItems as $item): ?>
                        <div class="col-12 col-md-4">
                            <div class="hd-card hd-kpi">
                                <div class="min-w-0">
                                    <div class="hd-kpi__label"><?php echo $e($item['label']); ?></div>
                                    <div class="hd-kpi__value"><?php echo $e($item['value']); ?></div>
                                    <div class="hd-kpi__trend">
                                        <?php if ($item['delta'] !== null):
                                            $d = (float) $item['delta'];
                                            $cls = $d > 0 ? 'is-up' : ($d < 0 ? 'is-down' : 'is-flat');
                                            $sign = $d > 0 ? '+' : '';
                                            $icon = $d >= 0 ? 'fa-chart-line' : 'fa-circle-exclamation';
                                        ?>
                                            <span class="hd-trend-pill <?php echo $cls; ?>">
                                                <i class="fa-light <?php echo $icon; ?>" aria-hidden="true"></i>
                                                <?php echo $sign . number_format($d, 1); ?>%
                                            </span>
                                        <?php endif; ?>
                                        <span><?php echo $e($item['note']); ?></span>
                                    </div>
                                </div>
                                <?php echo $hdSpark($item['spark'], $item['color']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- ROW 3: Booking Channels Donut + Monthly Reservations Stacked Bar -->
                <div class="row g-3 g-lg-4 mb-4">
                    <div class="col-12 col-xl-4">
                        <section class="hd-card hd-panel">
                            <div class="hd-panel__head">
                                <div>
                                    <h2 class="hd-panel__title">Booking channels</h2>
                                    <p class="hd-panel__sub">Active reservations by source</p>
                                </div>
                            </div>
                            <div class="hd-donut-wrap">
                                <?php
                                $r = 76;
                                $circ = 2 * M_PI * $r;
                                $dashStart = 0.0;
                                ?>
                                <svg viewBox="0 0 210 210" width="210" height="210" style="transform:rotate(-90deg);">
                                    <circle cx="105" cy="105" r="<?php echo $r; ?>" fill="none" stroke="rgba(145,158,171,0.16)" stroke-width="26"/>
                                    <?php if ($channelTotal > 0):
                                        foreach ($channels as $ch):
                                            $segLen = ($ch['count'] / $channelTotal) * $circ;
                                            ?>
                                            <circle cx="105" cy="105" r="<?php echo $r; ?>" fill="none"
                                                stroke="<?php echo $e($ch['color']); ?>" stroke-width="26"
                                                stroke-dasharray="<?php echo round($segLen, 2); ?> <?php echo round($circ, 2); ?>"
                                                stroke-dashoffset="<?php echo round(-$dashStart, 2); ?>">
                                                <title><?php echo $e($ch['label'] . ': ' . $ch['count'] . ' (' . $ch['pct'] . '%)'); ?></title>
                                            </circle>
                                            <?php
                                            $dashStart += $segLen;
                                        endforeach;
                                    endif; ?>
                                </svg>
                                <div class="hd-donut-center">
                                    <span class="hd-donut-center__lbl">Total</span>
                                    <span class="hd-donut-center__val"><?php echo number_format($channelTotal); ?></span>
                                </div>
                            </div>
                            <div class="hd-legend">
                                <?php if ($channels === []): ?>
                                    <span class="small text-muted">No active bookings yet</span>
                                <?php else:
                                    foreach (array_slice($channels, 0, 4) as $ch): ?>
                                        <span class="hd-legend__item">
                                            <span class="hd-legend__dot" style="background:<?php echo $e($ch['color']); ?>;"></span>
                                            <?php echo $e($ch['label']); ?> (<?php echo (int) $ch['count']; ?>)
                                        </span>
                                    <?php endforeach;
                                endif; ?>
                            </div>
                        </section>
                    </div>

                    <div class="col-12 col-xl-8">
                        <section class="hd-card hd-panel">
                            <div class="hd-panel__head">
                                <div>
                                    <h2 class="hd-panel__title">Monthly reservations</h2>
                                    <p class="hd-panel__sub">Check-ins by booking status in <?php echo $year; ?></p>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <select name="year" class="form-select form-select-sm" style="min-width:96px;border-radius:9px;" onchange="window.location.href='module=dashboard&amp;year='+encodeURIComponent(this.value)" aria-label="Select year">
                                        <?php foreach ($hd['years'] as $y): ?>
                                            <option value="<?php echo (int) $y; ?>"<?php echo (int) $y === $year ? ' selected' : ''; ?>><?php echo (int) $y; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="hd-series-summary">
                                <div>
                                    <div class="hd-series-stat__top"><span class="hd-legend__dot" style="background:#007867;"></span> Confirmed</div>
                                    <div class="hd-series-stat__val"><?php echo number_format((int) $hd['monthlyTotals']['confirmed']); ?></div>
                                </div>
                                <div>
                                    <div class="hd-series-stat__top"><span class="hd-legend__dot" style="background:#ffab00;"></span> Pending / Awaiting</div>
                                    <div class="hd-series-stat__val"><?php echo number_format((int) $hd['monthlyTotals']['pending']); ?></div>
                                </div>
                                <div>
                                    <div class="hd-series-stat__top"><span class="hd-legend__dot" style="background:#00b8d9;"></span> Cancelled</div>
                                    <div class="hd-series-stat__val"><?php echo number_format((int) $hd['monthlyTotals']['cancelled']); ?></div>
                                </div>
                            </div>
                            <div class="hd-bars" role="img" aria-label="Monthly reservations bar chart for <?php echo $year; ?>">
                                <?php for ($m = 1; $m <= 12; $m++):
                                    $cConf = (int) $hd['monthly']['confirmed'][$m];
                                    $cPend = (int) $hd['monthly']['pending'][$m];
                                    $cCanc = (int) $hd['monthly']['cancelled'][$m];
                                    $tot = $cConf + $cPend + $cCanc;
                                    $heightPct = $tot > 0 ? max(8, (int) round(($tot / $barMax) * 100)) : 0;
                                    $title = $monthNames[$m - 1] . ' ' . $year . ': ' . $cConf . ' confirmed, ' . $cPend . ' pending/awaiting, ' . $cCanc . ' cancelled';
                                ?>
                                    <div class="hd-bar-col" title="<?php echo $e($title); ?>">
                                        <div class="hd-bar-stack" style="height:<?php echo $heightPct; ?>%;">
                                            <?php if ($cConf > 0): ?>
                                                <span class="hd-bar-seg" style="flex:<?php echo $cConf; ?>;background:#007867;"></span>
                                            <?php endif; ?>
                                            <?php if ($cPend > 0): ?>
                                                <span class="hd-bar-seg" style="flex:<?php echo $cPend; ?>;background:#ffab00;"></span>
                                            <?php endif; ?>
                                            <?php if ($cCanc > 0): ?>
                                                <span class="hd-bar-seg" style="flex:<?php echo $cCanc; ?>;background:#00b8d9;"></span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="hd-bar-lbl"><?php echo $monthNames[$m - 1]; ?></span>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </section>
                    </div>
                </div>

                <!-- ROW 4: Recent Bookings Table + Today's Operations Tabs -->
                <div class="row g-3 g-lg-4 mb-4">
                    <div class="col-12 col-xl-8">
                        <section class="hd-card hd-panel">
                            <div class="hd-panel__head">
                                <div>
                                    <h2 class="hd-panel__title">Recent bookings</h2>
                                    <p class="hd-panel__sub">Latest non-archived reservations across your properties</p>
                                </div>
                                <?php if ($hd['canBookings']): ?>
                                    <a href="module=booking&amp;view=list" class="hd-view-all">
                                        View all <i class="fa-light fa-chevron-right" aria-hidden="true"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <?php if ($hd['recentBookings'] === []): ?>
                                <div class="text-center text-muted py-5">
                                    <i class="fa-light fa-calendar-check fa-2x mb-2 opacity-50"></i>
                                    <p class="mb-0 small">No reservations recorded yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="hd-table-wrap">
                                    <table class="hd-table">
                                        <thead>
                                            <tr>
                                                <th>Reference</th>
                                                <th>Guest</th>
                                                <th>Stay &amp; Room</th>
                                                <?php if ($hd['canReports']): ?><th>Total</th><?php endif; ?>
                                                <th>Status</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($hd['recentBookings'] as $b):
                                                [$sLbl, $sCls] = $hdStatusBadge((string) $b['status'], (string) $b['stage']);
                                                $arrFmt = gmdate('M j', (int) $b['arrival']);
                                                $depFmt = gmdate('M j', (int) $b['departure']);
                                            ?>
                                                <tr>
                                                    <td>
                                                        <strong class="font-monospace"><?php echo $e($b['reference'] ?: ('#' . (int) $b['id'])); ?></strong>
                                                        <?php if (!empty($b['is_transfer'])): ?>
                                                            <div class="mt-1"><span class="hd-pill hd-pill--info" style="font-size:.66rem;padding:1px 7px;">Transfer</span></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="fw-bold"><?php echo $e($b['guest_name']); ?></div>
                                                        <div class="small text-muted"><?php echo $e($b['source'] ?: 'Website'); ?></div>
                                                    </td>
                                                    <td>
                                                        <div><?php echo $e($arrFmt . ' → ' . $depFmt); ?></div>
                                                        <div class="small text-muted"><?php echo $e($b['room_label']); ?></div>
                                                    </td>
                                                    <?php if ($hd['canReports']): ?>
                                                        <td class="fw-bold"><?php echo $e($hdFmtMoney((float) $b['total'], $cur)); ?></td>
                                                    <?php endif; ?>
                                                    <td><span class="hd-pill <?php echo $sCls; ?>"><?php echo $e($sLbl); ?></span></td>
                                                    <td class="text-end">
                                                        <a href="module=booking&amp;view=detail&amp;id=<?php echo (int) $b['id']; ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" style="border-radius:8px;">Open</a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </section>
                    </div>

                    <div class="col-12 col-xl-4">
                        <section class="hd-card hd-panel">
                            <div class="hd-panel__head mb-2">
                                <div>
                                    <h2 class="hd-panel__title">Today&rsquo;s operations</h2>
                                    <p class="hd-panel__sub">Live front-desk movement</p>
                                </div>
                            </div>
                            <div class="hd-tabs" role="tablist" id="hd-ops-tabs">
                                <button type="button" class="is-active" data-hd-tab="arrivals">Arrivals (<?php echo (int) $k['arrivalsCount']; ?>)</button>
                                <button type="button" data-hd-tab="inhouse">In-house (<?php echo (int) $k['inHouseCount']; ?>)</button>
                                <button type="button" data-hd-tab="departures">Departures (<?php echo (int) $k['departuresCount']; ?>)</button>
                            </div>
                            <?php
                            $tabDefs = [
                                'arrivals' => ['items' => $hd['opsLists']['arrivals'], 'avatar' => '', 'empty' => 'No arrivals scheduled today.'],
                                'inhouse' => ['items' => $hd['opsLists']['inhouse'], 'avatar' => 'hd-avatar--blue', 'empty' => 'No active in-house stays right now.'],
                                'departures' => ['items' => $hd['opsLists']['departures'], 'avatar' => 'hd-avatar--amber', 'empty' => 'No departures scheduled today.'],
                            ];
                            foreach ($tabDefs as $tabKey => $def): ?>
                                <div class="hd-ops-pane<?php echo $tabKey === 'arrivals' ? ' is-active' : ''; ?>" data-hd-pane="<?php echo $tabKey; ?>">
                                    <?php if ($def['items'] === []): ?>
                                        <div class="text-center text-muted py-4 small">
                                            <i class="fa-light fa-door-open fa-2x mb-2 opacity-50 d-block"></i>
                                            <?php echo $e($def['empty']); ?>
                                        </div>
                                    <?php else:
                                        foreach ($def['items'] as $item):
                                            [$stLbl, $stCls] = $hdStatusBadge((string) $item['status'], (string) $item['stage']);
                                        ?>
                                            <a href="module=booking&amp;view=detail&amp;id=<?php echo (int) $item['id']; ?>" class="hd-ops-row">
                                                <span class="hd-avatar <?php echo $def['avatar']; ?>"><?php echo $e($hdInitials((string) $item['guest_name'])); ?></span>
                                                <div class="flex-grow-1 min-w-0">
                                                    <div class="fw-bold text-truncate"><?php echo $e($item['guest_name']); ?></div>
                                                    <div class="small text-muted text-truncate"><?php echo $e($item['room_label']); ?></div>
                                                </div>
                                                <span class="hd-pill <?php echo $stCls; ?>"><?php echo $e($stLbl); ?></span>
                                            </a>
                                        <?php endforeach;
                                    endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </section>
                    </div>
                </div>

                <!-- ROW 5: Top Room Types + Housekeeping Status + 2 Radial Metric Cards -->
                <div class="row g-3 g-lg-4 mb-4">
                    <div class="col-12 col-md-6 col-xl-4">
                        <section class="hd-card hd-panel">
                            <div class="hd-panel__head">
                                <div>
                                    <h2 class="hd-panel__title">Top room types</h2>
                                    <p class="hd-panel__sub">Most-booked categories</p>
                                </div>
                            </div>
                            <?php if ($hd['topRooms'] === []): ?>
                                <div class="text-center text-muted py-4 small">No room booking stats yet.</div>
                            <?php else:
                                foreach ($hd['topRooms'] as $rm): ?>
                                    <div class="hd-hk-row">
                                        <span class="hd-hk-badge" style="background:rgba(0,167,111,0.14);color:#007b55;">
                                            <i class="fa-light fa-bed" aria-hidden="true"></i>
                                        </span>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="fw-bold text-truncate small"><?php echo $e($rm['title']); ?></div>
                                            <div class="text-muted" style="font-size:.75rem;">
                                                <?php echo (int) $rm['bookings']; ?> booking<?php echo $rm['bookings'] === 1 ? '' : 's'; ?> &middot; <?php echo (int) $rm['nights']; ?> night<?php echo $rm['nights'] === 1 ? '' : 's'; ?>
                                            </div>
                                        </div>
                                        <?php if ($hd['canReports']): ?>
                                            <span class="fw-bold small text-nowrap"><?php echo $e($hdFmtMoney((float) $rm['revenue'], $cur)); ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach;
                            endif; ?>
                        </section>
                    </div>

                    <div class="col-12 col-md-6 col-xl-4">
                        <section class="hd-card hd-panel">
                            <div class="hd-panel__head">
                                <div>
                                    <h2 class="hd-panel__title">Housekeeping status</h2>
                                    <p class="hd-panel__sub"><?php echo (int) $hk['total']; ?> physical room units</p>
                                </div>
                                <?php if ($hd['canHousekeeping']): ?>
                                    <a href="module=booking&amp;view=housekeeping" class="hd-view-all small">Board <i class="fa-light fa-chevron-right"></i></a>
                                <?php endif; ?>
                            </div>
                            <?php
                            $hkRows = [
                                ['Clean', $hk['clean'], '#00a76f', 'rgba(0,167,111,0.14)', 'fa-sparkles'],
                                ['Inspected', $hk['inspected'], '#006c9c', 'rgba(0,184,217,0.16)', 'fa-circle-check'],
                                ['Dirty', $hk['dirty'], '#b76e00', 'rgba(255,171,0,0.18)', 'fa-broom'],
                                ['Out of order', $hk['out_of_order'], '#b71d18', 'rgba(255,86,48,0.14)', 'fa-triangle-exclamation'],
                            ];
                            foreach ($hkRows as [$lbl, $cnt, $fg, $bg, $ic]):
                                $share = $hk['total'] > 0 ? round(($cnt / $hk['total']) * 100) : 0;
                            ?>
                                <div class="hd-hk-row">
                                    <span class="hd-hk-badge" style="background:<?php echo $bg; ?>;color:<?php echo $fg; ?>;">
                                        <i class="fa-light <?php echo $ic; ?>" aria-hidden="true"></i>
                                    </span>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="d-flex justify-content-between small fw-bold mb-1">
                                            <span><?php echo $e($lbl); ?></span>
                                            <span><?php echo (int) $cnt; ?></span>
                                        </div>
                                        <div class="progress" style="height:6px;border-radius:999px;background:rgba(145,158,171,0.18);">
                                            <div class="progress-bar" role="progressbar" style="width:<?php echo (int) $share; ?>%;background:<?php echo $fg; ?>;border-radius:999px;" aria-valuenow="<?php echo (int) $share; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </section>
                    </div>

                    <div class="col-12 col-xl-4">
                        <div class="d-flex flex-column gap-3 h-100 justify-content-between">
                            <a href="<?php echo $hd['canPlanning'] ? 'module=booking&amp;view=planning' : 'module=booking&amp;view=frontdesk'; ?>" class="hd-radial-card hd-radial-card--emerald flex-grow-1">
                                <?php echo $hdRadial((int) $k['occTodayPct'], '#5be49b'); ?>
                                <div>
                                    <div class="hd-radial-val"><?php echo (int) $k['occupiedToday']; ?> / <?php echo (int) $hd['totalUnits']; ?></div>
                                    <div class="hd-radial-lbl">Rooms occupied today</div>
                                </div>
                                <i class="fa-light fa-bed hd-radial-card__bg-icon" aria-hidden="true"></i>
                            </a>

                            <?php if ($hd['canReports']): ?>
                                <a href="module=booking&amp;view=reports" class="hd-radial-card hd-radial-card--teal flex-grow-1">
                                    <?php echo $hdRadial((int) $k['collectionPct'], '#61f3f3'); ?>
                                    <div>
                                        <div class="hd-radial-val"><?php echo $e($hdFmtMoney((float) $k['totalCollected'], $cur)); ?></div>
                                        <div class="hd-radial-lbl">Payment collection rate</div>
                                    </div>
                                    <i class="fa-light fa-wallet hd-radial-card__bg-icon" aria-hidden="true"></i>
                                </a>
                            <?php else: ?>
                                <a href="module=booking&amp;view=housekeeping" class="hd-radial-card hd-radial-card--teal flex-grow-1">
                                    <?php echo $hdRadial((int) $k['readyPct'], '#61f3f3'); ?>
                                    <div>
                                        <div class="hd-radial-val"><?php echo (int) $k['readyUnits']; ?> / <?php echo (int) $hk['total']; ?></div>
                                        <div class="hd-radial-lbl">Rooms ready for check-in</div>
                                    </div>
                                    <i class="fa-light fa-sparkles hd-radial-card__bg-icon" aria-hidden="true"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (is_array($syncAlert ?? null)): ?>
                <?php $syncClass = ['notice' => 'info', 'warning' => 'warning', 'error' => 'danger'][$syncAlert['status']] ?? 'info'; ?>
                <section class="mb-4">
                    <div class="alert alert-<?php echo $syncClass; ?> d-flex flex-wrap align-items-center gap-3 mb-0" role="status">
                        <i class="fa-light fa-fw fa-clock fa-2x" aria-hidden="true"></i>
                        <div class="flex-fill">
                            <strong><?php echo HtmlUtils::escape($syncAlert['headline']); ?></strong>
                            <?php if ($syncAlert['help'] !== ''): ?><br><?php echo HtmlUtils::escape($syncAlert['help']); ?><?php endif; ?>
                        </div>
                        <a class="btn btn-sm btn-outline-dark" href="module=diagnostic"><?php echo HtmlUtils::escape($text('DIAG_SEE', 'See the diagnostic')); ?></a>
                    </div>
                </section>
            <?php endif; ?>

            <?php DevCarl\Common\Core\Extensions\Hooks::dispatch('admin.dashboard', $adminContext); ?>

            <?php if ($hd === null): ?>
            <?php if ($modules || $activity || $editorialDrafts || $showMessages): ?>
                <section id="dashboard-modules" class="mt-4 mb-4" aria-labelledby="dashboard-modules-title">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 id="dashboard-modules-title" class="h5 dashboard-overview-title mb-0">
                            <?php echo HtmlUtils::escape($text('DASHBOARD_MODULE_OVERVIEW', 'Content overview')); ?>
                        </h2>
                    </div>

                    <?php if ($modules): ?>
                        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xxl-4 g-3 mb-4">
                            <?php foreach ($modules as $module): ?>
                                <?php
                                $moduleName = (string) ($module['name'] ?? '');
                                $moduleTitle = (string) ($module['title'] ?? $moduleName);
                                $moduleIcon = (string) ($module['icon'] ?? 'puzzle-piece');
                                $listUrl = (string) ($module['list_url'] ?? (
                                    'module=' . rawurlencode($moduleName) . '&view=list'
                                ));
                                $formUrl = (string) ($module['form_url'] ?? (
                                    'module=' . rawurlencode($moduleName) . '&view=form'
                                ));
                                $lastChange = max(0, (int) ($module['last_change'] ?? 0));
                                $moduleTheme = $moduleThemes[$moduleName] ?? 'default';
                                $canAdd = !empty($module['can_add']);
                                ?>
                                <div class="col">
                                    <article class="dashboard-module-card dashboard-module-card--<?php echo $moduleTheme; ?> h-100">
                                        <div class="dashboard-module-main">
                                            <span class="dashboard-module-watermark" aria-hidden="true">
                                                <i class="fa-light fa-fw fa-<?php echo HtmlUtils::classNames($moduleIcon); ?>"></i>
                                            </span>
                                            <div class="dashboard-module-heading">
                                                <h3 class="dashboard-module-title"><?php echo HtmlUtils::escape($moduleTitle); ?></h3>
                                                <span class="dashboard-module-count"><?php echo max(0, (int) ($module['count'] ?? 0)); ?></span>
                                            </div>
                                            <div class="dashboard-module-meta">
                                                <?php if ($lastChange > 0): ?>
                                                    <i class="fa-light fa-fw fa-clock" aria-hidden="true"></i>
                                                    <time class="js-relative-time" datetime="<?php echo HtmlUtils::escape(gmdate('c', $lastChange)); ?>" data-timestamp="<?php echo $lastChange; ?>" title="<?php echo HtmlUtils::escape($absoluteTime($lastChange)); ?>"><?php echo HtmlUtils::escape($absoluteTime($lastChange)); ?></time>
                                                <?php else: ?>
                                                    &nbsp;
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="dashboard-module-actions<?php echo $canAdd ? '' : ' dashboard-module-actions--single'; ?>">
                                            <a class="dashboard-module-action" href="<?php echo HtmlUtils::escape($listUrl); ?>">
                                                <span><?php echo HtmlUtils::escape($text('SHOW', 'Show')); ?></span>
                                                <i class="fa-light fa-fw fa-chevron-circle-right" aria-hidden="true"></i>
                                            </a>
                                            <?php if ($canAdd): ?>
                                                <a class="dashboard-module-action" href="<?php echo HtmlUtils::escape($formUrl); ?>">
                                                    <span><?php echo HtmlUtils::escape($text('ADD', 'Add')); ?></span>
                                                    <i class="fa-light fa-fw fa-plus-circle" aria-hidden="true"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </article>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <div class="row g-4 mb-4">
                <section class="col-12 col-xl-7" aria-labelledby="dashboard-activity-title">
                    <div class="card dashboard-panel dashboard-panel--activity h-100">
                        <div class="card-header dashboard-panel-header py-3">
                            <h2 id="dashboard-activity-title" class="dashboard-panel-title mb-0">
                                <span class="dashboard-panel-heading-icon" aria-hidden="true">
                                    <i class="fa-light fa-fw fa-clock-rotate-left"></i>
                                </span>
                                <?php echo HtmlUtils::escape($text('DASHBOARD_RECENT_ACTIVITY', 'Recent activity')); ?>
                            </h2>
                        </div>
                        <?php if (!$activity): ?>
                            <div class="card-body dashboard-empty-state text-center text-muted py-5">
                                <i class="fa-light fa-fw fa-clock fa-2x mb-3"></i>
                                <p class="mb-0"><?php echo HtmlUtils::escape($text('DASHBOARD_NO_ACTIVITY', 'No recent activity.')); ?></p>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($activity as $entry): ?>
                                    <?php
                                    $entryTime = max(0, (int) ($entry['timestamp'] ?? 0));
                                    $owner = (string) ($entry['owner'] ?? '');
                                    $activityText = ($entry['action'] ?? '') === 'create'
                                        ? $formatText('DASHBOARD_CREATED_BY', 'Created by %s', [$owner])
                                        : $formatText('DASHBOARD_UPDATED_BY', 'Updated by %s', [$owner]);
                                    ?>
                                    <a class="list-group-item list-group-item-action dashboard-list-item dashboard-activity-item" href="<?php echo HtmlUtils::escape((string) ($entry['url'] ?? '#')); ?>">
                                        <div class="d-flex align-items-start gap-3">
                                            <span class="dashboard-list-icon" aria-hidden="true">
                                                <i class="fa-light fa-fw fa-<?php echo HtmlUtils::classNames((string) ($entry['module_icon'] ?? 'puzzle-piece')); ?>"></i>
                                            </span>
                                            <div class="dashboard-list-content flex-grow-1">
                                                <span class="dashboard-item-link"><?php echo HtmlUtils::escape((string) ($entry['label'] ?? '')); ?></span>
                                                <div class="small text-muted mt-1">
                                                    <?php echo HtmlUtils::escape((string) ($entry['module_title'] ?? '')); ?>
                                                    <span aria-hidden="true">·</span>
                                                    <?php echo HtmlUtils::escape($activityText); ?>
                                                </div>
                                            </div>
                                            <?php if ($entryTime > 0): ?>
                                                <time class="js-relative-time dashboard-list-time text-muted small" datetime="<?php echo HtmlUtils::escape(gmdate('c', $entryTime)); ?>" data-timestamp="<?php echo $entryTime; ?>" title="<?php echo HtmlUtils::escape($absoluteTime($entryTime)); ?>"><?php echo HtmlUtils::escape($absoluteTime($entryTime)); ?></time>
                                            <?php endif; ?>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <div class="col-12 col-xl-5">
                    <div class="row g-4">
                        <section class="<?php echo $showMessages ? 'col-12 col-md-6 col-xl-12' : 'col-12'; ?>" aria-labelledby="dashboard-drafts-title">
                            <div class="card dashboard-panel dashboard-panel--drafts h-100">
                                <div class="card-header dashboard-panel-header py-3">
                                    <h2 id="dashboard-drafts-title" class="dashboard-panel-title mb-0">
                                        <span class="dashboard-panel-heading-icon" aria-hidden="true">
                                            <i class="fa-light fa-fw fa-file-pen"></i>
                                        </span>
                                        <?php echo HtmlUtils::escape($text('DASHBOARD_DRAFTS', 'Drafts')); ?>
                                    </h2>
                                </div>
                                <?php if (!$editorialDrafts): ?>
                                    <div class="card-body dashboard-empty-state text-center text-muted py-4">
                                        <i class="fa-light fa-fw fa-file-circle-check fa-2x mb-3"></i>
                                        <p class="mb-0"><?php echo HtmlUtils::escape($text('DASHBOARD_NO_DRAFTS', 'No draft content.')); ?></p>
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($editorialDrafts as $draft): ?>
                                            <?php $draftTime = max(0, (int) ($draft['timestamp'] ?? 0)); ?>
                                            <a class="list-group-item list-group-item-action dashboard-list-item" href="<?php echo HtmlUtils::escape((string) ($draft['url'] ?? '#')); ?>">
                                                <div class="d-flex justify-content-between align-items-start gap-3">
                                                    <div class="dashboard-list-content">
                                                        <span class="dashboard-item-link"><?php echo HtmlUtils::escape((string) ($draft['label'] ?? '')); ?></span>
                                                        <div class="small text-muted mt-1">
                                                            <i class="fa-light fa-fw fa-<?php echo HtmlUtils::classNames((string) ($draft['module_icon'] ?? 'puzzle-piece')); ?>"></i>
                                                            <?php echo HtmlUtils::escape((string) ($draft['module_title'] ?? '')); ?>
                                                        </div>
                                                    </div>
                                                    <span class="badge bg-warning text-dark rounded-pill"><?php echo HtmlUtils::escape($text('AWAITING', 'Awaiting')); ?></span>
                                                </div>
                                                <?php if ($draftTime > 0): ?>
                                                    <time class="js-relative-time d-block text-muted small mt-2" datetime="<?php echo HtmlUtils::escape(gmdate('c', $draftTime)); ?>" data-timestamp="<?php echo $draftTime; ?>" title="<?php echo HtmlUtils::escape($absoluteTime($draftTime)); ?>"><?php echo HtmlUtils::escape($absoluteTime($draftTime)); ?></time>
                                                <?php endif; ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </section>

                        <?php if ($showMessages): ?>
                            <section class="col-12 col-md-6 col-xl-12" aria-labelledby="dashboard-messages-title">
                                <div class="card dashboard-panel dashboard-panel--messages h-100">
                                    <div class="card-header dashboard-panel-header py-3 d-flex justify-content-between align-items-center gap-3">
                                        <h2 id="dashboard-messages-title" class="dashboard-panel-title mb-0">
                                            <span class="dashboard-panel-heading-icon" aria-hidden="true">
                                                <i class="fa-light fa-fw fa-envelope"></i>
                                            </span>
                                            <?php echo HtmlUtils::escape($text('DASHBOARD_LATEST_MESSAGES', 'Latest messages')); ?>
                                        </h2>
                                        <a class="small text-nowrap" href="module=message&amp;view=list"><?php echo HtmlUtils::escape($text('DASHBOARD_VIEW_ALL', 'View all')); ?></a>
                                    </div>
                                    <?php if (!$messages): ?>
                                        <div class="card-body dashboard-empty-state text-center text-muted py-4">
                                            <i class="fa-light fa-fw fa-envelope-open fa-2x mb-3"></i>
                                            <p class="mb-0"><?php echo HtmlUtils::escape($text('DASHBOARD_NO_MESSAGES', 'No message received.')); ?></p>
                                        </div>
                                    <?php else: ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach ($messages as $message): ?>
                                                <?php
                                                $messageTime = max(0, (int) ($message['timestamp'] ?? 0));
                                                $sender = (string) ($message['sender'] ?? '');
                                                if ($sender === '') {
                                                    $sender = $text('DASHBOARD_UNKNOWN_SENDER', 'Unknown sender');
                                                }
                                                ?>
                                                <a class="list-group-item list-group-item-action dashboard-list-item" href="<?php echo HtmlUtils::escape((string) ($message['url'] ?? '#')); ?>">
                                                    <div class="d-flex justify-content-between align-items-start gap-3">
                                                        <div class="dashboard-list-content">
                                                            <span class="dashboard-item-link"><?php echo HtmlUtils::escape((string) ($message['subject'] ?? '')); ?></span>
                                                            <div class="small text-muted mt-1">
                                                                <?php echo HtmlUtils::escape($formatText('DASHBOARD_MESSAGE_FROM', 'From %s', [$sender])); ?>
                                                            </div>
                                                        </div>
                                                        <?php if ($messageTime > 0): ?>
                                                            <time class="js-relative-time dashboard-list-time text-muted small" datetime="<?php echo HtmlUtils::escape(gmdate('c', $messageTime)); ?>" data-timestamp="<?php echo $messageTime; ?>" title="<?php echo HtmlUtils::escape($absoluteTime($messageTime)); ?>"><?php echo HtmlUtils::escape($absoluteTime($messageTime)); ?></time>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if (($message['excerpt'] ?? '') !== ''): ?>
                                                        <p class="dashboard-message-excerpt text-muted small mb-0 mt-2"><?php echo HtmlUtils::escape((string) $message['excerpt']); ?></p>
                                                    <?php endif; ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </section>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <section class="mb-4" aria-labelledby="dashboard-shortcuts-title">
                <h2 id="dashboard-shortcuts-title" class="h5 dashboard-overview-title mb-3">
                    <?php echo HtmlUtils::escape($text('DASHBOARD_SHORTCUTS', 'Shortcuts')); ?>
                </h2>
                <?php
                $audience = DevCarl\Common\Services\AudienceMeasurement::current();
                $statisticsMatomo = $audience->matomo() && $audience->google() === '';
                ?>
                <div class="row g-3">
                    <div class="col-12 col-sm-6 col-xl-3">
                        <a class="dashboard-shortcut dashboard-shortcut--analytics" href="<?php echo $statisticsMatomo ? HtmlUtils::url($audience->matomoServer()) : 'https://www.google.com/analytics/web/'; ?>" target="_blank" rel="noopener noreferrer">
                            <span class="dashboard-shortcut-watermark" aria-hidden="true"><i class="fa-light fa-fw fa-chart-simple"></i></span>
                            <span class="dashboard-shortcut-label"><?php echo $statisticsMatomo ? 'Matomo' : 'Google Analytics'; ?></span>
                            <i class="fa-light fa-fw fa-arrow-up-right-from-square dashboard-shortcut-arrow" aria-hidden="true"></i>
                        </a>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <a class="dashboard-shortcut dashboard-shortcut--business" href="https://business.google.com/en-all/business-profile/" target="_blank" rel="noopener noreferrer">
                            <span class="dashboard-shortcut-watermark" aria-hidden="true"><i class="fa-light fa-fw fa-store"></i></span>
                            <span class="dashboard-shortcut-label">Google Business Profile</span>
                            <i class="fa-light fa-fw fa-arrow-up-right-from-square dashboard-shortcut-arrow" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </section>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php if ($hd !== null): ?>
<script>
(function () {
    // Featured highlight carousel
    var slider = document.getElementById('hd-feature-slider');
    if (slider) {
        var slides = Array.prototype.slice.call(slider.querySelectorAll('[data-hd-slide]'));
        var dots = Array.prototype.slice.call(slider.querySelectorAll('[data-hd-dot]'));
        var idx = 0;
        function showSlide(n) {
            idx = (n + slides.length) % slides.length;
            slides.forEach(function (s, i) { s.classList.toggle('is-active', i === idx); });
            dots.forEach(function (d, i) { d.classList.toggle('is-active', i === idx); });
        }
        dots.forEach(function (d) {
            d.addEventListener('click', function () { showSlide(parseInt(d.getAttribute('data-hd-dot') || '0', 10)); });
        });
        var prev = slider.querySelector('[data-hd-prev]');
        var next = slider.querySelector('[data-hd-next]');
        if (prev) prev.addEventListener('click', function () { showSlide(idx - 1); });
        if (next) next.addEventListener('click', function () { showSlide(idx + 1); });
    }

    // Today's operations segmented tabs
    var tabs = document.getElementById('hd-ops-tabs');
    if (tabs) {
        var buttons = Array.prototype.slice.call(tabs.querySelectorAll('[data-hd-tab]'));
        var panes = Array.prototype.slice.call(document.querySelectorAll('[data-hd-pane]'));
        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = btn.getAttribute('data-hd-tab');
                buttons.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
                panes.forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-hd-pane') === target); });
            });
        });
    }
})();
</script>
<?php endif; ?>
