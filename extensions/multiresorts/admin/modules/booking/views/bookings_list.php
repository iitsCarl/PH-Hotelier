<?php

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Extensions\Multiresorts\Booking\BookingStatus;
use DevCarl\Extensions\Multiresorts\Services\PmsOperationsService;

debug_backtrace() || die('Direct access not permitted');

$e = static fn($v) => HtmlUtils::escape((string) $v);
$format = $bkFormat;
$cents = static fn(int $c) => $format->cents($c);

$tabUrl = static function (string $t) use ($bkQuery, $bkSource, $bkHotelFilter, $bkLimit): string {
    $params = ['module' => 'booking', 'view' => 'list', 'tab' => $t];
    if ($bkQuery !== '') $params['q'] = $bkQuery;
    if ($bkSource !== '') $params['source'] = $bkSource;
    if ($bkHotelFilter > 0) $params['hotel'] = $bkHotelFilter;
    if ($bkLimit !== 50) $params['limit'] = $bkLimit;
    return http_build_query($params);
};

$statusMeta = [
    BookingStatus::CONFIRMED => ['label' => 'Confirmed', 'cls' => 'bk-pill--ok'],
    BookingStatus::PENDING => ['label' => 'To Confirm', 'cls' => 'bk-pill--warn'],
    BookingStatus::AWAITING_PAYMENT => ['label' => 'Awaiting Pay', 'cls' => 'bk-pill--info'],
    BookingStatus::CANCELLED => ['label' => 'Cancelled', 'cls' => 'bk-pill--muted'],
];
$stageMeta = [
    PmsOperationsService::STAGE_CHECKED_IN => ['label' => 'In House', 'cls' => 'bk-stage--in'],
    PmsOperationsService::STAGE_CHECKED_OUT => ['label' => 'Checked Out', 'cls' => 'bk-stage--out'],
    PmsOperationsService::STAGE_NO_SHOW => ['label' => 'No-Show', 'cls' => 'bk-stage--noshow'],
];
$sourceLabels = [
    'website' => ['Website', 'fa-globe'],
    'phone' => ['Phone', 'fa-phone'],
    'email' => ['E-mail', 'fa-envelope'],
    'walk_in' => ['Walk-in', 'fa-person-walking'],
    'agency' => ['Agency', 'fa-briefcase'],
    'airbnb' => ['Airbnb', 'fa-house'],
    'booking' => ['Booking.com', 'fa-bed'],
    'vrbo' => ['Vrbo', 'fa-umbrella-beach'],
    'google' => ['Google', 'fa-calendar'],
    'ical' => ['iCal', 'fa-calendar-days'],
    'other' => ['Other', 'fa-ellipsis'],
];
?>
<style>
.bk-hub .bk-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: .9rem;
    margin-bottom: 1rem;
}
.bk-hub .bk-kpi {
    display: flex;
    align-items: center;
    gap: .85rem;
    padding: .95rem 1.1rem;
    border-radius: .9rem;
    border: 1px solid var(--bs-border-color, rgba(148, 163, 184, .2));
    background: var(--bs-body-bg);
    text-decoration: none;
    color: inherit;
    transition: transform .14s ease, border-color .14s ease;
}
.bk-hub .bk-kpi:hover {
    transform: translateY(-1px);
    border-color: #f59e2d;
}
.bk-hub .bk-kpi__icon {
    width: 42px;
    height: 42px;
    border-radius: .75rem;
    display: grid;
    place-items: center;
    font-size: 1.05rem;
    flex: none;
}
.bk-hub .bk-kpi--all .bk-kpi__icon { background: rgba(99, 102, 241, .16); color: #818cf8; }
.bk-hub .bk-kpi--arr .bk-kpi__icon { background: rgba(59, 130, 246, .16); color: #60a5fa; }
.bk-hub .bk-kpi--in  .bk-kpi__icon { background: rgba(16, 185, 129, .16); color: #34d399; }
.bk-hub .bk-kpi--act .bk-kpi__icon { background: rgba(245, 158, 45, .18); color: #fbbf24; }
.bk-hub .bk-kpi__label {
    font-size: .72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: var(--bs-secondary-color, #94a3b8);
}
.bk-hub .bk-kpi__val {
    font-size: 1.45rem;
    font-weight: 800;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}
.bk-hub .bk-card {
    border-radius: 1rem;
    border: 1px solid var(--bs-border-color, rgba(148, 163, 184, .2));
    overflow: hidden;
}
.bk-hub .bk-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: .35rem;
    padding: .85rem 1.1rem;
    border-bottom: 1px solid var(--bs-border-color, rgba(148, 163, 184, .18));
    background: var(--bs-tertiary-bg, rgba(148, 163, 184, .05));
}
.bk-hub .bk-tab {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    padding: .38rem .78rem;
    border-radius: 999px;
    font-size: .8rem;
    font-weight: 600;
    text-decoration: none;
    color: var(--bs-secondary-color, #94a3b8);
    border: 1px solid transparent;
    transition: all .14s ease;
}
.bk-hub .bk-tab:hover {
    color: var(--bs-body-color);
    background: var(--bs-body-bg);
}
.bk-hub .bk-tab.is-active {
    background: #16243d;
    color: #f59e2d;
    border-color: rgba(245, 158, 45, .4);
}
.bk-hub .bk-tab__cnt {
    font-size: .7rem;
    padding: .08rem .4rem;
    border-radius: 999px;
    background: rgba(148, 163, 184, .18);
    color: inherit;
    font-variant-numeric: tabular-nums;
}
.bk-hub .bk-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .65rem;
    padding: .85rem 1.1rem;
    border-bottom: 1px solid var(--bs-border-color, rgba(148, 163, 184, .18));
}
.bk-hub .bk-search-wrap {
    position: relative;
    flex: 1 1 280px;
    min-width: 220px;
}
.bk-hub .bk-search-wrap i {
    position: absolute;
    left: .85rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--bs-secondary-color, #94a3b8);
    pointer-events: none;
}
.bk-hub .bk-search-wrap input {
    padding-left: 2.35rem;
}
.bk-hub .bk-filter-sel {
    width: auto;
    min-width: 150px;
}
.bk-hub .bk-table {
    margin: 0;
    font-size: .86rem;
}
.bk-hub .bk-table thead th {
    font-size: .7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: var(--bs-secondary-color, #94a3b8);
    background: var(--bs-tertiary-bg, rgba(148, 163, 184, .05));
    padding: .72rem .9rem;
    border-bottom: 1px solid var(--bs-border-color, rgba(148, 163, 184, .2));
    white-space: nowrap;
}
.bk-hub .bk-table tbody td {
    padding: .78rem .9rem;
    vertical-align: middle;
    border-bottom: 1px solid var(--bs-border-color, rgba(148, 163, 184, .12));
}
.bk-hub .bk-row {
    transition: background .12s ease;
    cursor: pointer;
}
.bk-hub .bk-row:hover {
    background: rgba(245, 158, 45, .06);
}
.bk-hub .bk-row.is-cancelled {
    opacity: .6;
}
.bk-hub .bk-ref {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-weight: 700;
    font-size: .84rem;
    color: var(--bs-body-color);
    text-decoration: none;
}
.bk-hub .bk-ref:hover { color: #f59e2d; }
.bk-hub .bk-tag {
    display: inline-block;
    font-size: .65rem;
    font-weight: 700;
    padding: .08rem .38rem;
    border-radius: .3rem;
    margin-top: .18rem;
    margin-right: .22rem;
}
.bk-hub .bk-tag--tr { background: rgba(168, 85, 247, .18); color: #c084fc; }
.bk-hub .bk-tag--or { background: rgba(148, 163, 184, .16); color: var(--bs-secondary-color, #94a3b8); font-family: ui-monospace, monospace; }
.bk-hub .bk-tag--sc { background: rgba(16, 185, 129, .16); color: #34d399; }
.bk-hub .bk-tag--pre { background: rgba(59, 130, 246, .16); color: #60a5fa; }
.bk-hub .bk-pill {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    padding: .22rem .6rem;
    border-radius: 999px;
    font-size: .72rem;
    font-weight: 700;
    white-space: nowrap;
}
.bk-hub .bk-pill--ok    { background: rgba(16, 185, 129, .16); color: #10b981; }
.bk-hub .bk-pill--warn  { background: rgba(245, 158, 45, .18); color: #f59e2d; }
.bk-hub .bk-pill--info  { background: rgba(59, 130, 246, .18); color: #60a5fa; }
.bk-hub .bk-pill--muted { background: rgba(148, 163, 184, .18); color: #94a3b8; }
.bk-hub .bk-stage {
    display: inline-block;
    font-size: .66rem;
    font-weight: 700;
    padding: .1rem .42rem;
    border-radius: .35rem;
    margin-top: .22rem;
}
.bk-hub .bk-stage--in     { background: rgba(59, 130, 246, .2); color: #60a5fa; }
.bk-hub .bk-stage--out    { background: rgba(148, 163, 184, .16); color: #94a3b8; }
.bk-hub .bk-stage--noshow { background: rgba(239, 68, 68, .18); color: #f87171; }
.bk-hub .bk-pay-paid { color: #10b981; font-size: .72rem; font-weight: 700; }
.bk-hub .bk-pay-due  { color: #f59e2d; font-size: .72rem; font-weight: 700; }
.bk-hub .bk-nights {
    display: inline-block;
    font-size: .68rem;
    font-weight: 700;
    padding: .05rem .38rem;
    border-radius: .3rem;
    background: rgba(148, 163, 184, .16);
    color: var(--bs-secondary-color, #94a3b8);
    margin-left: .25rem;
}
.bk-hub .bk-source {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    font-size: .78rem;
    color: var(--bs-secondary-color, #94a3b8);
    white-space: nowrap;
}
.bk-hub .bk-amount {
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
.bk-hub .bk-empty {
    padding: 3rem 1rem;
    text-align: center;
    color: var(--bs-secondary-color, #94a3b8);
}
@media (max-width: 1199.98px) { .bk-hub .bk-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 575.98px)  { .bk-hub .bk-kpi-grid { grid-template-columns: 1fr; } }
</style>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5 bk-hub">
            <?php
            $contentHeaderTitle = 'Bookings';
            $contentHeaderIcon = 'calendar-check';
            $contentHeaderSubtitle = '<p class="text-muted small mb-0">Track reservations, check-ins, payment balances, and room transfers in one view.</p>';
            $_bkRole = (string) ($_SESSION['user']['type'] ?? '');
            $contentHeaderActions = '<a href="module=booking&amp;view=frontdesk" class="btn btn-outline-primary"><i class="fa-light fa-fw fa-bell-concierge"></i> <span class="d-none d-sm-inline-block">Front Desk</span></a> '
                . '<a href="module=booking&amp;view=housekeeping" class="btn btn-outline-primary"><i class="fa-light fa-fw fa-broom"></i> <span class="d-none d-sm-inline-block">Housekeeping</span></a> '
                . (in_array($_bkRole, ['administrator', 'manager', 'hotel'], true) ? '<a href="module=booking&amp;view=reports" class="btn btn-outline-primary"><i class="fa-light fa-fw fa-chart-line"></i> <span class="d-none d-sm-inline-block">Reports</span></a> ' : '')
                . '<a href="module=booking&amp;view=planning" class="btn btn-outline-primary"><i class="fa-light fa-fw fa-calendar-days"></i> <span class="d-none d-sm-inline-block">Planning</span></a> '
                . ($bkCanEdit ? '<a href="module=booking&amp;view=edit" class="btn btn-primary"><i class="fa-light fa-fw fa-plus"></i> <span class="d-none d-sm-inline-block">New booking</span></a>' : '');
            require SYSBASE . PMS_ADMIN_FOLDER . '/views/partials/content_header.php';
            ?>

            <div class="alert-container">
                <div class="alert alert-success alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-warning alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-danger alert-dismissible fade show" role="alert"></div>
            </div>

            <!-- Quick-Glance KPI Strip -->
            <div class="bk-kpi-grid">
                <a href="<?php echo $e($tabUrl('all')); ?>" class="bk-kpi bk-kpi--all">
                    <span class="bk-kpi__icon"><i class="fa-light fa-calendar-check"></i></span>
                    <div><div class="bk-kpi__label">Active Bookings</div><div class="bk-kpi__val"><?php echo (int) $bkCounts['active']; ?></div></div>
                </a>
                <a href="<?php echo $e($tabUrl('arrivals')); ?>" class="bk-kpi bk-kpi--arr">
                    <span class="bk-kpi__icon"><i class="fa-light fa-arrow-right-to-bracket"></i></span>
                    <div><div class="bk-kpi__label">Check-ins Today</div><div class="bk-kpi__val"><?php echo (int) $bkCounts['arrivals']; ?></div></div>
                </a>
                <a href="<?php echo $e($tabUrl('inhouse')); ?>" class="bk-kpi bk-kpi--in">
                    <span class="bk-kpi__icon"><i class="fa-light fa-bed"></i></span>
                    <div><div class="bk-kpi__label">In House</div><div class="bk-kpi__val"><?php echo (int) $bkCounts['inhouse']; ?></div></div>
                </a>
                <a href="<?php echo $e($tabUrl('pending')); ?>" class="bk-kpi bk-kpi--act">
                    <span class="bk-kpi__icon"><i class="fa-light fa-hourglass-half"></i></span>
                    <div><div class="bk-kpi__label">Needs Action</div><div class="bk-kpi__val"><?php echo (int) $bkCounts['needsAction']; ?></div></div>
                </a>
            </div>

            <div class="card bk-card mb-4">
                <!-- Quick Filter Tabs -->
                <nav class="bk-tabs" aria-label="Booking filters">
                    <?php
                    $tabs = [
                        'all' => ['All', $bkCounts['all']],
                        'arrivals' => ['Check-ins Today', $bkCounts['arrivals']],
                        'inhouse' => ['In House', $bkCounts['inhouse']],
                        'departures' => ['Check-outs Today', $bkCounts['departures']],
                        'pending' => ['To Confirm', $bkCounts['pending']],
                        'awaiting' => ['Awaiting Pay', $bkCounts['awaiting']],
                        'confirmed' => ['Confirmed', $bkCounts['confirmed']],
                        'cancelled' => ['Cancelled', $bkCounts['cancelled']],
                        'archived' => ['Archived', $bkCounts['archived']],
                    ];
                    foreach ($tabs as $tk => [$tl, $tc]): ?>
                        <a href="<?php echo $e($tabUrl($tk)); ?>" class="bk-tab<?php echo $bkTab === $tk ? ' is-active' : ''; ?>">
                            <?php echo $e($tl); ?>
                            <span class="bk-tab__cnt"><?php echo (int) $tc; ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <!-- Compact Single-Row Search & Filters -->
                <form method="get" action="" class="bk-toolbar">
                    <input type="hidden" name="module" value="booking">
                    <input type="hidden" name="view" value="list">
                    <input type="hidden" name="tab" value="<?php echo $e($bkTab); ?>">
                    <div class="bk-search-wrap">
                        <i class="fa-light fa-magnifying-glass"></i>
                        <input type="search" name="q" value="<?php echo $e($bkQuery); ?>" class="form-control form-control-sm" placeholder="Search ref, guest, room, email, phone, OR#…">
                    </div>
                    <?php if ($bkShowHotel): ?>
                        <select name="hotel" class="form-select form-select-sm bk-filter-sel" onchange="this.form.submit()">
                            <option value="0">All Properties</option>
                            <?php foreach ($bkHotels as $hid => $htitle): ?>
                                <option value="<?php echo (int) $hid; ?>"<?php echo $bkHotelFilter === (int) $hid ? ' selected' : ''; ?>><?php echo $e($htitle); ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                    <select name="source" class="form-select form-select-sm bk-filter-sel" onchange="this.form.submit()">
                        <option value="">All Channels</option>
                        <?php foreach ($bkSources as $src): ?>
                            <option value="<?php echo $e($src); ?>"<?php echo $bkSource === $src ? ' selected' : ''; ?>><?php echo $e($sourceLabels[$src][0] ?? ucfirst($src)); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary px-3">Filter</button>
                    <?php if ($bkQuery !== '' || $bkSource !== '' || $bkHotelFilter > 0 || $bkTab !== 'all'): ?>
                        <a href="module=booking&amp;view=list" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                    <span class="ms-auto small text-muted fw-semibold"><?php echo count($bkRows); ?> shown</span>
                </form>

                <!-- Bookings Table -->
                <?php if ($bkRows === []): ?>
                    <div class="bk-empty">
                        <i class="fa-light fa-calendar-xmark fa-2x mb-2 opacity-50"></i>
                        <div class="fw-semibold"><?php echo $bkTab === 'archived' ? 'No archived bookings.' : 'No bookings match these filters.'; ?></div>
                        <div class="small mt-1"><a href="module=booking&amp;view=list" class="text-decoration-none">Clear all filters</a> to view all reservations.</div>
                    </div>
                <?php else: ?>
                    <?php if ($bkCanEdit): ?>
                        <form method="post" action="module=booking&amp;view=list<?php echo $bkTab !== 'all' ? '&amp;tab=' . $e($bkTab) : ''; ?>" id="bk-bulk-form" class="d-none align-items-center justify-content-between gap-2 px-3 py-2 border-bottom bg-body-tertiary" data-gogo-confirm="<?php echo $bkTab === 'archived' ? 'Restore the selected bookings to the active list?' : 'Archive the selected bookings? Uncancelled bookings with no payments will be cancelled to free their rooms.'; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                            <input type="hidden" name="do" value="<?php echo $bkTab === 'archived' ? 'unarchive_bulk' : 'archive_bulk'; ?>">
                            <div id="bk-bulk-ids"></div>
                            <span class="small fw-semibold"><span id="bk-bulk-count">0</span> selected</span>
                            <button type="submit" class="btn btn-sm <?php echo $bkTab === 'archived' ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                                <i class="fa-light fa-fw <?php echo $bkTab === 'archived' ? 'fa-rotate-left' : 'fa-box-archive'; ?>"></i>
                                <?php echo $bkTab === 'archived' ? 'Restore selected' : 'Archive selected'; ?>
                            </button>
                        </form>
                    <?php endif; ?>
                    <div class="table-responsive">
                        <table class="table bk-table">
                            <thead>
                                <tr>
                                    <?php if ($bkCanEdit): ?>
                                        <th style="width:36px"><input type="checkbox" class="form-check-input" id="bk-check-all" title="Select all"></th>
                                    <?php endif; ?>
                                    <th>Reference</th>
                                    <th>Guest</th>
                                    <th>Stay &amp; Room</th>
                                    <th>Channel</th>
                                    <th class="text-end">Payment</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bkRows as $row):
                                    $m = $row['_meta'];
                                    $url = 'module=booking&view=form&id=' . (int) $row['id'];
                                    $st = $statusMeta[$row['status']] ?? ['label' => ucfirst((string) $row['status']), 'cls' => 'bk-pill--muted'];
                                    $stg = $stageMeta[$m['stage']] ?? null;
                                    $srcInfo = $sourceLabels[$m['source']] ?? [ucfirst($m['source']), 'fa-globe'];
                                    $isCancelled = $row['status'] === BookingStatus::CANCELLED;
                                    $arrShort = gmdate('M j', (int) $row['arrival']);
                                    $depShort = gmdate('M j, Y', (int) $row['departure']);
                                    ?>
                                    <tr class="bk-row<?php echo $isCancelled ? ' is-cancelled' : ''; ?>" onclick="if(!event.target.closest('a,button,input,label,form')){window.location.href=<?php echo $e(json_encode($url)); ?>;}">
                                        <?php if ($bkCanEdit): ?>
                                            <td><input type="checkbox" class="form-check-input bk-row-check" value="<?php echo (int) $row['id']; ?>"></td>
                                        <?php endif; ?>
                                        <td>
                                            <a href="<?php echo $e($url); ?>" class="bk-ref"><?php echo $e($row['reference']); ?></a>
                                            <div>
                                                <?php if ($m['transferGroup'] !== ''): ?>
                                                    <span class="bk-tag bk-tag--tr" title="Linked Room Transfer Stay"><i class="fa-light fa-right-left me-1"></i>Transfer</span>
                                                <?php endif; ?>
                                                <?php if ($m['hasScPwd']): ?>
                                                    <span class="bk-tag bk-tag--sc">SC/PWD</span>
                                                <?php endif; ?>
                                                <?php if ($m['hasPrecheckin']): ?>
                                                    <span class="bk-tag bk-tag--pre">Pre-CI</span>
                                                <?php endif; ?>
                                                <?php if ($m['orNumber'] !== '' && $m['transferGroup'] === ''): ?>
                                                    <span class="bk-tag bk-tag--or"><?php echo $e($m['orNumber']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?php echo $e($m['guestName']); ?></div>
                                            <?php $contact = trim((string) ($row['phone'] ?: $row['email'])); ?>
                                            <?php if ($contact !== ''): ?>
                                                <div class="small text-muted"><?php echo $e($contact); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-nowrap">
                                                <?php echo $e($arrShort); ?> → <?php echo $e($depShort); ?>
                                                <span class="bk-nights"><?php echo (int) $row['nights']; ?> nt</span>
                                            </div>
                                            <div class="small text-muted">
                                                <?php echo $e($m['roomLabels'] !== [] ? implode(', ', $m['roomLabels']) : 'No room assigned'); ?>
                                                <?php if ($bkShowHotel && !empty($row['hotel_title'])): ?>
                                                    · <?php echo $e($row['hotel_title']); ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="bk-source"><i class="fa-light <?php echo $e($srcInfo[1]); ?>"></i><?php echo $e($srcInfo[0]); ?></span>
                                        </td>
                                        <td class="text-end">
                                            <div class="bk-amount"><?php echo $e($cents($m['totalCents'])); ?></div>
                                            <?php if ($isCancelled): ?>
                                                <div class="small text-muted">—</div>
                                            <?php elseif ($m['balanceCents'] <= 0 && $m['totalCents'] > 0): ?>
                                                <div class="bk-pay-paid"><i class="fa-light fa-circle-check me-1"></i>Paid</div>
                                            <?php elseif ($m['paidCents'] > 0): ?>
                                                <div class="bk-pay-due">Due <?php echo $e($cents($m['balanceCents'])); ?></div>
                                            <?php else: ?>
                                                <div class="small text-muted">Unpaid</div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="bk-pill <?php echo $e($st['cls']); ?>"><?php echo $e($st['label']); ?></span>
                                            <?php if ($stg !== null && !$isCancelled): ?>
                                                <div><span class="bk-stage <?php echo $e($stg['cls']); ?>"><?php echo $e($stg['label']); ?></span></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="<?php echo $e($url); ?>" class="btn btn-sm btn-outline-primary" title="Open Booking">Open</a>
                                            <a href="module=booking&amp;view=invoice&amp;id=<?php echo (int) $row['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Print Official Receipt / Folio"><i class="fa-light fa-receipt"></i></a>
                                            <?php if ($bkCanEdit): ?>
                                                <?php if (!empty($m['isArchived'])): ?>
                                                    <form method="post" action="module=booking&amp;view=list&amp;tab=archived" class="d-inline">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                                        <input type="hidden" name="do" value="unarchive_one">
                                                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-primary" title="Restore booking"><i class="fa-light fa-rotate-left"></i></button>
                                                    </form>
                                                <?php else: ?>
                                                    <form method="post" action="module=booking&amp;view=list<?php echo $bkTab !== 'all' ? '&amp;tab=' . $e($bkTab) : ''; ?>" class="d-inline" data-gogo-confirm="<?php echo $e(!$isCancelled ? 'Archive this booking? It will be cancelled (freeing its room) and moved to Archived.' : 'Archive this booking?'); ?>">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                                        <input type="hidden" name="do" value="archive_one">
                                                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary" title="Archive booking"><i class="fa-light fa-box-archive"></i></button>
                                                    </form>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($bkCanEdit): ?>
                        <script>
                        (function () {
                            var all = document.getElementById('bk-check-all');
                            var form = document.getElementById('bk-bulk-form');
                            var idsBox = document.getElementById('bk-bulk-ids');
                            var countEl = document.getElementById('bk-bulk-count');
                            if (!form || !idsBox || !countEl) return;
                            function checks() { return Array.prototype.slice.call(document.querySelectorAll('.bk-row-check')); }
                            function sync() {
                                var sel = checks().filter(function (c) { return c.checked; });
                                countEl.textContent = sel.length;
                                form.classList.toggle('d-none', sel.length === 0);
                                form.classList.toggle('d-flex', sel.length > 0);
                                idsBox.innerHTML = '';
                                sel.forEach(function (c) {
                                    var inp = document.createElement('input');
                                    inp.type = 'hidden';
                                    inp.name = 'ids[]';
                                    inp.value = c.value;
                                    idsBox.appendChild(inp);
                                });
                                if (all) all.checked = checks().length > 0 && sel.length === checks().length;
                            }
                            if (all) {
                                all.addEventListener('change', function () {
                                    checks().forEach(function (c) { c.checked = all.checked; });
                                    sync();
                                });
                            }
                            checks().forEach(function (c) { c.addEventListener('change', sync); });
                        })();
                        </script>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
