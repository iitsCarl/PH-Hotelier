<?php

use DevCarl\Common\Utils\HtmlUtils;

debug_backtrace() || die('Direct access not permitted');

$e = static fn($v) => HtmlUtils::escape((string) $v);
$format = $invoiceFormat;
$cents = static fn(int $c) => $format->cents($c);
$toCents = static fn($amount): int => (int) round((float) $amount * 100);

$tg = is_array($transferGroup ?? null) ? $transferGroup : null;
$activeFolio = $tg !== null ? $tg : $folio;

$orNumber = (string) ($activeFolio['orNumber'] ?? ($folio['orNumber'] ?? 'OR-DRAFT'));
$ref = (string) ($booking['reference'] ?? '');
$guestName = trim((string) ($booking['firstname'] ?? '') . ' ' . (string) ($booking['lastname'] ?? '')) ?: 'Guest';
$guestCompany = trim((string) ($booking['company'] ?? ''));
$guestAddressParts = array_filter([
    trim((string) ($booking['address'] ?? '')),
    trim((string) ($booking['city'] ?? '')),
    trim((string) ($booking['postcode'] ?? '')),
    trim((string) ($booking['country'] ?? '')),
], static fn(string $v): bool => $v !== '');
$guestAddress = implode(', ', $guestAddressParts);

$hotelRow = is_array($hotel ?? null) ? $hotel : [];
$hotelTitle = trim((string) ($hotelRow['title'] ?? '')) !== ''
    ? (string) $hotelRow['title']
    : (defined('PMS_SITE_TITLE') ? (string) PMS_SITE_TITLE : 'PH Hotelier');
$hotelAddr = trim((string) ($hotelRow['address'] ?? ''));
$hotelPhone = trim((string) ($hotelRow['phone'] ?? ''));
$hotelEmail = trim((string) ($hotelRow['email'] ?? ''));

$arrival = gmdate('M j, Y', (int) ($tg !== null ? strtotime($tg['firstArrival'] . ' 00:00:00 UTC') : (int) $booking['arrival']));
$departure = gmdate('M j, Y', (int) ($tg !== null ? strtotime($tg['lastDeparture'] . ' 00:00:00 UTC') : (int) $booking['departure']));
$totalNights = $tg !== null ? (int) $tg['totalNights'] : (int) $booking['nights'];

$totalCents = (int) ($activeFolio['finalTotalCents'] ?? 0);
$paidCents = (int) ($activeFolio['paidCents'] ?? 0);
$balanceCents = (int) ($activeFolio['balanceCents'] ?? max(0, $totalCents - $paidCents));
$grossCents = (int) ($activeFolio['grossCents'] ?? $totalCents);
$vatableSalesCents = (int) ($activeFolio['vatableSalesCents'] ?? 0);
$vatAmountCents = (int) ($activeFolio['vatAmountCents'] ?? 0);
$vatExemptCents = (int) ($activeFolio['vatExemptCents'] ?? 0);
$scPwdDiscountCents = (int) ($activeFolio['scPwdDiscountCents'] ?? 0);
$sc = $activeFolio['scPwd'] ?? null;

if ($balanceCents <= 0 && $totalCents > 0) {
    $statusLabel = 'Paid in Full';
    $statusClass = 'is-paid';
} elseif ($paidCents > 0) {
    $statusLabel = 'Partially Paid';
    $statusClass = 'is-partial';
} else {
    $statusLabel = 'Balance Due';
    $statusClass = 'is-unpaid';
}

$methodLabels = [
    'xendit' => 'Xendit (Card / GCash / Maya / QRPh)',
    'arrival' => 'Pay at the Hotel',
    'transfer' => 'Bank Transfer',
    'cash' => 'Cash',
    'card' => 'Card',
];
$paymentMethodRaw = strtolower(trim((string) ($booking['payment_method'] ?? '')));
$paymentMethodLabel = $methodLabels[$paymentMethodRaw] ?? ($paymentMethodRaw !== '' ? ucwords(str_replace('_', ' ', $paymentMethodRaw)) : '—');

