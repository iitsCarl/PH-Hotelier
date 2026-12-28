<?php

use DevCarl\Common\Utils\HtmlUtils;

debug_backtrace() || die('Direct access not permitted');

$e = static fn($v) => HtmlUtils::escape((string) $v);
$format = $invoiceFormat;
$cents = static fn(int $c) => $format->cents($c);
$tg = is_array($transferGroup ?? null) ? $transferGroup : null;
$activeFolio = $tg !== null ? $tg : $folio;
$orNumber = (string) ($activeFolio['orNumber'] ?? ($folio['orNumber'] ?? 'OR-DRAFT'));
$ref = (string) ($booking['reference'] ?? '');
$guestName = trim((string) ($booking['firstname'] ?? '') . ' ' . (string) ($booking['lastname'] ?? '')) ?: 'Guest';
$hotelRow = is_array($hotel ?? null) ? $hotel : [];
$hotelTitle = trim((string) ($hotelRow['title'] ?? '')) !== ''
    ? (string) $hotelRow['title']
    : (defined('PMS_SITE_TITLE') ? (string) PMS_SITE_TITLE : 'PH Hotelier');
$hotelAddr = (string) ($hotelRow['address'] ?? '');
$hotelPhone = (string) ($hotelRow['phone'] ?? '');
$hotelEmail = (string) ($hotelRow['email'] ?? '');
$arrival = gmdate('M j, Y', (int) ($tg !== null ? strtotime($tg['firstArrival'] . ' 00:00:00 UTC') : (int) $booking['arrival']));
$departure = gmdate('M j, Y', (int) ($tg !== null ? strtotime($tg['lastDeparture'] . ' 00:00:00 UTC') : (int) $booking['departure']));
$totalNights = $tg !== null ? (int) $tg['totalNights'] : (int) $booking['nights'];
$sc = $activeFolio['scPwd'] ?? null;

