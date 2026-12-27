<?php

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Extensions\Multiresorts\Pricing\Stay;

debug_backtrace() || die('Direct access not permitted');

$e = static fn($v) => HtmlUtils::escape((string) $v);
$r = $report;
$format = $reportFormat;
$money = static fn($v) => $format->amount(number_format((float) $v, 2, '.', ''));
$today = Stay::today();
$csvUrl = 'module=booking&view=reports&from=' . rawurlencode($r['from']) . '&to=' . rawurlencode($r['to']) . '&format=csv';
$maxMethod = 1.0;
foreach ($r['paymentsByMethod'] as $pm) {
    $maxMethod = max($maxMethod, (float) $pm['total']);
}
$maxSource = max(1, ...(array_values($r['sources']) ?: [1]));
?>
<style>
.pms-rep .pms-kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .9rem; margin-bottom: 1.25rem; }
.pms-rep .pms-kpi { border: 1px solid rgba(15, 23, 42, .08); border-radius: 1rem; padding: 1.1rem 1.2rem; background: var(--bs-body-bg, #fff); box-shadow: 0 4px 16px rgba(15, 23, 42, .04); }
.pms-rep .pms-kpi__label { font-size: .72rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--bs-secondary-color, #64748b); margin-bottom: .35rem; }
.pms-rep .pms-kpi__val { font-size: 1.55rem; font-weight: 800; color: var(--bs-body-color, #0f172a); line-height: 1.15; }
.pms-rep .pms-kpi__sub { font-size: .78rem; color: var(--bs-secondary-color, #64748b); margin-top: .25rem; }
.pms-rep .pms-card { border: 1px solid rgba(15, 23, 42, .08); border-radius: 1rem; overflow: hidden; box-shadow: 0 6px 22px rgba(15, 23, 42, .04); }
.pms-rep .pms-card__head { padding: .95rem 1.25rem; border-bottom: 1px solid rgba(15, 23, 42, .07); background: var(--bs-tertiary-bg, #f8fafc); font-size: .82rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; }
.pms-rep .pms-bar-track { height: 8px; border-radius: 9999px; background: rgba(15, 23, 42, .08); overflow: hidden; margin-top: .35rem; }
.pms-rep .pms-bar-fill { height: 100%; border-radius: 9999px; background: linear-gradient(90deg, #16243d, #f59e2d); }
html.dark .pms-rep .pms-kpi,
html.dark .pms-rep .pms-card { background: var(--gogo-paper, #1f2430); border-color: var(--gogo-border-soft, rgba(255, 255, 255, .1)); }
html.dark .pms-rep .pms-card__head { background: var(--gogo-subtle, rgba(255, 255, 255, .04)); border-color: var(--gogo-border-soft, rgba(255, 255, 255, .09)); }
html.dark .pms-rep .pms-bar-track { background: rgba(255, 255, 255, .1); }
@media (max-width: 1199.98px) { .pms-rep .pms-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 575.98px) { .pms-rep .pms-kpi-grid { grid-template-columns: 1fr; } }
</style>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5 pms-rep">
            <?php
            $contentHeaderTitle = 'Revenue & Operations Reports';
            $contentHeaderIcon = 'chart-line';
            $contentHeaderSubtitle = '<p class="text-muted small mb-0">Occupancy %, ADR, RevPAR, payment collections, and booking source breakdown (' . $e($format->dayDate($r['from'])) . ' → ' . $e($format->dayDate($r['to'])) . ').</p>';
            $contentHeaderActions = '<a href="' . $e($csvUrl) . '" class="btn btn-success"><i class="fa-light fa-file-csv me-1"></i>Export CSV</a> '
                . '<a href="module=booking&amp;view=frontdesk" class="btn btn-outline-secondary"><i class="fa-light fa-bell-concierge me-1"></i>Front Desk</a> '
                . '<a href="module=booking&amp;view=list" class="btn btn-outline-secondary"><i class="fa-light fa-list me-1"></i>List</a>';
            require SYSBASE . PMS_ADMIN_FOLDER . '/views/partials/content_header.php';
            ?>

            <div class="card pms-card mb-4">
                <div class="card-body d-flex flex-wrap align-items-end justify-content-between gap-3">
                    <form method="get" action="" class="d-flex flex-wrap align-items-end gap-2">
                        <input type="hidden" name="module" value="booking">
                        <input type="hidden" name="view" value="reports">
                        <div>
                            <label class="form-label small fw-semibold mb-1" for="rep-from">From</label>
                            <input type="date" id="rep-from" name="from" class="form-control form-control-sm" value="<?php echo $e($r['from']); ?>">
                        </div>
                        <div>
                            <label class="form-label small fw-semibold mb-1" for="rep-to">To</label>
                            <input type="date" id="rep-to" name="to" class="form-control form-control-sm" value="<?php echo $e($r['to']); ?>">
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fa-light fa-filter me-1"></i>Apply</button>
                    </form>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="module=booking&amp;view=reports&amp;from=<?php echo $e(Stay::addDays($today, -6)); ?>&amp;to=<?php echo $e($today); ?>" class="btn btn-sm btn-outline-secondary">Last 7 days</a>
                        <a href="module=booking&amp;view=reports&amp;from=<?php echo $e(Stay::addDays($today, -29)); ?>&amp;to=<?php echo $e($today); ?>" class="btn btn-sm btn-outline-secondary">Last 30 days</a>
                        <a href="module=booking&amp;view=reports&amp;from=<?php echo $e(date('Y-m-01')); ?>&amp;to=<?php echo $e($today); ?>" class="btn btn-sm btn-outline-secondary">This Month</a>
                        <a href="module=booking&amp;view=reports&amp;from=<?php echo $e(date('Y-01-01')); ?>&amp;to=<?php echo $e($today); ?>" class="btn btn-sm btn-outline-secondary">Year to Date</a>
                    </div>
                </div>
            </div>

            <div class="pms-kpi-grid">
                <div class="pms-kpi">
                    <div class="pms-kpi__label">Occupancy Rate</div>
                    <div class="pms-kpi__val"><?php echo $e(number_format((float) $r['occupancyPct'], 1)); ?>%</div>
                    <div class="pms-kpi__sub"><?php echo (int) $r['roomNightsSold']; ?> / <?php echo (int) $r['availableRoomNights']; ?> room nights</div>
                </div>
                <div class="pms-kpi">
                    <div class="pms-kpi__label">ADR (Avg Daily Rate)</div>
                    <div class="pms-kpi__val"><?php echo $e($money($r['adr'])); ?></div>
                    <div class="pms-kpi__sub">Revenue per sold room night</div>
                </div>
                <div class="pms-kpi">
                    <div class="pms-kpi__label">RevPAR</div>
                    <div class="pms-kpi__val"><?php echo $e($money($r['revpar'])); ?></div>
                    <div class="pms-kpi__sub">Across <?php echo (int) $r['roomCount']; ?> active rooms</div>
                </div>
                <div class="pms-kpi">
                    <div class="pms-kpi__label">Gross Revenue</div>
                    <div class="pms-kpi__val text-success"><?php echo $e($money($r['revenue'])); ?></div>
                    <div class="pms-kpi__sub"><?php echo (int) $r['activeBookings']; ?> active bookings</div>
                </div>
                <div class="pms-kpi">
                    <div class="pms-kpi__label">Collected Payments</div>
                    <div class="pms-kpi__val"><?php echo $e($money($r['collected'])); ?></div>
                    <div class="pms-kpi__sub">Confirmed receipts in range</div>
                </div>
                <div class="pms-kpi">
                    <div class="pms-kpi__label">Outstanding Balance</div>
                    <div class="pms-kpi__val text-warning-emphasis"><?php echo $e($money($r['outstanding'])); ?></div>
                    <div class="pms-kpi__sub">Uncollected on active stays</div>
                </div>
                <div class="pms-kpi">
                    <div class="pms-kpi__label">Cancelled Bookings</div>
                    <div class="pms-kpi__val"><?php echo (int) $r['cancelledBookings']; ?></div>
                    <div class="pms-kpi__sub">Within selected stay window</div>
                </div>
                <div class="pms-kpi">
                    <div class="pms-kpi__label">Cancellation Rate</div>
                    <div class="pms-kpi__val"><?php echo $e(number_format((float) $r['cancellationRate'], 1)); ?>%</div>
                    <div class="pms-kpi__sub">Of <?php echo (int) ($r['activeBookings'] + $r['cancelledBookings']); ?> total bookings</div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="card pms-card h-100">
                        <div class="pms-card__head"><i class="fa-light fa-credit-card me-2"></i>Collections by Payment Method</div>
                        <div class="card-body">
                            <?php if ($r['paymentsByMethod'] === []): ?>
                                <p class="text-muted mb-0">No paid transactions recorded in this date range.</p>
                            <?php else: ?>
                                <div class="d-grid gap-3">
                                    <?php foreach ($r['paymentsByMethod'] as $pm):
                                        $pct = (int) round(((float) $pm['total'] / $maxMethod) * 100);
                                        ?>
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center small">
                                                <strong><?php echo $e(ucwords(str_replace('_', ' ', (string) $pm['method']))); ?> <span class="text-muted fw-normal">(<?php echo (int) $pm['cnt']; ?> txn)</span></strong>
                                                <span class="fw-bold"><?php echo $e($money($pm['total'])); ?></span>
                                            </div>
                                            <div class="pms-bar-track"><div class="pms-bar-fill" style="width: <?php echo $pct; ?>%;"></div></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card pms-card h-100">
                        <div class="pms-card__head"><i class="fa-light fa-globe me-2"></i>Bookings by Source / Channel</div>
                        <div class="card-body">
                            <?php if ($r['sources'] === []): ?>
                                <p class="text-muted mb-0">No active bookings in this date range.</p>
                            <?php else: ?>
                                <div class="d-grid gap-3">
                                    <?php foreach ($r['sources'] as $src => $cnt):
                                        $pct = (int) round(((int) $cnt / $maxSource) * 100);
                                        ?>
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center small">
                                                <strong><?php echo $e(ucwords(str_replace('_', ' ', (string) $src))); ?></strong>
                                                <span class="fw-bold"><?php echo (int) $cnt; ?> booking<?php echo (int) $cnt === 1 ? '' : 's'; ?></span>
                                            </div>
                                            <div class="pms-bar-track"><div class="pms-bar-fill" style="width: <?php echo $pct; ?>%;"></div></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
