<?php

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Extensions\Multiresorts\Services\PmsOperationsService;

debug_backtrace() || die('Direct access not permitted');

$e = static fn($v) => HtmlUtils::escape((string) $v);
$date = (string) ($fdSummary['date'] ?? date('Y-m-d'));
$arrivals = $fdSummary['arrivals'] ?? [];
$departures = $fdSummary['departures'] ?? [];
$inHouse = $fdSummary['inHouse'] ?? [];
$pending = $fdSummary['pending'] ?? [];
$cashToday = (float) ($fdSummary['cashToday'] ?? 0.0);
$format = $fdFormat;

$stageBadge = static function (string $stage) use ($e): string {
    return match ($stage) {
        PmsOperationsService::STAGE_CHECKED_IN => '<span class="badge rounded-pill bg-success"><i class="fa-light fa-door-open me-1"></i>In House</span>',
        PmsOperationsService::STAGE_CHECKED_OUT => '<span class="badge rounded-pill bg-secondary"><i class="fa-light fa-door-closed me-1"></i>Checked Out</span>',
        PmsOperationsService::STAGE_NO_SHOW => '<span class="badge rounded-pill bg-danger"><i class="fa-light fa-user-slash me-1"></i>No Show</span>',
        default => '<span class="badge rounded-pill bg-warning text-dark"><i class="fa-light fa-clock me-1"></i>Expected</span>',
    };
};