// Build unified line items so every room, service, activity, and incidental uses the same clear columns.
$lineItems = [];
$roomCount = 0;
if ($tg !== null) {
    foreach ($tg['segments'] as $seg) {
        $segRef = (string) ($seg['reference'] ?? '');
        $segNights = max(1, (int) ($seg['nights'] ?? 1));
        $segDates = gmdate('M j', strtotime((string) $seg['arrival'] . ' 00:00:00 UTC'))
            . ' – '
            . gmdate('M j, Y', strtotime((string) $seg['departure'] . ' 00:00:00 UTC'));
        foreach ($seg['rooms'] ?? [] as $room) {
            $roomCount++;
            $amt = $toCents($room['amount'] ?? 0);
            $lineItems[] = [
                'badge' => 'Room',
                'badgeClass' => 'is-room',
                'title' => (string) ($room['room_title'] ?? 'Room'),
                'sub' => trim((string) ($room['rate_plan_title'] ?? '')) . ' · ' . $segDates,
                'seg' => $segRef,
                'qty' => $segNights . ' nt' . ($segNights === 1 ? '' : 's'),
                'unit' => $cents((int) round($amt / $segNights)),
                'amount' => $cents($amt),
            ];
        }
        foreach ($seg['services'] ?? [] as $svc) {
            $qty = max(1, (int) ($svc['quantity'] ?? 1));
            $amt = $toCents($svc['amount'] ?? 0);
            $lineItems[] = [
                'badge' => 'Service',
                'badgeClass' => 'is-svc',
                'title' => (string) ($svc['title'] ?? 'Service'),
                'sub' => 'Extra service',
                'seg' => $segRef,
                'qty' => (string) $qty,
                'unit' => $cents((int) round($amt / $qty)),
                'amount' => $cents($amt),
            ];
        }
        foreach ($seg['activities'] ?? [] as $act) {
            $amt = $toCents($act['amount'] ?? 0);
            $lineItems[] = [
                'badge' => 'Activity',
                'badgeClass' => 'is-act',
                'title' => (string) ($act['title'] ?? 'Activity'),
                'sub' => 'Booked activity',
                'seg' => $segRef,
                'qty' => '1',
                'unit' => $cents($amt),
                'amount' => $cents($amt),
            ];
        }
    }
    foreach ($tg['charges'] ?? [] as $chg) {
        $qty = max(1, (int) ($chg['qty'] ?? 1));
        $amt = (int) ($chg['amount_cents'] ?? 0);
        $lineItems[] = [
            'badge' => 'Incidental',
            'badgeClass' => 'is-inc',
            'title' => (string) ($chg['title'] ?? 'Charge'),
            'sub' => ucwords(str_replace('_', ' ', (string) ($chg['category'] ?? 'general'))),
            'seg' => (string) ($chg['booking_ref'] ?? ''),
            'qty' => (string) $qty,
            'unit' => $cents((int) round($amt / $qty)),
            'amount' => $cents($amt),
        ];
    }
} else {
    $stayNights = max(1, (int) ($booking['nights'] ?? 1));
    $stayDates = $arrival . ' – ' . $departure;
    foreach ($booking['rooms'] ?? [] as $room) {
        $roomCount++;
        $amt = $toCents($room['amount'] ?? 0);
        $lineItems[] = [
            'badge' => 'Room',
            'badgeClass' => 'is-room',
            'title' => (string) ($room['room_title'] ?? 'Room'),
            'sub' => trim((string) ($room['rate_plan_title'] ?? '')) . ' · ' . $stayDates,
            'seg' => '',
            'qty' => $stayNights . ' nt' . ($stayNights === 1 ? '' : 's'),
            'unit' => $cents((int) round($amt / $stayNights)),
            'amount' => $cents($amt),
        ];
    }
    foreach ($booking['services'] ?? [] as $svc) {
        $qty = max(1, (int) ($svc['quantity'] ?? 1));
        $amt = $toCents($svc['amount'] ?? 0);
        $lineItems[] = [
            'badge' => 'Service',
            'badgeClass' => 'is-svc',
            'title' => (string) ($svc['title'] ?? 'Service'),
            'sub' => 'Extra service',
            'seg' => '',
            'qty' => (string) $qty,
            'unit' => $cents((int) round($amt / $qty)),
            'amount' => $cents($amt),
        ];
    }
    foreach ($booking['activities'] ?? [] as $act) {
        $amt = $toCents($act['amount'] ?? 0);
        $lineItems[] = [
            'badge' => 'Activity',
            'badgeClass' => 'is-act',
            'title' => (string) ($act['title'] ?? 'Activity'),
            'sub' => 'Booked activity',
            'seg' => '',
            'qty' => '1',
            'unit' => $cents($amt),
            'amount' => $cents($amt),
        ];
    }
    foreach ($folio['charges'] ?? [] as $chg) {
        $qty = max(1, (int) ($chg['qty'] ?? 1));
        $amt = (int) ($chg['amount_cents'] ?? 0);
        $lineItems[] = [
            'badge' => 'Incidental',
            'badgeClass' => 'is-inc',
            'title' => (string) ($chg['title'] ?? 'Charge'),
            'sub' => ucwords(str_replace('_', ' ', (string) ($chg['category'] ?? 'general'))),
            'seg' => '',
            'qty' => (string) $qty,
            'unit' => $cents((int) round($amt / $qty)),
            'amount' => $cents($amt),
        ];
    }
}

