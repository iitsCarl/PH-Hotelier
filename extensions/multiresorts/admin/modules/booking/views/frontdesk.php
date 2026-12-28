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
        PmsOperationsService::STAGE_NO_SHOW => '<span class="badge rounded-pill bg-danger"><i class="fa-light fa-user-minus me-1"></i>No Show</span>',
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
            . ($hasPre ? ' <span class="badge bg-info text-dark ms-1" title="Pre-check-in submitted"><i class="fa-light fa-id-card me-1"></i>Registered</span>' : '')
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
            . ($balance > 0 ? '<span class="text-warning fw-bold">' . $e($format->amount(number_format($balance, 2, '.', ''))) . '</span>' : '<span class="text-success"><i class="fa-light fa-check"></i> Paid</span>')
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
                    . '<button type="submit" class="btn btn-sm btn-outline-danger" title="Mark No-Show" aria-label="Mark No-Show"><i class="fa-light fa-user-minus"></i></button>'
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
.pms-board .pms-qr-bar { border: 1px solid rgba(15, 23, 42, .08); border-radius: 1rem; padding: .9rem 1.15rem; margin-bottom: 1.1rem; background: var(--bs-body-bg, #fff); box-shadow: 0 4px 16px rgba(15, 23, 42, .04); display: flex; flex-wrap: wrap; align-items: center; gap: .85rem; }
.pms-board .pms-qr-bar__icon { width: 42px; height: 42px; border-radius: .8rem; display: inline-flex; align-items: center; justify-content: center; flex: none; font-size: 1.15rem; background: rgba(245, 158, 45, .16); color: #b45309; }
.pms-qr-viewport { position: relative; width: 100%; aspect-ratio: 4 / 3; border-radius: .9rem; overflow: hidden; background: #0f172a; }
.pms-qr-viewport video { width: 100%; height: 100%; object-fit: cover; display: block; }
.pms-qr-reticle { position: absolute; inset: 18%; border: 2px solid rgba(245, 158, 45, .92); border-radius: .75rem; box-shadow: 0 0 0 9999px rgba(15, 23, 42, .35); pointer-events: none; }
html.dark .pms-board .pms-kpi,
html.dark .pms-board .pms-card,
html.dark .pms-board .pms-qr-bar { background: var(--gogo-paper, #1f2430); border-color: var(--gogo-border-soft, rgba(255, 255, 255, .1)); }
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
                . (!empty($canViewReports) ? '<a href="module=booking&amp;view=reports" class="btn btn-outline-secondary"><i class="fa-light fa-chart-line me-1"></i>Reports</a> ' : '')
                . '<a href="module=booking&amp;view=list" class="btn btn-outline-secondary"><i class="fa-light fa-list me-1"></i>List</a>';
            require SYSBASE . PMS_ADMIN_FOLDER . '/views/partials/content_header.php';
            ?>

            <div class="alert-container">
                <div class="alert alert-success alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-warning alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-danger alert-dismissible fade show" role="alert"></div>
            </div>

            <div class="pms-qr-bar">
                <span class="pms-qr-bar__icon"><i class="fa-light fa-scan"></i></span>
                <div class="me-2" style="min-width:170px">
                    <div class="fw-bold small mb-0">Scan Digital Check-In Pass</div>
                    <div class="text-muted" style="font-size:.76rem">USB scanner, paste pass, ref, or OR#</div>
                </div>
                <form method="post" action="module=booking&amp;view=frontdesk" id="fd-pass-form" class="d-flex flex-wrap flex-sm-nowrap align-items-center gap-2 flex-grow-1">
                    <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                    <input type="hidden" name="do" value="scan_pass">
                    <input type="hidden" name="date" value="<?php echo $e($date); ?>">
                    <input type="text" id="fd-pass-input" name="pass" class="form-control pms-mono flex-grow-1" placeholder="PHH|3AU7-QS5W|OR-2026-00025|2026-12-29" autocomplete="off" spellcheck="false" required>
                    <button type="submit" class="btn btn-primary text-nowrap"><i class="fa-light fa-arrow-right-to-bracket me-1"></i>Open</button>
                    <button type="button" class="btn btn-outline-secondary text-nowrap" data-bs-toggle="modal" data-bs-target="#fdQrModal"><i class="fa-light fa-camera me-1"></i>Scan QR</button>
                </form>
            </div>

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

<div class="modal fade" id="fdQrModal" tabindex="-1" aria-labelledby="fdQrModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="fdQrModalLabel"><i class="fa-light fa-scan me-2"></i>Scan Guest Digital Pass</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="pms-qr-viewport mb-3">
                    <video id="fd-qr-video" playsinline muted autoplay></video>
                    <div class="pms-qr-reticle"></div>
                </div>
                <canvas id="fd-qr-canvas" class="d-none"></canvas>
                <div id="fd-qr-status" class="small text-muted text-center">Point the camera at the guest's Digital Check-In Pass QR code.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Stop &amp; Close</button>
            </div>
        </div>
    </div>
</div>

<?php
$jsQrFile = SYSBASE . PMS_ADMIN_FOLDER . '/assets/vendor/jsqr/jsQR.min.js';
$jsQrUrl = DOCBASE . PMS_ADMIN_FOLDER . '/assets/vendor/jsqr/jsQR.min.js?v=' . (int) @filemtime($jsQrFile);
?>
<script src="<?php echo $e($jsQrUrl); ?>"></script>
<script>
(function () {
    var modalEl = document.getElementById('fdQrModal');
    var video = document.getElementById('fd-qr-video');
    var canvas = document.getElementById('fd-qr-canvas');
    var statusEl = document.getElementById('fd-qr-status');
    var form = document.getElementById('fd-pass-form');
    var input = document.getElementById('fd-pass-input');
    if (!modalEl || !video || !canvas || !statusEl || !form || !input) return;

    var ctx = canvas.getContext('2d', { willReadFrequently: true });
    var stream = null;
    var rafId = 0;
    var active = false;
    var detector = null;
    var detectorChecked = false;

    function setStatus(msg, isError) {
        statusEl.textContent = msg;
        statusEl.classList.toggle('text-danger', !!isError);
        statusEl.classList.toggle('text-muted', !isError);
    }

    function stopCamera() {
        active = false;
        if (rafId) {
            cancelAnimationFrame(rafId);
            rafId = 0;
        }
        if (stream) {
            stream.getTracks().forEach(function (t) { t.stop(); });
            stream = null;
        }
        video.srcObject = null;
    }

    function handleResult(raw) {
        var val = String(raw || '').trim();
        if (!val || !active) return;
        setStatus('Pass detected! Opening booking…', false);
        stopCamera();
        input.value = val;
        if (window.bootstrap && window.bootstrap.Modal) {
            var inst = window.bootstrap.Modal.getInstance(modalEl);
            if (inst) inst.hide();
        }
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    }

    function decodeWithJsQr() {
        if (!window.jsQR || !ctx || video.videoWidth <= 0 || video.videoHeight <= 0) return '';
        var scale = video.videoWidth > 640 ? 640 / video.videoWidth : 1;
        var w = Math.max(1, Math.round(video.videoWidth * scale));
        var h = Math.max(1, Math.round(video.videoHeight * scale));
        if (canvas.width !== w || canvas.height !== h) {
            canvas.width = w;
            canvas.height = h;
        }
        ctx.drawImage(video, 0, 0, w, h);
        var img = ctx.getImageData(0, 0, w, h);
        var code = window.jsQR(img.data, w, h, { inversionAttempts: 'dontInvert' });
        return code && code.data ? code.data : '';
    }

    function scheduleNext() {
        if (!active) return;
        rafId = requestAnimationFrame(scanFrame);
    }

    function scanFrame() {
        if (!active) return;
        if (video.readyState < 2) {
            scheduleNext();
            return;
        }
        if (detector) {
            detector.detect(video).then(function (codes) {
                if (!active) return;
                if (codes && codes.length && codes[0].rawValue) {
                    handleResult(codes[0].rawValue);
                    return;
                }
                scheduleNext();
            }).catch(function () {
                detector = null;
                if (!active) return;
                var fallback = decodeWithJsQr();
                if (fallback) {
                    handleResult(fallback);
                    return;
                }
                scheduleNext();
            });
            return;
        }
        var found = decodeWithJsQr();
        if (found) {
            handleResult(found);
            return;
        }
        scheduleNext();
    }

    function initDetector() {
        if (detectorChecked) return Promise.resolve();
        detectorChecked = true;
        if (!('BarcodeDetector' in window)) return Promise.resolve();
        try {
            if (typeof window.BarcodeDetector.getSupportedFormats === 'function') {
                return window.BarcodeDetector.getSupportedFormats().then(function (formats) {
                    if (formats && formats.indexOf('qr_code') !== -1) {
                        detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                    }
                }).catch(function () { detector = null; });
            }
            detector = new window.BarcodeDetector({ formats: ['qr_code'] });
        } catch (e) {
            detector = null;
        }
        return Promise.resolve();
    }

    modalEl.addEventListener('shown.bs.modal', function () {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus('Camera unavailable here (requires HTTPS and camera permission). Use a USB scanner or paste the pass above.', true);
            return;
        }
        setStatus('Starting camera…', false);
        active = true;
        Promise.all([
            initDetector(),
            navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false })
        ]).then(function (res) {
            var mediaStream = res[1];
            if (!active) {
                mediaStream.getTracks().forEach(function (t) { t.stop(); });
                return;
            }
            stream = mediaStream;
            video.srcObject = stream;
            return video.play().then(function () {
                setStatus('Point the camera at the guest\'s Digital Check-In Pass QR code.', false);
                scheduleNext();
            });
        }).catch(function (err) {
            stopCamera();
            setStatus('Could not access camera: ' + (err && err.message ? err.message : 'permission denied') + '. Use a USB scanner or type the reference instead.', true);
        });
    });

    modalEl.addEventListener('hide.bs.modal', stopCamera);
    modalEl.addEventListener('hidden.bs.modal', stopCamera);
    window.addEventListener('beforeunload', stopCamera);
})();
</script>
