<?php

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Extensions\Multiresorts\Services\PmsOperationsService;

debug_backtrace() || die('Direct access not permitted');

$e = static fn($v) => HtmlUtils::escape((string) $v);
$units = $hkUnits ?? [];
$counts = [
    'all' => count($units),
    PmsOperationsService::HK_CLEAN => 0,
    PmsOperationsService::HK_DIRTY => 0,
    PmsOperationsService::HK_INSPECTED => 0,
    PmsOperationsService::HK_OOO => 0,
];
foreach ($units as $u) {
    $st = (string) ($u['status'] ?? PmsOperationsService::HK_CLEAN);
    if (isset($counts[$st])) {
        $counts[$st]++;
    }
}
$meta = [
    PmsOperationsService::HK_CLEAN => ['label' => 'Clean', 'tone' => 'success', 'icon' => 'fa-sparkles'],
    PmsOperationsService::HK_DIRTY => ['label' => 'Dirty', 'tone' => 'warning', 'icon' => 'fa-broom'],
    PmsOperationsService::HK_INSPECTED => ['label' => 'Inspected', 'tone' => 'primary', 'icon' => 'fa-shield-check'],
    PmsOperationsService::HK_OOO => ['label' => 'Out of Order', 'tone' => 'danger', 'icon' => 'fa-wrench'],
];
?>
<style>
.pms-hk .pms-hk-filters { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: 1.25rem; }
.pms-hk .pms-hk-pill { border-radius: 9999px; font-weight: 700; font-size: .84rem; padding: .45rem .95rem; border: 1px solid rgba(15, 23, 42, .12); background: var(--bs-body-bg, #fff); color: var(--bs-body-color, #334155); cursor: pointer; }
.pms-hk .pms-hk-pill.active { background: #16243d; border-color: #16243d; color: #fff; }
.pms-hk .pms-hk-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; }
.pms-hk .pms-unit-card { border: 1px solid rgba(15, 23, 42, .08); border-radius: 1rem; background: var(--bs-body-bg, #fff); box-shadow: 0 4px 16px rgba(15, 23, 42, .04); overflow: hidden; display: flex; flex-direction: column; }
.pms-hk .pms-unit-card.is-dirty { border-top: 4px solid #f59e0b; }
.pms-hk .pms-unit-card.is-clean { border-top: 4px solid #10b981; }
.pms-hk .pms-unit-card.is-inspected { border-top: 4px solid #2563eb; }
.pms-hk .pms-unit-card.is-out_of_order { border-top: 4px solid #ef4444; }
.pms-hk .pms-unit-head { display: flex; justify-content: space-between; align-items: flex-start; gap: .5rem; padding: 1rem 1.1rem .7rem; }
.pms-hk .pms-unit-body { padding: 0 1.1rem 1.1rem; display: flex; flex-direction: column; gap: .65rem; flex: 1; }
.pms-hk .pms-occ-box { padding: .5rem .7rem; border-radius: .65rem; background: var(--bs-tertiary-bg, #f1f5f9); font-size: .82rem; }
html.dark .pms-hk .pms-unit-card,
html.dark .pms-hk .pms-hk-pill { background: var(--gogo-paper, #1f2430); border-color: var(--gogo-border-soft, rgba(255, 255, 255, .12)); color: var(--gogo-text, #e2e8f0); }
html.dark .pms-hk .pms-hk-pill.active { background: #f59e2d; border-color: #f59e2d; color: #16243d; }
html.dark .pms-hk .pms-occ-box { background: var(--gogo-subtle, rgba(255, 255, 255, .05)); }
@media (max-width: 1199.98px) { .pms-hk .pms-hk-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 575.98px) { .pms-hk .pms-hk-grid { grid-template-columns: 1fr; } }
</style>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5 pms-hk">
            <?php
            $isHkView = !empty($isHousekeeping);
            $contentHeaderTitle = 'Housekeeping Board';
            $contentHeaderIcon = 'broom';
            $contentHeaderSubtitle = $isHkView
                ? '<p class="text-muted small mb-0">Track room turnaround and maintenance status. Guest details are hidden to protect privacy.</p>'
                : '<p class="text-muted small mb-0">Track every physical room unit. Rooms automatically switch to <strong>Dirty</strong> upon guest checkout.</p>';
            $contentHeaderActions = $isHkView
                ? ''
                : '<a href="module=booking&amp;view=frontdesk" class="btn btn-outline-secondary"><i class="fa-light fa-bell-concierge me-1"></i>Front Desk</a> '
                  . '<a href="module=booking&amp;view=planning" class="btn btn-outline-secondary"><i class="fa-light fa-calendar-days me-1"></i>Planning</a> '
                  . '<a href="module=booking&amp;view=list" class="btn btn-outline-secondary"><i class="fa-light fa-list me-1"></i>List</a>';
            require SYSBASE . PMS_ADMIN_FOLDER . '/views/partials/content_header.php';
            ?>

            <div class="alert-container">
                <div class="alert alert-success alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-warning alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-danger alert-dismissible fade show" role="alert"></div>
            </div>

            <div class="pms-hk-filters" role="group" aria-label="Filter rooms by status">
                <button type="button" class="pms-hk-pill active" data-hk-filter="all">All Rooms (<?php echo $counts['all']; ?>)</button>
                <?php foreach ($meta as $st => $m): ?>
                    <button type="button" class="pms-hk-pill" data-hk-filter="<?php echo $e($st); ?>">
                        <i class="fa-light <?php echo $e($m['icon']); ?> me-1"></i><?php echo $e($m['label']); ?> (<?php echo $counts[$st]; ?>)
                    </button>
                <?php endforeach; ?>
            </div>

            <?php if ($units === []): ?>
                <div class="alert alert-info">No published room units found. Add rooms in the Catalogue module first.</div>
            <?php else: ?>
                <div class="pms-hk-grid" id="pms-hk-grid">
                    <?php foreach ($units as $u):
                        $st = (string) ($u['status'] ?? PmsOperationsService::HK_CLEAN);
                        $m = $meta[$st] ?? $meta[PmsOperationsService::HK_CLEAN];
                        $occ = $u['occupiedBy'] ?? null;
                        ?>
                        <article class="pms-unit-card is-<?php echo $e($st); ?>" data-hk-status="<?php echo $e($st); ?>">
                            <div class="pms-unit-head">
                                <div>
                                    <div class="fw-bold fs-5"><?php echo $e($u['unitName'] ?? ('Unit ' . (int) $u['unit'])); ?></div>
                                    <div class="small text-muted"><?php echo $e($u['roomTitle']); ?> · <?php echo $e($u['hotelTitle']); ?></div>
                                </div>
                                <span class="badge rounded-pill bg-<?php echo $e($m['tone']); ?><?php echo $m['tone'] === 'warning' ? ' text-dark' : ''; ?>">
                                    <i class="fa-light <?php echo $e($m['icon']); ?> me-1"></i><?php echo $e($m['label']); ?>
                                </span>
                            </div>
                            <div class="pms-unit-body">
                                <?php if (is_array($occ)): ?>
                                    <div class="pms-occ-box">
                                        <i class="fa-light fa-bed me-1 text-primary"></i>
                                        <?php if ($isHkView || empty($occ['booking_id'])): ?>
                                            <strong>Occupied</strong>
                                            <div class="text-muted mt-1">Check-out <?php echo $e(gmdate('M j, Y', (int) $occ['departure'])); ?></div>
                                        <?php else: ?>
                                            Occupied by <strong><a href="module=booking&amp;view=form&amp;id=<?php echo (int) $occ['booking_id']; ?>" class="text-decoration-none"><?php echo $e(trim(($occ['firstname'] ?? '') . ' ' . ($occ['lastname'] ?? '')) ?: 'Guest'); ?></a></strong>
                                            <div class="text-muted mt-1">Check-out <?php echo $e(gmdate('M j, Y', (int) $occ['departure'])); ?> · <?php echo $e($occ['reference']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="pms-occ-box text-muted"><i class="fa-light fa-door-open me-1"></i> Vacant today</div>
                                <?php endif; ?>

                                <form method="post" action="module=booking&amp;view=housekeeping" class="mt-auto d-grid gap-2">
                                    <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                    <input type="hidden" name="room_id" value="<?php echo (int) $u['roomId']; ?>">
                                    <input type="hidden" name="unit" value="<?php echo (int) $u['unit']; ?>">
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="form-label small mb-1 fw-semibold">Status</label>
                                            <select name="status" class="form-select form-select-sm">
                                                <?php foreach (PmsOperationsService::HK_LABELS as $k => $lbl): ?>
                                                    <option value="<?php echo $e($k); ?>"<?php echo $st === $k ? ' selected' : ''; ?>><?php echo $e($lbl); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small mb-1 fw-semibold">Assignee</label>
                                            <input type="text" name="assignee" class="form-control form-control-sm" value="<?php echo $e($u['assignee'] ?? ''); ?>" placeholder="Staff name" maxlength="80">
                                        </div>
                                    </div>
                                    <input type="text" name="note" class="form-control form-control-sm" value="<?php echo $e($u['note'] ?? ''); ?>" placeholder="Maintenance or cleaning note..." maxlength="250">
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <span class="small text-muted"><?php echo !empty($u['updatedAt']) ? 'Updated ' . $e(date('M j · g:i A', (int) $u['updatedAt'])) : 'Not updated yet'; ?></span>
                                        <button type="submit" class="btn btn-sm btn-primary"><i class="fa-light fa-check me-1"></i>Save</button>
                                    </div>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
(function () {
    var pills = document.querySelectorAll('[data-hk-filter]');
    var cards = document.querySelectorAll('[data-hk-status]');
    pills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            var filter = pill.getAttribute('data-hk-filter');
            pills.forEach(function (p) { p.classList.remove('active'); });
            pill.classList.add('active');
            cards.forEach(function (card) {
                card.style.display = (filter === 'all' || card.getAttribute('data-hk-status') === filter) ? '' : 'none';
            });
        });
    });
})();
</script>