// Deterministic minimalist inline SVG QR-style reference matrix (zero external library dependency).
$qrSeed = sha1($orNumber . '|' . $ref . '|' . $totalCents);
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
/* Print-safe light paper theme — explicitly isolated from admin dark-mode CSS variables. */
.pms-inv-sheet {
    --inv-navy: #16243d;
    --inv-navy-soft: #1f3354;
    --inv-amber: #f59e2d;
    --inv-ink: #0f172a;
    --inv-body: #334155;
    --inv-muted: #64748b;
    --inv-line: #e2e8f0;
    --inv-surface: #f8fafc;
    --inv-green: #047857;
    --inv-green-bg: #ecfdf5;
    --inv-green-line: #a7f3d0;
    --inv-warn: #b45309;
    --inv-warn-bg: #fffbeb;
    --inv-warn-line: #fde68a;
    --inv-red: #b91c1c;
    --inv-red-bg: #fef2f2;
    --inv-red-line: #fecaca;

    max-width: 860px;
    margin: 0 auto 2.5rem;
    padding: 0;
    border-radius: 14px;
    background: #ffffff !important;
    color: var(--inv-ink) !important;
    border: 1px solid #cbd5e1;
    box-shadow: 0 18px 48px rgba(15, 23, 42, .16);
    overflow: hidden;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    line-height: 1.45;
}
.pms-inv-sheet *,
.pms-inv-sheet *::before,
.pms-inv-sheet *::after {
    box-sizing: border-box;
}
/* Force dark-mode-proof ink inside the paper sheet */
.pms-inv-sheet h1,
.pms-inv-sheet h2,
.pms-inv-sheet h3,
.pms-inv-sheet strong,
.pms-inv-sheet b,
.pms-inv-sheet .text-dark {
    color: var(--inv-ink) !important;
}
.pms-inv-sheet .text-muted,
.pms-inv-sheet small {
    color: var(--inv-muted) !important;
}
.pms-inv-sheet .text-success {
    color: var(--inv-green) !important;
}

.pms-inv-accent {
    height: 6px;
    background: linear-gradient(90deg, var(--inv-navy) 0%, var(--inv-navy) 72%, var(--inv-amber) 72%, var(--inv-amber) 100%);
}
.pms-inv-inner {
    padding: 2rem 2.25rem 2.1rem;
}

/* Header */
.pms-inv-head {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1.25rem;
    padding-bottom: 1.35rem;
    border-bottom: 1px solid var(--inv-line);
    margin-bottom: 1.25rem;
}
.pms-inv-brand {
    font-size: 1.55rem;
    font-weight: 800;
    color: var(--inv-navy) !important;
    letter-spacing: -.02em;
    line-height: 1.15;
}
.pms-inv-hotel-meta {
    margin-top: .35rem;
    font-size: .82rem;
    color: var(--inv-muted) !important;
}
.pms-inv-doc {
    text-align: right;
}
.pms-inv-doc-type {
    font-size: .7rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .09em;
    color: var(--inv-muted) !important;
    margin-bottom: .35rem;
}
.pms-inv-or {
    display: inline-block;
    padding: .34rem .82rem;
    border-radius: 8px;
    background: var(--inv-navy) !important;
    color: var(--inv-amber) !important;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-weight: 700;
    font-size: .95rem;
    letter-spacing: .02em;
}
.pms-inv-issued {
    margin-top: .35rem;
    font-size: .78rem;
    color: var(--inv-muted) !important;
}
.pms-inv-status {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    margin-top: .45rem;
    padding: .2rem .62rem;
    border-radius: 999px;
    font-size: .68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .06em;
    border: 1px solid transparent;
}
.pms-inv-status.is-paid {
    background: var(--inv-green-bg);
    color: var(--inv-green) !important;
    border-color: var(--inv-green-line);
}
.pms-inv-status.is-partial {
    background: var(--inv-warn-bg);
    color: var(--inv-warn) !important;
    border-color: var(--inv-warn-line);
}
.pms-inv-status.is-unpaid {
    background: var(--inv-red-bg);
    color: var(--inv-red) !important;
    border-color: var(--inv-red-line);
}

/* 4-column KPI Strip */
.pms-inv-kpis {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: .75rem;
    margin-bottom: 1.25rem;
}
.pms-inv-kpi {
    padding: .72rem .88rem;
    border-radius: 10px;
    background: var(--inv-surface);
    border: 1px solid var(--inv-line);
}
.pms-inv-kpi__lbl {
    font-size: .66rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .07em;
    color: var(--inv-muted) !important;
    margin-bottom: .18rem;
}
.pms-inv-kpi__val {
    font-size: .95rem;
    font-weight: 800;
    color: var(--inv-ink) !important;
    font-variant-numeric: tabular-nums;
}
.pms-inv-kpi.is-balance {
    background: var(--inv-navy);
    border-color: var(--inv-navy);
}
.pms-inv-kpi.is-balance .pms-inv-kpi__lbl {
    color: #cbd5e1 !important;
}
.pms-inv-kpi.is-balance .pms-inv-kpi__val {
    color: var(--inv-amber) !important;
}
.pms-inv-kpi.is-balance.is-paid {
    background: var(--inv-green-bg);
    border-color: var(--inv-green-line);
}
.pms-inv-kpi.is-balance.is-paid .pms-inv-kpi__lbl,
.pms-inv-kpi.is-balance.is-paid .pms-inv-kpi__val {
    color: var(--inv-green) !important;
}

