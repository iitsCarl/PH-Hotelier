<?php

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Extensions\Multiresorts\Services\PmsOperationsService;

debug_backtrace() || die('Direct access not permitted');

$e = static fn($v) => HtmlUtils::escape((string) $v);
$units = $hkUnits ?? [];
$isHkView = !empty($isHousekeeping);
$activeRoomId = (int) ($openRoomId ?? 0);
$taskList = PmsOperationsService::HK_TASKS;
$taskTotal = count($taskList);

$counts = [
    'all' => count($units),
    PmsOperationsService::HK_CLEAN => 0,
    PmsOperationsService::HK_DIRTY => 0,
    PmsOperationsService::HK_INSPECTED => 0,
    PmsOperationsService::HK_OOO => 0,
];

// Group units by room type so the main view is a crisp, scannable room list.
$roomGroups = [];
foreach ($units as $u) {
    $st = (string) ($u['status'] ?? PmsOperationsService::HK_CLEAN);
    if (isset($counts[$st])) {
        $counts[$st]++;
    }
    $rId = (int) $u['roomId'];
    if (!isset($roomGroups[$rId])) {
        $roomGroups[$rId] = [
            'roomId' => $rId,
            'roomTitle' => (string) $u['roomTitle'],
            'hotelTitle' => (string) $u['hotelTitle'],
            'units' => [],
            'counts' => [
                PmsOperationsService::HK_CLEAN => 0,
                PmsOperationsService::HK_DIRTY => 0,
                PmsOperationsService::HK_INSPECTED => 0,
                PmsOperationsService::HK_OOO => 0,
            ],
            'occupied' => 0,
            'vacant' => 0,
        ];
    }
    $roomGroups[$rId]['units'][] = $u;
    if (isset($roomGroups[$rId]['counts'][$st])) {
        $roomGroups[$rId]['counts'][$st]++;
    }
    if (is_array($u['occupiedBy'] ?? null)) {
        $roomGroups[$rId]['occupied']++;
    } else {
        $roomGroups[$rId]['vacant']++;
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
.pms-hk .pms-kpi-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .8rem; margin-bottom: 1.15rem; }
.pms-hk .pms-kpi { border: 1px solid rgba(15, 23, 42, .08); border-radius: 1rem; padding: .9rem 1.05rem; background: var(--bs-body-bg, #fff); box-shadow: 0 4px 14px rgba(15, 23, 42, .04); display: flex; align-items: center; gap: .75rem; cursor: pointer; transition: border-color .15s, transform .15s; text-align: left; }
.pms-hk .pms-kpi:hover { transform: translateY(-1px); border-color: rgba(22, 36, 61, .25); }
.pms-hk .pms-kpi.is-active { border-color: #16243d; box-shadow: 0 0 0 2px rgba(22, 36, 61, .12); }
.pms-hk .pms-kpi__icon { width: 40px; height: 40px; border-radius: .75rem; display: inline-flex; align-items: center; justify-content: center; flex: none; font-size: 1.05rem; background: rgba(22, 36, 61, .08); color: #16243d; }
.pms-hk .pms-kpi--clean .pms-kpi__icon { background: rgba(16, 185, 129, .14); color: #059669; }
.pms-hk .pms-kpi--dirty .pms-kpi__icon { background: rgba(245, 158, 11, .16); color: #b45309; }
.pms-hk .pms-kpi--inspected .pms-kpi__icon { background: rgba(37, 99, 235, .14); color: #2563eb; }
.pms-hk .pms-kpi--out_of_order .pms-kpi__icon { background: rgba(239, 68, 68, .14); color: #dc2626; }
.pms-hk .pms-kpi__label { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--bs-secondary-color, #64748b); }
.pms-hk .pms-kpi__val { font-size: 1.35rem; font-weight: 800; line-height: 1.15; color: var(--bs-body-color, #0f172a); }

.pms-hk .pms-card { border: 1px solid rgba(15, 23, 42, .08); border-radius: 1rem; overflow: hidden; box-shadow: 0 6px 22px rgba(15, 23, 42, .04); background: var(--bs-body-bg, #fff); }
.pms-hk .pms-list-table th { font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: var(--bs-secondary-color, #64748b); background: var(--bs-tertiary-bg, #f8fafc); padding: .8rem 1.1rem; }
.pms-hk .pms-list-table td { padding: .95rem 1.1rem; vertical-align: middle; }
.pms-hk .pms-list-row { cursor: pointer; transition: background-color .12s; }
.pms-hk .pms-list-row:hover { background: rgba(245, 158, 45, .06); }
.pms-hk .pms-ready-bar { height: 7px; border-radius: 999px; background: rgba(15, 23, 42, .08); overflow: hidden; min-width: 110px; }
.pms-hk .pms-ready-bar > span { display: block; height: 100%; background: linear-gradient(90deg, #10b981, #2563eb); }

.pms-hk-modal .modal-header { background: #16243d; color: #fff; border-bottom: 0; padding: 1rem 1.5rem; }
.pms-hk-modal .modal-header .btn-close { filter: invert(1) grayscale(100%) brightness(200%); }
.pms-hk-modal .modal-body { background: var(--bs-tertiary-bg, #f4f6fa); padding: 1.25rem 1.5rem; }
.pms-hk-bulkbar { border: 1px solid rgba(15, 23, 42, .09); border-radius: .85rem; padding: .75rem 1rem; background: var(--bs-body-bg, #fff); }
.pms-hk-unit-table { background: var(--bs-body-bg, #fff); border-radius: .85rem; overflow: hidden; border: 1px solid rgba(15, 23, 42, .08); }
.pms-hk-unit-table th { font-size: .7rem; text-transform: uppercase; letter-spacing: .05em; color: var(--bs-secondary-color, #64748b); background: var(--bs-tertiary-bg, #f8fafc); padding: .7rem .85rem; white-space: nowrap; }
.pms-hk-unit-table td { padding: .65rem .85rem; vertical-align: middle; }
.pms-hk-unit-row.is-dirty td:first-child { box-shadow: inset 4px 0 0 #f59e0b; }
.pms-hk-unit-row.is-clean td:first-child { box-shadow: inset 4px 0 0 #10b981; }
.pms-hk-unit-row.is-inspected td:first-child { box-shadow: inset 4px 0 0 #2563eb; }
.pms-hk-unit-row.is-out_of_order td:first-child { box-shadow: inset 4px 0 0 #ef4444; }
.pms-hk-todo-panel { background: rgba(22, 36, 61, .03); border-top: 1px dashed rgba(15, 23, 42, .12); padding: .75rem 1rem; }
.pms-hk-todo-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .45rem 1rem; }

html.dark .pms-hk .pms-kpi,
html.dark .pms-hk .pms-card,
html.dark .pms-hk-bulkbar,
html.dark .pms-hk-unit-table { background: var(--gogo-paper, #1f2430); border-color: var(--gogo-border-soft, rgba(255, 255, 255, .12)); }
html.dark .pms-hk .pms-kpi.is-active { border-color: #f59e2d; box-shadow: 0 0 0 2px rgba(245, 158, 45, .22); }
html.dark .pms-hk .pms-list-table th,
html.dark .pms-hk-unit-table th { background: var(--gogo-subtle, rgba(255, 255, 255, .05)); border-color: var(--gogo-border-soft, rgba(255, 255, 255, .1)); }
html.dark .pms-hk-modal .modal-body { background: #141821; }
html.dark .pms-hk-todo-panel { background: rgba(255, 255, 255, .03); border-top-color: rgba(255, 255, 255, .12); }

@media (max-width: 1199.98px) { .pms-hk .pms-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 767.98px) { .pms-hk .pms-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .pms-hk-todo-grid { grid-template-columns: 1fr; } }
</style>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5 pms-hk">
            <?php
            $contentHeaderTitle = 'Housekeeping Board';
            $contentHeaderIcon = 'broom';
            $contentHeaderSubtitle = $isHkView
                ? '<p class="text-muted small mb-0">Select any room type to manage all room numbers and housekeeping to-do checklists. Guest details are hidden to protect privacy.</p>'
                : '<p class="text-muted small mb-0">Select any room type to view all unit numbers, bulk-update statuses, and track cleaning to-do checklists.</p>';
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

            <div class="pms-kpi-grid" role="group" aria-label="Filter room types by status">
                <button type="button" class="pms-kpi is-active" data-hk-filter="all">
                    <span class="pms-kpi__icon"><i class="fa-light fa-bed"></i></span>
                    <div><div class="pms-kpi__label">All Units</div><div class="pms-kpi__val"><?php echo $counts['all']; ?></div></div>
                </button>
                <?php foreach ($meta as $st => $m): ?>
                    <button type="button" class="pms-kpi pms-kpi--<?php echo $e($st); ?>" data-hk-filter="<?php echo $e($st); ?>">
                        <span class="pms-kpi__icon"><i class="fa-light <?php echo $e($m['icon']); ?>"></i></span>
                        <div><div class="pms-kpi__label"><?php echo $e($m['label']); ?></div><div class="pms-kpi__val"><?php echo $counts[$st]; ?></div></div>
                    </button>
                <?php endforeach; ?>
            </div>

            <?php if ($roomGroups === []): ?>
                <div class="alert alert-info">No published room units found. Add rooms in the Catalogue module first.</div>
            <?php else: ?>
                <div class="card pms-card mb-4">
                    <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="fw-bold"><i class="fa-light fa-door-open me-2 text-primary"></i>Room Types (<?php echo count($roomGroups); ?>)</div>
                        <input type="search" id="hk-room-search" class="form-control form-control-sm" style="max-width:280px" placeholder="Search room type, unit #, assignee…">
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 pms-list-table">
                            <thead>
                                <tr>
                                    <th>Room Type</th>
                                    <th class="text-center">Units</th>
                                    <th>Status Breakdown</th>
                                    <th>Occupancy</th>
                                    <th style="min-width:150px">Ready Progress</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($roomGroups as $rg):
                                    $rId = $rg['roomId'];
                                    $totalU = count($rg['units']);
                                    $readyU = $rg['counts'][PmsOperationsService::HK_CLEAN] + $rg['counts'][PmsOperationsService::HK_INSPECTED];
                                    $readyPct = $totalU > 0 ? (int) round(($readyU / $totalU) * 100) : 0;
                                    $hasStatuses = [];
                                    $searchParts = [strtolower($rg['roomTitle']), strtolower($rg['hotelTitle'])];
                                    foreach ($rg['units'] as $ru) {
                                        $hasStatuses[(string) $ru['status']] = true;
                                        $searchParts[] = strtolower((string) $ru['unitName']);
                                        $searchParts[] = strtolower((string) $ru['assignee']);
                                        $searchParts[] = strtolower((string) $ru['note']);
                                    }
                                    $statusesAttr = implode(' ', array_keys($hasStatuses));
                                ?>
                                    <tr class="pms-list-row" data-bs-toggle="modal" data-bs-target="#hkRoomModal-<?php echo $rId; ?>" data-hk-group-statuses="<?php echo $e($statusesAttr); ?>" data-hk-search="<?php echo $e(implode(' ', $searchParts)); ?>">
                                        <td>
                                            <div class="fw-bold"><?php echo $e($rg['roomTitle']); ?></div>
                                            <div class="small text-muted"><?php echo $e($rg['hotelTitle']); ?></div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-light text-dark border fs-6"><?php echo $totalU; ?></span>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                <?php foreach ($meta as $st => $m):
                                                    if ($rg['counts'][$st] <= 0) {
                                                        continue;
                                                    }
                                                ?>
                                                    <span class="badge rounded-pill bg-<?php echo $e($m['tone']); ?><?php echo $m['tone'] === 'warning' ? ' text-dark' : ''; ?>">
                                                        <i class="fa-light <?php echo $e($m['icon']); ?> me-1"></i><?php echo $rg['counts'][$st]; ?> <?php echo $e($m['label']); ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                        <td class="small text-nowrap">
                                            <?php if ($rg['occupied'] > 0): ?>
                                                <span class="fw-semibold text-primary"><?php echo $rg['occupied']; ?> occupied</span>
                                            <?php else: ?>
                                                <span class="text-muted">0 occupied</span>
                                            <?php endif; ?>
                                            <span class="text-muted"> · <?php echo $rg['vacant']; ?> vacant</span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="pms-ready-bar flex-grow-1"><span style="width:<?php echo $readyPct; ?>%"></span></div>
                                                <span class="small fw-semibold text-nowrap"><?php echo $readyU; ?>/<?php echo $totalU; ?></span>
                                            </div>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#hkRoomModal-<?php echo $rId; ?>">
                                                <i class="fa-light fa-list-check me-1"></i>Open Units (<?php echo $totalU; ?>)
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php foreach ($roomGroups as $rg):
                    $rId = $rg['roomId'];
                    $totalU = count($rg['units']);
                ?>
                    <div class="modal fade pms-hk-modal" id="hkRoomModal-<?php echo $rId; ?>" tabindex="-1" aria-labelledby="hkRoomModalLabel-<?php echo $rId; ?>" aria-hidden="true" data-hk-room-id="<?php echo $rId; ?>">
                        <div class="modal-dialog modal-fullscreen">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <div class="d-flex flex-wrap align-items-center gap-3">
                                        <div>
                                            <h5 class="modal-title fw-bold mb-0" id="hkRoomModalLabel-<?php echo $rId; ?>">
                                                <i class="fa-light fa-broom me-2 text-warning"></i><?php echo $e($rg['roomTitle']); ?>
                                            </h5>
                                            <div class="small opacity-75"><?php echo $e($rg['hotelTitle']); ?> · <?php echo $totalU; ?> physical unit<?php echo $totalU === 1 ? '' : 's'; ?></div>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach ($meta as $st => $m): ?>
                                                <span class="badge rounded-pill bg-<?php echo $e($m['tone']); ?><?php echo $m['tone'] === 'warning' ? ' text-dark' : ''; ?>">
                                                    <?php echo $rg['counts'][$st]; ?> <?php echo $e($m['label']); ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>

                                <div class="modal-body">
                                    <!-- Bulk Update Toolbar -->
                                    <form method="post" action="module=booking&amp;view=housekeeping" class="pms-hk-bulkbar mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2" id="hk-bulk-form-<?php echo $rId; ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                        <input type="hidden" name="do" value="bulk_update">
                                        <input type="hidden" name="room_id" value="<?php echo $rId; ?>">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <label class="form-check-label small fw-bold d-inline-flex align-items-center gap-2 me-2">
                                                <input type="checkbox" class="form-check-input mt-0" data-hk-select-all="<?php echo $rId; ?>">
                                                Select All
                                            </label>
                                            <span class="badge bg-light text-dark border" data-hk-selected-count="<?php echo $rId; ?>">0 selected</span>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <select name="bulk_status" class="form-select form-select-sm" style="width:auto">
                                                <?php foreach (PmsOperationsService::HK_LABELS as $k => $lbl): ?>
                                                    <option value="<?php echo $e($k); ?>">Set <?php echo $e($lbl); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <input type="text" name="bulk_assignee" class="form-control form-control-sm" style="width:170px" placeholder="Assignee (optional)" maxlength="80">
                                            <button type="submit" class="btn btn-sm btn-primary text-nowrap"><i class="fa-light fa-check me-1"></i>Apply to Selected</button>
                                        </div>
                                    </form>

                                    <!-- All Room Units Table + Inline Housekeeping To-Do Checklist -->
                                    <div class="pms-hk-unit-table table-responsive">
                                        <table class="table align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th style="width:42px"></th>
                                                    <th style="width:105px">Unit</th>
                                                    <th style="min-width:165px">Occupancy</th>
                                                    <th style="width:155px">Status</th>
                                                    <th style="min-width:140px">Assignee</th>
                                                    <th style="min-width:210px">Note</th>
                                                    <th style="width:130px">To-Do</th>
                                                    <th class="text-end" style="width:105px">Save</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($rg['units'] as $u):
                                                    $unitNum = (int) $u['unit'];
                                                    $st = (string) ($u['status'] ?? PmsOperationsService::HK_CLEAN);
                                                    $m = $meta[$st] ?? $meta[PmsOperationsService::HK_CLEAN];
                                                    $occ = $u['occupiedBy'] ?? null;
                                                    $doneTasks = is_array($u['tasks'] ?? null) ? $u['tasks'] : [];
                                                    $doneCount = count($doneTasks);
                                                    $formId = 'hk-unit-form-' . $rId . '-' . $unitNum;
                                                    $todoId = 'hk-todo-' . $rId . '-' . $unitNum;
                                                ?>
                                                    <tr class="pms-hk-unit-row is-<?php echo $e($st); ?>">
                                                        <td>
                                                            <input type="checkbox" class="form-check-input mt-0" form="hk-bulk-form-<?php echo $rId; ?>" name="units[]" value="<?php echo $unitNum; ?>" data-hk-unit-check="<?php echo $rId; ?>">
                                                        </td>
                                                        <td>
                                                            <div class="fw-bold fs-6"><?php echo $e($u['unitName'] ?? ('#' . $unitNum)); ?></div>
                                                            <span class="badge rounded-pill bg-<?php echo $e($m['tone']); ?><?php echo $m['tone'] === 'warning' ? ' text-dark' : ''; ?>" style="font-size:.66rem">
                                                                <?php echo $e($m['label']); ?>
                                                            </span>
                                                        </td>
                                                        <td class="small">
                                                            <?php if (is_array($occ)): ?>
                                                                <?php if ($isHkView || empty($occ['booking_id'])): ?>
                                                                    <div class="fw-semibold text-primary"><i class="fa-light fa-bed me-1"></i>Occupied</div>
                                                                    <div class="text-muted">Check-out <?php echo $e(gmdate('M j', (int) $occ['departure'])); ?></div>
                                                                <?php else: ?>
                                                                    <div class="fw-semibold"><a href="module=booking&amp;view=form&amp;id=<?php echo (int) $occ['booking_id']; ?>" class="text-decoration-none"><?php echo $e(trim(($occ['firstname'] ?? '') . ' ' . ($occ['lastname'] ?? '')) ?: 'Guest'); ?></a></div>
                                                                    <div class="text-muted">Out <?php echo $e(gmdate('M j', (int) $occ['departure'])); ?> · <?php echo $e($occ['reference']); ?></div>
                                                                <?php endif; ?>
                                                            <?php else: ?>
                                                                <span class="text-muted"><i class="fa-light fa-door-open me-1"></i>Vacant today</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <select form="<?php echo $formId; ?>" name="status" class="form-select form-select-sm">
                                                                <?php foreach (PmsOperationsService::HK_LABELS as $k => $lbl): ?>
                                                                    <option value="<?php echo $e($k); ?>"<?php echo $st === $k ? ' selected' : ''; ?>><?php echo $e($lbl); ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <input form="<?php echo $formId; ?>" type="text" name="assignee" class="form-control form-control-sm" value="<?php echo $e($u['assignee'] ?? ''); ?>" placeholder="Staff name" maxlength="80">
                                                        </td>
                                                        <td>
                                                            <input form="<?php echo $formId; ?>" type="text" name="note" class="form-control form-control-sm" value="<?php echo $e($u['note'] ?? ''); ?>" placeholder="Cleaning or maintenance note…" maxlength="250">
                                                            <?php if (!empty($u['updatedAt'])): ?>
                                                                <div class="text-muted mt-1" style="font-size:.68rem">Updated <?php echo $e(date('M j · g:i A', (int) $u['updatedAt'])); ?></div>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <button type="button" class="btn btn-sm <?php echo $doneCount === $taskTotal ? 'btn-success' : 'btn-outline-secondary'; ?> text-nowrap" data-bs-toggle="collapse" data-bs-target="#<?php echo $todoId; ?>" aria-expanded="false" aria-controls="<?php echo $todoId; ?>">
                                                                <i class="fa-light fa-list-check me-1"></i><?php echo $doneCount; ?>/<?php echo $taskTotal; ?> tasks
                                                            </button>
                                                        </td>
                                                        <td class="text-end">
                                                            <form id="<?php echo $formId; ?>" method="post" action="module=booking&amp;view=housekeeping">
                                                                <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                                                <input type="hidden" name="do" value="save_unit">
                                                                <input type="hidden" name="room_id" value="<?php echo $rId; ?>">
                                                                <input type="hidden" name="unit" value="<?php echo $unitNum; ?>">
                                                                <input type="hidden" name="tasks_present" value="1">
                                                                <button type="submit" class="btn btn-sm btn-primary text-nowrap"><i class="fa-light fa-check me-1"></i>Save</button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                    <tr class="collapse" id="<?php echo $todoId; ?>">
                                                        <td colspan="8" class="p-0">
                                                            <div class="pms-hk-todo-panel">
                                                                <div class="d-flex align-items-center justify-content-between mb-2">
                                                                    <span class="small fw-bold"><i class="fa-light fa-list-check me-1 text-primary"></i>Housekeeping To-Do Checklist — Unit <?php echo $e($u['unitName'] ?? ('#' . $unitNum)); ?></span>
                                                                    <span class="small text-muted">Check off completed tasks and click <strong>Save</strong>.</span>
                                                                </div>
                                                                <div class="pms-hk-todo-grid">
                                                                    <?php foreach ($taskList as $taskKey => $taskLabel): ?>
                                                                        <label class="form-check-label small d-flex align-items-center gap-2">
                                                                            <input type="checkbox" class="form-check-input mt-0" form="<?php echo $formId; ?>" name="tasks[]" value="<?php echo $e($taskKey); ?>"<?php echo in_array($taskKey, $doneTasks, true) ? ' checked' : ''; ?>>
                                                                            <span><?php echo $e($taskLabel); ?></span>
                                                                        </label>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
(function () {
    var activeFilter = 'all';
    var searchInput = document.getElementById('hk-room-search');
    var kpis = document.querySelectorAll('[data-hk-filter]');
    var rows = document.querySelectorAll('[data-hk-group-statuses]');

    function applyFilters() {
        var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        rows.forEach(function (row) {
            var statuses = (row.getAttribute('data-hk-group-statuses') || '').split(/\s+/);
            var hay = row.getAttribute('data-hk-search') || '';
            var matchStatus = activeFilter === 'all' || statuses.indexOf(activeFilter) !== -1;
            var matchSearch = q === '' || hay.indexOf(q) !== -1;
            row.style.display = (matchStatus && matchSearch) ? '' : 'none';
        });
    }

    kpis.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeFilter = btn.getAttribute('data-hk-filter') || 'all';
            kpis.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
            applyFilters();
        });
    });
    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    // Per-modal Select All & count badge
    document.querySelectorAll('[data-hk-select-all]').forEach(function (allCb) {
        var rId = allCb.getAttribute('data-hk-select-all');
        var unitCbs = document.querySelectorAll('[data-hk-unit-check="' + rId + '"]');
        var badge = document.querySelector('[data-hk-selected-count="' + rId + '"]');
        function syncCount() {
            var checked = 0;
            unitCbs.forEach(function (c) { if (c.checked) checked++; });
            if (badge) badge.textContent = checked + ' selected';
            allCb.checked = unitCbs.length > 0 && checked === unitCbs.length;
        }
        allCb.addEventListener('change', function () {
            unitCbs.forEach(function (c) { c.checked = allCb.checked; });
            syncCount();
        });
        unitCbs.forEach(function (c) { c.addEventListener('change', syncCount); });
    });

    // Re-open the room modal automatically after saving a unit or bulk action.
    var openRoomId = <?php echo (int) $activeRoomId; ?>;
    if (openRoomId > 0 && window.bootstrap && window.bootstrap.Modal) {
        var modalEl = document.getElementById('hkRoomModal-' + openRoomId);
        if (modalEl) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }
})();
</script>