// Deterministic minimalist inline SVG QR-style reference matrix (zero external library dependency).
$qrSeed = sha1($orNumber . '|' . $ref . '|' . $activeFolio['finalTotalCents']);
$grid = 13;
$cell = 6;
$size = $grid * $cell;
$rects = '';
for ($y = 0; $y < $grid; $y++) {
    for ($x = 0; $x < $grid; $x++) {
        $inCorner = ($x < 3 && $y < 3) || ($x >= $grid - 3 && $y < 3) || ($x < 3 && $y >= $grid - 3);
        $bitIndex = ($y * $grid + $x) % strlen($qrSeed);
        $filled = $inCorner || (hexdec($qrSeed[$bitIndex]) % 2 === 0);
        if ($filled) {
            $rects .= '<rect x="' . ($x * $cell) . '" y="' . ($y * $cell) . '" width="' . $cell . '" height="' . $cell . '" rx="1" fill="#16243d"/>';
        }
    }
}
?>
<style>
.pms-inv-sheet {
    max-width: 820px;
    margin: 0 auto 2rem;
    padding: 2.25rem;
    border-radius: 1rem;
    background: #fff;
    color: #0f172a;
    border: 1px solid rgba(15, 23, 42, .12);
    box-shadow: 0 12px 36px rgba(15, 23, 42, .08);
}
.pms-inv-head {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 1.5rem;
    padding-bottom: 1.4rem;
    border-bottom: 3px solid #16243d;
    margin-bottom: 1.4rem;
}
.pms-inv-brand {
    font-size: 1.45rem;
    font-weight: 800;
    color: #16243d;
    letter-spacing: -.01em;
}
.pms-inv-or {
    display: inline-block;
    padding: .3rem .75rem;
    border-radius: .5rem;
    background: #16243d;
    color: #f59e2d;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-weight: 700;
    font-size: .92rem;
}
.pms-inv-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
    margin-bottom: 1.4rem;
    font-size: .9rem;
}
.pms-inv-box {
    padding: .85rem 1rem;
    border-radius: .7rem;
    background: #f8fafc;
    border: 1px solid rgba(15, 23, 42, .08);
}
.pms-inv-box small {
    display: block;
    font-size: .7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: #64748b;
    margin-bottom: .25rem;
}
.pms-inv-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 1.25rem;
    font-size: .9rem;
}
.pms-inv-table th {
    text-align: left;
    font-size: .72rem;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: #475569;
    padding: .65rem .75rem;
    background: #f1f5f9;
    border-bottom: 1px solid rgba(15, 23, 42, .12);
}
.pms-inv-table td {
    padding: .68rem .75rem;
    border-bottom: 1px solid rgba(15, 23, 42, .08);
}
.pms-inv-table .num { text-align: right; white-space: nowrap; }
.pms-inv-summary {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 1.5rem;
    align-items: flex-end;
    padding-top: .75rem;
}
.pms-inv-totals {
    min-width: 300px;
    flex: 1;
    max-width: 360px;
}
.pms-inv-totals tr td { padding: .35rem .5rem; font-size: .9rem; }
.pms-inv-totals .grand td {
    font-size: 1.15rem;
    font-weight: 800;
    color: #16243d;
    border-top: 2px solid #16243d;
    padding-top: .6rem;
}
@media print {
    .pms-no-print, .navbar, .sidebar, header, footer, nav { display: none !important; }
    main { margin: 0 !important; padding: 0 !important; width: 100% !important; max-width: 100% !important; }
    .pms-inv-sheet { box-shadow: none; border: none; padding: 0; max-width: 100%; }
}
</style>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 my-3 pms-no-print">
                <div>
                    <h1 class="h4 mb-0 fw-bold">Official Receipt &amp; Guest Folio</h1>
                    <p class="small text-muted mb-0">Print-ready Philippine BIR-style guest folio with VAT breakdown and RA 9994 / RA 10754 SC/PWD discount support.</p>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" onclick="window.print()"><i class="fa-light fa-print me-1"></i>Print / Save PDF</button>
                    <a href="module=booking&amp;view=form&amp;id=<?php echo (int) $booking['id']; ?>" class="btn btn-outline-secondary"><i class="fa-light fa-arrow-left me-1"></i>Back to Booking</a>
                </div>
            </div>

            <article class="pms-inv-sheet">
                <div class="pms-inv-head">
                    <div>
                        <div class="pms-inv-brand"><?php echo $e($hotelTitle); ?></div>
                        <?php if ($hotelAddr !== ''): ?><div class="small text-muted mt-1"><?php echo $e($hotelAddr); ?></div><?php endif; ?>
                        <div class="small text-muted"><?php echo $e(trim($hotelPhone . ($hotelPhone !== '' && $hotelEmail !== '' ? ' · ' : '') . $hotelEmail)); ?></div>
                    </div>
                    <div class="text-end">
                        <div class="small text-uppercase fw-bold text-muted mb-1">Official Receipt / Guest Folio</div>
                        <div class="pms-inv-or"><?php echo $e($orNumber); ?></div>
                        <div class="small text-muted mt-1">Issued <?php echo $e(date('M j, Y · g:i A')); ?></div>
                    </div>
                </div>

                <div class="pms-inv-grid">
                    <div class="pms-inv-box">
                        <small>Billed To (Guest)</small>
                        <div class="fw-bold"><?php echo $e($guestName); ?></div>
                        <?php if (!empty($booking['email'])): ?><div><?php echo $e($booking['email']); ?></div><?php endif; ?>
                        <?php if (!empty($booking['phone'])): ?><div><?php echo $e($booking['phone']); ?></div><?php endif; ?>
                        <?php if (is_array($sc) && !empty($sc['enabled'])): ?>
                            <div class="mt-1 small fw-semibold text-primary">
                                <?php echo $sc['type'] === 'pwd' ? 'PWD' : 'Senior Citizen'; ?> ID: <?php echo $e($sc['id_number'] ?? ''); ?>
                                <?php if (!empty($sc['guest_name'])): ?> (<?php echo $e($sc['guest_name']); ?>)<?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="pms-inv-box">
                        <small>Stay Details<?php echo $tg !== null ? ' · Combined Room Transfer' : ''; ?></small>
                        <div><strong>Booking Ref:</strong> <?php echo $e($tg !== null ? implode(' → ', array_column($tg['segments'], 'reference')) : $ref); ?></div>
                        <div><strong>Check-in:</strong> <?php echo $e($arrival); ?> · <strong>Check-out:</strong> <?php echo $e($departure); ?></div>
                        <div><strong>Duration:</strong> <?php echo $totalNights; ?> night<?php echo $totalNights === 1 ? '' : 's'; ?></div>
                    </div>
                </div>

                <table class="pms-inv-table">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th class="num">Qty</th>
                            <th class="num">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($tg !== null): ?>
                            <?php foreach ($tg['segments'] as $seg): ?>
                                <?php foreach ($seg['rooms'] ?? [] as $room): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $e($room['room_title']); ?></strong>
                                            <span class="small text-muted">· <?php echo $e($seg['reference']); ?> (<?php echo $e(gmdate('M j', strtotime($seg['arrival'] . ' UTC')) . ' – ' . gmdate('M j, Y', strtotime($seg['departure'] . ' UTC'))); ?>)</span>
                                            <div class="small text-muted"><?php echo $e($room['rate_plan_title']); ?></div>
                                        </td>
                                        <td class="num"><?php echo (int) $seg['nights']; ?> nt</td>
                                        <td class="num"><?php echo $e($format->amount((string) $room['amount'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php foreach ($seg['services'] ?? [] as $svc): ?>
                                    <tr>
                                        <td><?php echo $e($svc['title']); ?> <span class="small text-muted">(<?php echo $e($seg['reference']); ?>)</span></td>
                                        <td class="num"><?php echo (int) $svc['quantity']; ?></td>
                                        <td class="num"><?php echo $e($format->amount((string) $svc['amount'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php foreach ($seg['activities'] ?? [] as $act): ?>
                                    <tr>
                                        <td><?php echo $e($act['title']); ?> <span class="small text-muted">(Activity · <?php echo $e($seg['reference']); ?>)</span></td>
                                        <td class="num">1</td>
                                        <td class="num"><?php echo $e($format->amount((string) $act['amount'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                            <?php foreach ($tg['charges'] ?? [] as $chg): ?>
                                <tr>
                                    <td><?php echo $e($chg['title']); ?> <span class="small text-muted">(Incidental · <?php echo $e(ucwords(str_replace('_', ' ', (string) $chg['category']))); ?> · <?php echo $e($chg['booking_ref'] ?? ''); ?>)</span></td>
                                    <td class="num"><?php echo (int) ($chg['qty'] ?? 1); ?></td>
                                    <td class="num"><?php echo $e($cents((int) ($chg['amount_cents'] ?? 0))); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <?php foreach ($booking['rooms'] ?? [] as $room): ?>
                                <tr>
                                    <td><strong><?php echo $e($room['room_title']); ?></strong><div class="small text-muted"><?php echo $e($room['rate_plan_title']); ?></div></td>
                                    <td class="num"><?php echo (int) $booking['nights']; ?> nt</td>
                                    <td class="num"><?php echo $e($format->amount((string) $room['amount'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php foreach ($booking['services'] ?? [] as $svc): ?>
                                <tr>
                                    <td><?php echo $e($svc['title']); ?></td>
                                    <td class="num"><?php echo (int) $svc['quantity']; ?></td>
                                    <td class="num"><?php echo $e($format->amount((string) $svc['amount'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php foreach ($booking['activities'] ?? [] as $act): ?>
                                <tr>
                                    <td><?php echo $e($act['title']); ?> <span class="small text-muted">(Activity)</span></td>
                                    <td class="num">1</td>
                                    <td class="num"><?php echo $e($format->amount((string) $act['amount'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php foreach ($folio['charges'] ?? [] as $chg): ?>
                                <tr>
                                    <td><?php echo $e($chg['title']); ?> <span class="small text-muted">(Incidental · <?php echo $e(ucwords(str_replace('_', ' ', (string) $chg['category']))); ?>)</span></td>
                                    <td class="num"><?php echo (int) ($chg['qty'] ?? 1); ?></td>
                                    <td class="num"><?php echo $e($cents((int) ($chg['amount_cents'] ?? 0))); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="pms-inv-summary">
                    <div class="d-flex align-items-center gap-3">
                        <svg width="<?php echo $size; ?>" height="<?php echo $size; ?>" viewBox="0 0 <?php echo $size; ?> <?php echo $size; ?>" aria-label="Receipt verification code" style="border:1px solid #e2e8f0;padding:4px;border-radius:6px;background:#fff;">
                            <?php echo $rects; ?>
                        </svg>
                        <div class="small text-muted">
                            <div class="fw-bold text-dark">Scan / Reference Code</div>
                            <div><?php echo $e($orNumber); ?> · <?php echo $e($ref); ?></div>
                            <div class="mt-1">Thank you for staying with <?php echo $e($hotelTitle); ?>.</div>
                        </div>
                    </div>

                    <table class="pms-inv-totals">
                        <tr>
                            <td class="text-muted">Gross Subtotal</td>
                            <td class="text-end"><?php echo $e($cents((int) $activeFolio['grossCents'])); ?></td>
                        </tr>
                        <?php if ((int) $activeFolio['vatableSalesCents'] > 0): ?>
                            <tr>
                                <td class="text-muted">VATable Sales</td>
                                <td class="text-end"><?php echo $e($cents((int) $activeFolio['vatableSalesCents'])); ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">12% VAT</td>
                                <td class="text-end"><?php echo $e($cents((int) $activeFolio['vatAmountCents'])); ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php if ((int) $activeFolio['vatExemptCents'] > 0): ?>
                            <tr>
                                <td class="text-muted">VAT-Exempt Sales (RA 9994/10754)</td>
                                <td class="text-end"><?php echo $e($cents((int) $activeFolio['vatExemptCents'])); ?></td>
                            </tr>
                            <tr>
                                <td class="text-success">Less: 20% SC/PWD Discount</td>
                                <td class="text-end text-success">− <?php echo $e($cents((int) $activeFolio['scPwdDiscountCents'])); ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr class="grand">
                            <td>Total Amount Due</td>
                            <td class="text-end"><?php echo $e($cents((int) $activeFolio['finalTotalCents'])); ?></td>
                        </tr>
                        <tr>
                            <td class="text-success">Amount Paid</td>
                            <td class="text-end text-success fw-semibold">− <?php echo $e($cents((int) $activeFolio['paidCents'])); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Balance Remaining</td>
                            <td class="text-end fw-bold"><?php echo $e($cents((int) $activeFolio['balanceCents'])); ?></td>
                        </tr>
                    </table>
                </div>
            </article>
        </main>
    </div>
</div>