/* Info cards */
.pms-inv-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: .9rem;
    margin-bottom: 1.4rem;
}
.pms-inv-box {
    padding: .95rem 1.05rem;
    border-radius: 10px;
    background: var(--inv-surface);
    border: 1px solid var(--inv-line);
    font-size: .86rem;
    color: var(--inv-body) !important;
}
.pms-inv-box__title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .5rem;
    font-size: .68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .07em;
    color: var(--inv-navy) !important;
    padding-bottom: .5rem;
    margin-bottom: .55rem;
    border-bottom: 1px solid var(--inv-line);
}
.pms-inv-transfer-pill {
    display: inline-block;
    padding: .12rem .45rem;
    border-radius: 999px;
    background: #fef3c7;
    color: #92400e !important;
    font-size: .62rem;
    font-weight: 800;
    letter-spacing: .04em;
    text-transform: uppercase;
}
.pms-inv-guest-name {
    font-size: 1rem;
    font-weight: 800;
    color: var(--inv-ink) !important;
    margin-bottom: .15rem;
}
.pms-inv-box-line {
    color: var(--inv-body) !important;
    font-size: .83rem;
    line-height: 1.45;
}
.pms-inv-dl {
    display: grid;
    grid-template-columns: 98px 1fr;
    gap: .3rem .65rem;
    margin: 0;
    font-size: .83rem;
}
.pms-inv-dl dt {
    color: var(--inv-muted) !important;
    font-weight: 600;
    margin: 0;
}
.pms-inv-dl dd {
    color: var(--inv-ink) !important;
    font-weight: 600;
    margin: 0;
    word-break: break-word;
}
.pms-inv-ref-chain {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .28rem;
}
.pms-inv-ref-pill {
    display: inline-block;
    padding: .08rem .42rem;
    border-radius: 5px;
    background: #e2e8f0;
    color: var(--inv-navy) !important;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: .74rem;
    font-weight: 700;
}
.pms-inv-ref-arrow {
    color: var(--inv-muted) !important;
    font-size: .75rem;
}

/* Section heading above table */
.pms-inv-sec-title {
    font-size: .7rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .08em;
    color: var(--inv-navy) !important;
    margin: 0 0 .5rem;
}