$renderRows = static function (array $rows, string $tab) use ($e, $format, $stageBadge, $csrf_token, $canEdit, $date): void {
    if ($rows === []) {
        echo '<div class="text-center py-5 text-muted"><i class="fa-light fa-calendar-check fa-2x mb-2 opacity-50"></i><p class="mb-0">No bookings in this queue for ' . $e($format->dayDate($date)) . '.</p></div>';
        return;
    }
    echo '<div class="table-responsive"><table class="table align-middle mb-0 pms-fd-table"><thead><tr>'
        . '<th>Guest &amp; Reference</th><th>Stay</th><th>Status</th><th class="text-end">Balance</th><th class="text-end">Actions</th>'
        . '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $ops = $row['ops'] ?? [];
        $stage = (string) ($ops['stage'] ?? PmsOperationsService::STAGE_EXPECTED);
        $name = trim((string) ($row['firstname'] ?? '') . ' ' . (string) ($row['lastname'] ?? '')) ?: 'Guest';
        $arr = gmdate('Y-m-d', (int) $row['arrival']);
        $dep = gmdate('Y-m-d', (int) $row['departure']);
        $balance = max(0.0, (float) $row['total'] - (float) $row['paid']);
        $hasPre = !empty($ops['precheckin']);
        echo '<tr>'
            . '<td>'
            . '<div class="fw-bold"><a href="module=booking&amp;view=form&amp;id=' . (int) $row['id'] . '" class="text-decoration-none">' . $e($name) . '</a>'
            . ($hasPre ? ' <span class="badge bg-info-subtle text-info-emphasis border ms-1" title="Pre-check-in submitted"><i class="fa-light fa-id-card"></i> Registered</span>' : '')
            . '</div>'
            . '<div class="small text-muted"><span class="pms-mono">' . $e($row['reference']) . '</span> · ' . $e($row['hotel_title'] ?? '') . '</div>'
            . '</td>'
            . '<td class="text-nowrap small"><strong>' . $e($format->dayDate($arr)) . '</strong> → ' . $e($format->dayDate($dep))
            . '<div class="text-muted">' . (int) $row['nights'] . ((int) $row['nights'] === 1 ? ' night' : ' nights') . '</div></td>'
            . '<td>' . $stageBadge($stage)
            . ($row['status'] === 'pending' ? ' <span class="badge bg-warning text-dark">Pending</span>' : '')
            . ($row['status'] === 'awaiting_payment' ? ' <span class="badge bg-info text-dark">Awaiting Pay</span>' : '')
            . '</td>'
            . '<td class="text-end text-nowrap fw-semibold">'
            . ($balance > 0 ? '<span class="text-warning-emphasis">' . $e($format->amount(number_format($balance, 2, '.', ''))) . '</span>' : '<span class="text-success"><i class="fa-light fa-check"></i> Paid</span>')
            . '</td>'
            . '<td class="text-end text-nowrap"><div class="d-inline-flex flex-wrap justify-content-end gap-1">';

        if ($canEdit) {
            if ($stage === PmsOperationsService::STAGE_EXPECTED && $tab !== 'departures') {
                echo '<form method="post" action="module=booking&amp;view=frontdesk" class="d-inline">'
                    . '<input type="hidden" name="csrf_token" value="' . $e($csrf_token) . '">'
                    . '<input type="hidden" name="booking_id" value="' . (int) $row['id'] . '">'
                    . '<input type="hidden" name="date" value="' . $e($date) . '">'
                    . '<input type="hidden" name="stage" value="' . PmsOperationsService::STAGE_CHECKED_IN . '">'
                    . '<button type="submit" class="btn btn-sm btn-success"><i class="fa-light fa-door-open me-1"></i>Check In</button>'
                    . '</form>';
            }
            if ($stage === PmsOperationsService::STAGE_CHECKED_IN || ($tab === 'departures' && $stage !== PmsOperationsService::STAGE_CHECKED_OUT)) {
                echo '<form method="post" action="module=booking&amp;view=frontdesk" class="d-inline">'
                    . '<input type="hidden" name="csrf_token" value="' . $e($csrf_token) . '">'
                    . '<input type="hidden" name="booking_id" value="' . (int) $row['id'] . '">'
                    . '<input type="hidden" name="date" value="' . $e($date) . '">'
                    . '<input type="hidden" name="stage" value="' . PmsOperationsService::STAGE_CHECKED_OUT . '">'
                    . '<button type="submit" class="btn btn-sm btn-primary"><i class="fa-light fa-door-closed me-1"></i>Check Out</button>'
                    . '</form>';
            }
            if ($stage === PmsOperationsService::STAGE_EXPECTED && $tab === 'arrivals') {
                echo '<form method="post" action="module=booking&amp;view=frontdesk" class="d-inline" data-gogo-confirm="Mark this booking as No-Show?">'
                    . '<input type="hidden" name="csrf_token" value="' . $e($csrf_token) . '">'
                    . '<input type="hidden" name="booking_id" value="' . (int) $row['id'] . '">'
                    . '<input type="hidden" name="date" value="' . $e($date) . '">'
                    . '<input type="hidden" name="stage" value="' . PmsOperationsService::STAGE_NO_SHOW . '">'
                    . '<button type="submit" class="btn btn-sm btn-outline-danger" title="Mark No-Show"><i class="fa-light fa-user-slash"></i></button>'
                    . '</form>';
            }
        }
        echo '<a class="btn btn-sm btn-outline-secondary" href="module=booking&amp;view=invoice&amp;id=' . (int) $row['id'] . '" title="Official Receipt / Folio"><i class="fa-light fa-receipt"></i></a>'
            . '<a class="btn btn-sm btn-outline-secondary" href="module=booking&amp;view=form&amp;id=' . (int) $row['id'] . '" title="Open booking"><i class="fa-light fa-eye"></i></a>'
            . '</div></td></tr>';
    }
    echo '</tbody></table></div>';
};
?>
<style>
.pms-board .pms-kpi-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .85rem; margin-bottom: 1.25rem; }
.pms-board .pms-kpi { border: 1px solid rgba(15, 23, 42, .08); border-radius: 1rem; padding: 1rem 1.15rem; background: var(--bs-body-bg, #fff); box-shadow: 0 4px 16px rgba(15, 23, 42, .04); display: flex; align-items: center; gap: .8rem; }
.pms-board .pms-kpi__icon { width: 42px; height: 42px; border-radius: .8rem; display: inline-flex; align-items: center; justify-content: center; flex: none; font-size: 1.1rem; background: rgba(22, 36, 61, .09); color: #16243d; }
.pms-board .pms-kpi--arr .pms-kpi__icon { background: rgba(16, 185, 129, .14); color: #059669; }
.pms-board .pms-kpi--dep .pms-kpi__icon { background: rgba(59, 130, 246, .14); color: #2563eb; }
.pms-board .pms-kpi--in .pms-kpi__icon { background: rgba(124, 58, 237, .12); color: #7c3aed; }
.pms-board .pms-kpi--pen .pms-kpi__icon { background: rgba(245, 158, 45, .18); color: #d97706; }
.pms-board .pms-kpi--cash .pms-kpi__icon { background: rgba(245, 158, 45, .2); color: #b45309; }
.pms-board .pms-kpi__label { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--bs-secondary-color, #64748b); }
.pms-board .pms-kpi__val { font-size: 1.35rem; font-weight: 800; line-height: 1.15; color: var(--bs-body-color, #0f172a); }
.pms-board .pms-card { border: 1px solid rgba(15, 23, 42, .08); border-radius: 1rem; overflow: hidden; box-shadow: 0 6px 22px rgba(15, 23, 42, .04); }
.pms-board .pms-pills { display: flex; flex-wrap: wrap; gap: .4rem; padding: .9rem 1.2rem; border-bottom: 1px solid rgba(15, 23, 42, .07); background: var(--bs-tertiary-bg, #f8fafc); }
.pms-board .pms-pills .nav-link { border-radius: 9999px; font-weight: 700; font-size: .85rem; padding: .42rem .95rem; color: var(--bs-body-color, #334155); border: 1px solid transparent; }
.pms-board .pms-pills .nav-link.active { background: #16243d; color: #fff; }
.pms-board .pms-fd-table th { font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: var(--bs-secondary-color, #64748b); background: var(--bs-tertiary-bg, #f8fafc); padding: .75rem 1rem; }
.pms-board .pms-fd-table td { padding: .85rem 1rem; }
.pms-board .pms-mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .8rem; }
html.dark .pms-board .pms-kpi,
html.dark .pms-board .pms-card { background: var(--gogo-paper, #1f2430); border-color: var(--gogo-border-soft, rgba(255, 255, 255, .1)); }
html.dark .pms-board .pms-pills,
html.dark .pms-board .pms-fd-table th { background: var(--gogo-subtle, rgba(255, 255, 255, .04)); border-color: var(--gogo-border-soft, rgba(255, 255, 255, .09)); }
html.dark .pms-board .pms-kpi__icon { background: rgba(245, 158, 45, .16); color: #f59e2d; }
html.dark .pms-board .pms-pills .nav-link.active { background: #f59e2d; color: #16243d; }
@media (max-width: 1199.98px) { .pms-board .pms-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 575.98px) { .pms-board .pms-kpi-grid { grid-template-columns: 1fr; } }
</style>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5 pms-board">
            <?php
            $contentHeaderTitle = 'Front Desk Board';
            $contentHeaderIcon = 'bell-concierge';
            $contentHeaderSubtitle = '<p class="text-muted small mb-0">Live check-ins, check-outs, in-house stays, and cash shift summary for <strong>' . $e($format->dayDate($date)) . '</strong>.</p>';
            $contentHeaderActions = '<form method="get" action="" class="d-inline-flex align-items-center gap-2">'
                . '<input type="hidden" name="module" value="booking"><input type="hidden" name="view" value="frontdesk">'
                . '<input type="date" name="date" value="' . $e($date) . '" class="form-control form-control-sm" onchange="this.form.submit()">'
                . '</form> '
                . ($canEdit ? '<a href="module=booking&amp;view=edit" class="btn btn-primary"><i class="fa-light fa-plus me-1"></i>Walk-In Booking</a> ' : '')
                . '<a href="module=booking&amp;view=housekeeping" class="btn btn-outline-secondary"><i class="fa-light fa-broom me-1"></i>Housekeeping</a> '
                . '<a href="module=booking&amp;view=reports" class="btn btn-outline-secondary"><i class="fa-light fa-chart-line me-1"></i>Reports</a> '
                . '<a href="module=booking&amp;view=list" class="btn btn-outline-secondary"><i class="fa-light fa-list me-1"></i>List</a>';
            require SYSBASE . PMS_ADMIN_FOLDER . '/views/partials/content_header.php';
            ?>

            <div class="pms-kpi-grid">
                <div class="pms-kpi pms-kpi--arr">
                    <span class="pms-kpi__icon"><i class="fa-light fa-arrow-right-to-bracket"></i></span>
                    <div><div class="pms-kpi__label">Check-ins</div><div class="pms-kpi__val"><?php echo count($arrivals); ?></div></div>
                </div>
                <div class="pms-kpi pms-kpi--dep">
                    <span class="pms-kpi__icon"><i class="fa-light fa-arrow-right-from-bracket"></i></span>
                    <div><div class="pms-kpi__label">Check-outs</div><div class="pms-kpi__val"><?php echo count($departures); ?></div></div>
                </div>
                <div class="pms-kpi pms-kpi--in">
                    <span class="pms-kpi__icon"><i class="fa-light fa-bed"></i></span>
                    <div><div class="pms-kpi__label">In House</div><div class="pms-kpi__val"><?php echo count($inHouse); ?></div></div>
                </div>
                <div class="pms-kpi pms-kpi--pen">
                    <span class="pms-kpi__icon"><i class="fa-light fa-hourglass-half"></i></span>
                    <div><div class="pms-kpi__label">Pending / Awaiting</div><div class="pms-kpi__val"><?php echo count($pending); ?></div></div>
                </div>
                <div class="pms-kpi pms-kpi--cash">
                    <span class="pms-kpi__icon"><i class="fa-light fa-cash-register"></i></span>
                    <div><div class="pms-kpi__label">Cash Today</div><div class="pms-kpi__val fs-5"><?php echo $e($format->amount(number_format($cashToday, 2, '.', ''))); ?></div></div>
                </div>
            </div>

            <div class="card pms-card mb-4">
                <ul class="nav nav-pills pms-pills" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#fd-arrivals" type="button" role="tab">Check-ins <span class="badge bg-light text-dark ms-1"><?php echo count($arrivals); ?></span></button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#fd-departures" type="button" role="tab">Check-outs <span class="badge bg-light text-dark ms-1"><?php echo count($departures); ?></span></button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#fd-inhouse" type="button" role="tab">In House <span class="badge bg-light text-dark ms-1"><?php echo count($inHouse); ?></span></button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#fd-pending" type="button" role="tab">Pending / Awaiting <span class="badge bg-light text-dark ms-1"><?php echo count($pending); ?></span></button>
                    </li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="fd-arrivals" role="tabpanel"><?php $renderRows($arrivals, 'arrivals'); ?></div>
                    <div class="tab-pane fade" id="fd-departures" role="tabpanel"><?php $renderRows($departures, 'departures'); ?></div>
                    <div class="tab-pane fade" id="fd-inhouse" role="tabpanel"><?php $renderRows($inHouse, 'inhouse'); ?></div>
                    <div class="tab-pane fade" id="fd-pending" role="tabpanel"><?php $renderRows($pending, 'pending'); ?></div>
                </div>
            </div>
        </main>
    </div>
</div>