/* Itemized table */
.pms-inv-table-wrap {
    border: 1px solid var(--inv-line);
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 1.4rem;
}
.pms-inv-table {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
    font-size: .86rem;
    background: #ffffff;
}
.pms-inv-table thead th {
    text-align: left;
    font-size: .68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: #ffffff !important;
    background: var(--inv-navy) !important;
    padding: .7rem .85rem;
    border: none;
    white-space: nowrap;
}
.pms-inv-table tbody td {
    padding: .8rem .85rem;
    border-bottom: 1px solid var(--inv-line);
    color: var(--inv-ink) !important;
    vertical-align: top;
    background: #ffffff;
}
.pms-inv-table tbody tr:last-child td {
    border-bottom: none;
}
.pms-inv-table tbody tr:nth-child(even) td {
    background: #fafcff;
}
.pms-inv-table .num {
    text-align: right;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
.pms-inv-item-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .4rem;
}
.pms-inv-item-title {
    font-weight: 700;
    color: var(--inv-ink) !important;
    font-size: .9rem;
}
.pms-inv-item-sub {
    margin-top: .18rem;
    font-size: .78rem;
    color: var(--inv-muted) !important;
}
.pms-inv-cat {
    display: inline-block;
    padding: .1rem .4rem;
    border-radius: 4px;
    font-size: .62rem;
    font-weight: 800;
    letter-spacing: .05em;
    text-transform: uppercase;
}
.pms-inv-cat.is-room { background: #e0e7ff; color: #3730a3 !important; }
.pms-inv-cat.is-svc  { background: #e0f2fe; color: #075985 !important; }
.pms-inv-cat.is-act  { background: #f3e8ff; color: #6b21a8 !important; }
.pms-inv-cat.is-inc  { background: #fef3c7; color: #92400e !important; }
.pms-inv-seg {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: .7rem;
    font-weight: 700;
    color: #475569 !important;
    background: #f1f5f9;
    padding: .08rem .35rem;
    border-radius: 4px;
}

/* Bottom Summary */
.pms-inv-summary {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 340px;
    gap: 1.5rem;
    align-items: start;
}
.pms-inv-qr-card {
    display: flex;
    align-items: center;
    gap: .95rem;
    padding: .95rem 1rem;
    border-radius: 10px;
    background: var(--inv-surface);
    border: 1px solid var(--inv-line);
}
.pms-inv-qr-title {
    font-size: .82rem;
    font-weight: 800;
    color: var(--inv-ink) !important;
    margin-bottom: .15rem;
}
.pms-inv-qr-code {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: .76rem;
    font-weight: 600;
    color: var(--inv-body) !important;
}
.pms-inv-qr-note {
    font-size: .76rem;
    color: var(--inv-muted) !important;
    margin-top: .25rem;
}
.pms-inv-transfer-note {
    margin-top: .75rem;
    padding: .65rem .85rem;
    border-radius: 8px;
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #92400e !important;
    font-size: .76rem;
    line-height: 1.4;
}

/* Totals Box */
.pms-inv-totals-box {
    border-radius: 10px;
    background: var(--inv-surface);
    border: 1px solid var(--inv-line);
    padding: .85rem 1rem .95rem;
}
.pms-inv-totals {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
}
.pms-inv-totals td {
    padding: .34rem 0;
    font-size: .85rem;
    color: var(--inv-body) !important;
    font-variant-numeric: tabular-nums;
}
.pms-inv-totals td.lbl {
    color: var(--inv-muted) !important;
}
.pms-inv-totals td.val {
    text-align: right;
    font-weight: 600;
    color: var(--inv-ink) !important;
    white-space: nowrap;
}
.pms-inv-totals tr.is-discount td {
    color: var(--inv-green) !important;
    font-weight: 600;
}
.pms-inv-totals tr.grand td {
    font-size: 1.08rem;
    font-weight: 800;
    color: var(--inv-navy) !important;
    border-top: 2px solid var(--inv-navy);
    padding-top: .65rem;
    padding-bottom: .45rem;
}
.pms-inv-totals tr.is-paid td {
    color: var(--inv-green) !important;
    font-weight: 700;
}
.pms-inv-balance-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: .55rem;
    padding: .62rem .8rem;
    border-radius: 8px;
    background: var(--inv-navy);
    color: #ffffff !important;
    font-weight: 800;
    font-size: .95rem;
    font-variant-numeric: tabular-nums;
}
.pms-inv-balance-bar span:first-child { color: #e2e8f0 !important; font-size: .82rem; text-transform: uppercase; letter-spacing: .05em; }
.pms-inv-balance-bar span:last-child { color: var(--inv-amber) !important; font-size: 1.08rem; }
.pms-inv-balance-bar.is-paid {
    background: var(--inv-green-bg);
    border: 1px solid var(--inv-green-line);
}
.pms-inv-balance-bar.is-paid span:first-child,
.pms-inv-balance-bar.is-paid span:last-child {
    color: var(--inv-green) !important;
}

/* Signature Footer */
.pms-inv-footer {
    margin-top: 1.75rem;
    padding-top: 1.1rem;
    border-top: 1px dashed #cbd5e1;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 2rem;
    font-size: .76rem;
    color: var(--inv-muted) !important;
}
.pms-inv-sig-line {
    height: 30px;
    border-bottom: 1px solid #94a3b8;
    margin-bottom: .3rem;
}
.pms-inv-legal {
    margin-top: 1rem;
    text-align: center;
    font-size: .72rem;
    color: var(--inv-muted) !important;
}

@media screen and (max-width: 767.98px) {
    .pms-inv-inner { padding: 1.25rem; }
    .pms-inv-doc { text-align: left; }
    .pms-inv-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .pms-inv-grid { grid-template-columns: 1fr; }
    .pms-inv-summary { grid-template-columns: 1fr; }
    .pms-inv-footer { grid-template-columns: 1fr; gap: 1rem; }
}

@page {
    size: A4 portrait;
    margin: 10mm;
}

@media print {
    * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    html, body {
        width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        overflow: visible !important;
    }
    .pms-no-print,
    .navbar,
    .sidebar,
    .menu,
    .main-menu,
    .topbar,
    .app-sidebar,
    header,
    footer,
    nav,
    aside {
        display: none !important;
    }
    .container-fluid,
    .container-fluid > .row,
    main {
        display: block !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        min-height: 0 !important;
        border: none !important;
        box-shadow: none !important;
    }
    .pms-inv-sheet {
        width: 100% !important;
        max-width: 100% !important;
        max-height: 274mm !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        overflow: hidden !important;
        break-inside: avoid !important;
        page-break-inside: avoid !important;
        break-after: avoid !important;
        page-break-after: avoid !important;
    }
    .pms-inv-accent { height: 4px !important; }
    .pms-inv-inner { padding: 10mm 2mm 4mm !important; }

    .pms-inv-head {
        flex-wrap: nowrap !important;
        padding-bottom: 10px !important;
        margin-bottom: 10px !important;
        gap: 12px !important;
    }
    .pms-inv-brand { font-size: 1.35rem !important; }
    .pms-inv-hotel-meta { font-size: 0.74rem !important; }
    .pms-inv-doc { text-align: right !important; white-space: nowrap !important; }
    .pms-inv-or { font-size: 0.85rem !important; padding: 0.24rem 0.65rem !important; }
    .pms-inv-issued { font-size: 0.72rem !important; margin-top: 0.22rem !important; }
    .pms-inv-status { margin-top: 0.3rem !important; font-size: 0.62rem !important; padding: 0.14rem 0.52rem !important; }

    .pms-inv-kpis {
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        gap: 8px !important;
        margin-bottom: 10px !important;
    }
    .pms-inv-kpi { padding: 0.45rem 0.65rem !important; }
    .pms-inv-kpi__lbl { font-size: 0.6rem !important; }
    .pms-inv-kpi__val { font-size: 0.84rem !important; }

    .pms-inv-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 10px !important;
        margin-bottom: 12px !important;
    }
    .pms-inv-box { padding: 0.65rem 0.8rem !important; font-size: 0.78rem !important; }
    .pms-inv-box__title { padding-bottom: 0.35rem !important; margin-bottom: 0.4rem !important; font-size: 0.62rem !important; }
    .pms-inv-guest-name { font-size: 0.92rem !important; }
    .pms-inv-box-line, .pms-inv-dl { font-size: 0.76rem !important; gap: 0.2rem 0.5rem !important; }
    .pms-inv-dl { grid-template-columns: 88px 1fr !important; }

    .pms-inv-sec-title { font-size: 0.64rem !important; margin-bottom: 0.35rem !important; }
    .pms-inv-table-wrap { margin-bottom: 12px !important; border-radius: 6px !important; }
    .pms-inv-table { font-size: 0.78rem !important; }
    .pms-inv-table thead th { padding: 0.45rem 0.65rem !important; font-size: 0.62rem !important; }
    .pms-inv-table tbody td { padding: 0.48rem 0.65rem !important; }
    .pms-inv-item-title { font-size: 0.82rem !important; }
    .pms-inv-item-sub { font-size: 0.71rem !important; margin-top: 0.1rem !important; }

    .pms-inv-summary {
        grid-template-columns: minmax(0, 1fr) 285px !important;
        gap: 14px !important;
        break-inside: avoid !important;
        page-break-inside: avoid !important;
    }
    .pms-inv-qr-card { padding: 0.65rem 0.75rem !important; gap: 0.7rem !important; }
    .pms-inv-qr-card svg { width: 64px !important; height: 64px !important; }
    .pms-inv-transfer-note { margin-top: 0.45rem !important; padding: 0.45rem 0.65rem !important; font-size: 0.7rem !important; }
    .pms-inv-totals-box { padding: 0.6rem 0.8rem 0.65rem !important; }
    .pms-inv-totals td { padding: 0.22rem 0 !important; font-size: 0.78rem !important; }
    .pms-inv-totals tr.grand td { font-size: 0.96rem !important; padding-top: 0.45rem !important; padding-bottom: 0.3rem !important; }
    .pms-inv-balance-bar { margin-top: 0.4rem !important; padding: 0.45rem 0.65rem !important; }
    .pms-inv-balance-bar span:last-child { font-size: 0.96rem !important; }

    .pms-inv-footer {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 24px !important;
        margin-top: 16px !important;
        padding-top: 10px !important;
        font-size: 0.7rem !important;
    }
    .pms-inv-sig-line { height: 22px !important; }
    .pms-inv-legal { margin-top: 8px !important; font-size: 0.66rem !important; }
}
</style>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 my-3 pms-no-print">
                <div>
                    <h1 class="h4 mb-0 fw-bold">Official Receipt &amp; Guest Folio</h1>
                    <p class="small text-muted mb-0">Print-ready Philippine BIR-style guest folio with VAT breakdown, room transfer history, and SC/PWD discount support.</p>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" onclick="window.print()"><i class="fa-light fa-print me-1"></i>Print / Save PDF</button>
                    <a href="module=booking&amp;view=form&amp;id=<?php echo (int) $booking['id']; ?>" class="btn btn-outline-secondary"><i class="fa-light fa-arrow-left me-1"></i>Back to Booking</a>
                </div>
            </div>

            <article class="pms-inv-sheet">
                <div class="pms-inv-accent"></div>
                <div class="pms-inv-inner">
                    <!-- Header -->
                    <div class="pms-inv-head">
                        <div>
                            <div class="pms-inv-brand"><?php echo $e($hotelTitle); ?></div>
                            <div class="pms-inv-hotel-meta">
                                <?php if ($hotelAddr !== ''): ?><div><?php echo $e($hotelAddr); ?></div><?php endif; ?>
                                <?php $contactLine = trim($hotelPhone . ($hotelPhone !== '' && $hotelEmail !== '' ? ' · ' : '') . $hotelEmail); ?>
                                <?php if ($contactLine !== ''): ?><div><?php echo $e($contactLine); ?></div><?php endif; ?>
                            </div>
                        </div>
                        <div class="pms-inv-doc">
                            <div class="pms-inv-doc-type">Official Receipt / Guest Folio</div>
                            <div class="pms-inv-or"><?php echo $e($orNumber); ?></div>
                            <div class="pms-inv-issued">Issued <?php echo $e(date('M j, Y · g:i A')); ?></div>
                            <div><span class="pms-inv-status <?php echo $statusClass; ?>"><?php echo $e($statusLabel); ?></span></div>
                        </div>
                    </div>

                    <!-- At-a-glance KPI strip -->
                    <div class="pms-inv-kpis">
                        <div class="pms-inv-kpi">
                            <div class="pms-inv-kpi__lbl">Check-in</div>
                            <div class="pms-inv-kpi__val"><?php echo $e($arrival); ?></div>
                        </div>
                        <div class="pms-inv-kpi">
                            <div class="pms-inv-kpi__lbl">Check-out</div>
                            <div class="pms-inv-kpi__val"><?php echo $e($departure); ?></div>
                        </div>
                        <div class="pms-inv-kpi">
                            <div class="pms-inv-kpi__lbl">Duration</div>
                            <div class="pms-inv-kpi__val"><?php echo $totalNights; ?> night<?php echo $totalNights === 1 ? '' : 's'; ?></div>
                        </div>
                        <div class="pms-inv-kpi is-balance<?php echo $balanceCents <= 0 ? ' is-paid' : ''; ?>">
                            <div class="pms-inv-kpi__lbl"><?php echo $balanceCents <= 0 ? 'Settlement' : 'Balance Due'; ?></div>
                            <div class="pms-inv-kpi__val"><?php echo $balanceCents <= 0 ? 'Paid in Full' : $e($cents($balanceCents)); ?></div>
                        </div>
                    </div>

                    <!-- Guest & Stay Cards -->
                    <div class="pms-inv-grid">
                        <div class="pms-inv-box">
                            <div class="pms-inv-box__title"><span>Billed To (Guest)</span></div>
                            <div class="pms-inv-guest-name"><?php echo $e($guestName); ?></div>
                            <?php if ($guestCompany !== ''): ?><div class="pms-inv-box-line"><strong><?php echo $e($guestCompany); ?></strong></div><?php endif; ?>
                            <?php if (!empty($booking['email'])): ?><div class="pms-inv-box-line"><?php echo $e($booking['email']); ?></div><?php endif; ?>
                            <?php if (!empty($booking['phone'])): ?><div class="pms-inv-box-line"><?php echo $e($booking['phone']); ?></div><?php endif; ?>
                            <?php if ($guestAddress !== ''): ?><div class="pms-inv-box-line" style="margin-top:.2rem;color:#64748b !important;"><?php echo $e($guestAddress); ?></div><?php endif; ?>
                            <?php if (is_array($sc) && !empty($sc['enabled'])): ?>
                                <div class="pms-inv-box-line" style="margin-top:.45rem;padding-top:.4rem;border-top:1px dashed #cbd5e1;">
                                    <strong><?php echo $sc['type'] === 'pwd' ? 'PWD' : 'Senior Citizen'; ?> ID:</strong> <?php echo $e($sc['id_number'] ?? ''); ?>
                                    <?php if (!empty($sc['guest_name'])): ?>(<?php echo $e($sc['guest_name']); ?>)<?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="pms-inv-box">
                            <div class="pms-inv-box__title">
                                <span>Stay Details</span>
                                <?php if ($tg !== null): ?><span class="pms-inv-transfer-pill">Combined Room Transfer</span><?php endif; ?>
                            </div>
                            <dl class="pms-inv-dl">
                                <dt>Booking Ref</dt>
                                <dd>
                                    <?php if ($tg !== null): ?>
                                        <span class="pms-inv-ref-chain">
                                            <?php $refs = array_column($tg['segments'], 'reference');
                                            foreach ($refs as $i => $segR):
                                                if ($i > 0) echo '<span class="pms-inv-ref-arrow">&rarr;</span>';
                                                echo '<span class="pms-inv-ref-pill">' . $e($segR) . '</span>';
                                            endforeach; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="pms-inv-ref-pill"><?php echo $e($ref); ?></span>
                                    <?php endif; ?>
                                </dd>
                                <dt>Check-in</dt>
                                <dd><?php echo $e($arrival); ?></dd>
                                <dt>Check-out</dt>
                                <dd><?php echo $e($departure); ?></dd>
                                <dt>Stay Summary</dt>
                                <dd><?php echo $totalNights; ?> night<?php echo $totalNights === 1 ? '' : 's'; ?><?php echo $roomCount > 0 ? ' · ' . $roomCount . ' room segment' . ($roomCount === 1 ? '' : 's') : ''; ?></dd>
                                <dt>Payment Method</dt>
                                <dd><?php echo $e($paymentMethodLabel); ?></dd>
                            </dl>
                        </div>
                    </div>

                    <!-- Itemized Charges -->
                    <h2 class="pms-inv-sec-title">Itemized Charges</h2>
                    <div class="pms-inv-table-wrap">
                        <table class="pms-inv-table">
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th class="num">Qty</th>
                                    <th class="num">Unit Rate</th>
                                    <th class="num">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($lineItems === []): ?>
                                    <tr>
                                        <td colspan="4" style="text-align:center;color:#64748b !important;padding:1.25rem;">No charges recorded yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($lineItems as $item): ?>
                                        <tr>
                                            <td>
                                                <div class="pms-inv-item-head">
                                                    <span class="pms-inv-cat <?php echo $item['badgeClass']; ?>"><?php echo $e($item['badge']); ?></span>
                                                    <span class="pms-inv-item-title"><?php echo $e($item['title']); ?></span>
                                                    <?php if ($item['seg'] !== ''): ?>
                                                        <span class="pms-inv-seg"><?php echo $e($item['seg']); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if ($item['sub'] !== ''): ?>
                                                    <div class="pms-inv-item-sub"><?php echo $e($item['sub']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="num"><?php echo $e($item['qty']); ?></td>
                                            <td class="num"><?php echo $e($item['unit']); ?></td>
                                            <td class="num"><strong><?php echo $e($item['amount']); ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Verification + Totals -->
                    <div class="pms-inv-summary">
                        <div>
                            <div class="pms-inv-qr-card">
                                <svg width="<?php echo $size; ?>" height="<?php echo $size; ?>" viewBox="0 0 <?php echo $size; ?> <?php echo $size; ?>" aria-label="Receipt verification code" style="flex:none;border:1px solid #cbd5e1;padding:4px;border-radius:6px;background:#fff;">
                                    <?php echo $rects; ?>
                                </svg>
                                <div>
                                    <div class="pms-inv-qr-title">Scan / Reference Code</div>
                                    <div class="pms-inv-qr-code"><?php echo $e($orNumber); ?><?php echo $ref !== '' ? ' · ' . $e($ref) : ''; ?></div>
                                    <div class="pms-inv-qr-note">Thank you for staying with <?php echo $e($hotelTitle); ?>.</div>
                                </div>
                            </div>
                            <?php if ($tg !== null): ?>
                                <div class="pms-inv-transfer-note">
                                    <strong>Combined Room Transfer:</strong> This receipt consolidates all linked room segments under one Official Receipt (<strong><?php echo $e($orNumber); ?></strong>). Existing payments remain attached to the original segment so collections are never double-counted.
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="pms-inv-totals-box">
                            <table class="pms-inv-totals">
                                <tr>
                                    <td class="lbl">Gross Subtotal</td>
                                    <td class="val"><?php echo $e($cents($grossCents)); ?></td>
                                </tr>
                                <?php if ($vatableSalesCents > 0): ?>
                                    <tr>
                                        <td class="lbl">VATable Sales</td>
                                        <td class="val"><?php echo $e($cents($vatableSalesCents)); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="lbl">12% VAT (Included)</td>
                                        <td class="val"><?php echo $e($cents($vatAmountCents)); ?></td>
                                    </tr>
                                <?php endif; ?>
                                <?php if ($vatExemptCents > 0): ?>
                                    <tr>
                                        <td class="lbl">VAT-Exempt Sales (RA 9994/10754)</td>
                                        <td class="val"><?php echo $e($cents($vatExemptCents)); ?></td>
                                    </tr>
                                    <tr class="is-discount">
                                        <td>Less: 20% SC/PWD Discount</td>
                                        <td class="val" style="color:#047857 !important;">&minus; <?php echo $e($cents($scPwdDiscountCents)); ?></td>
                                    </tr>
                                <?php endif; ?>
                                <tr class="grand">
                                    <td>Total Amount Due</td>
                                    <td class="val"><?php echo $e($cents($totalCents)); ?></td>
                                </tr>
                                <tr class="is-paid">
                                    <td>Amount Paid</td>
                                    <td class="val" style="color:#047857 !important;">&minus; <?php echo $e($cents($paidCents)); ?></td>
                                </tr>
                            </table>
                            <div class="pms-inv-balance-bar<?php echo $balanceCents <= 0 ? ' is-paid' : ''; ?>">
                                <span><?php echo $balanceCents <= 0 ? 'Status' : 'Balance Remaining'; ?></span>
                                <span><?php echo $balanceCents <= 0 ? 'PAID IN FULL' : $e($cents($balanceCents)); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Signature Footer -->
                    <div class="pms-inv-footer">
                        <div>
                            <div class="pms-inv-sig-line"></div>
                            <div>Prepared by / Front Desk &middot; <?php echo $e($hotelTitle); ?></div>
                        </div>
                        <div>
                            <div class="pms-inv-sig-line"></div>
                            <div>Guest Signature &middot; <?php echo $e($guestName); ?></div>
                        </div>
                    </div>
                    <div class="pms-inv-legal">
                        This is a system-generated guest folio &amp; official receipt reference for <?php echo $e($hotelTitle); ?>. Please keep this document for your records.
                    </div>
                </div>
            </article>
        </main>
    </div>
</div>
