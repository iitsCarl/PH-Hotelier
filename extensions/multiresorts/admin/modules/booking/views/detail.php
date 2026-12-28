<?php

use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Common\Utils\UrlUtils;
use DevCarl\Extensions\Multiresorts\Booking\BookingStatus;
use DevCarl\Extensions\Multiresorts\Payments\PaymentMethod;
use DevCarl\Extensions\Multiresorts\Repositories\PaymentRepository;
use DevCarl\Extensions\Multiresorts\Services\PmsOperationsService;

debug_backtrace() || die('Direct access not permitted');

$text = static function ($key, $fallback) use ($adminContext) {
    $value = $adminContext->texts[$key] ?? '';
    return is_string($value) && $value !== '' ? $value : $fallback;
};
$e = static function ($value) {
    return HtmlUtils::escape((string) $value);
};
$format = $bookingFormat;
$status = (string) $booking['status'];
$arrival = gmdate('Y-m-d', (int) $booking['arrival']);
$departure = gmdate('Y-m-d', (int) $booking['departure']);
$statusTones = [
    BookingStatus::PENDING => 'warning text-dark',
    BookingStatus::AWAITING_PAYMENT => 'info text-dark',
    BookingStatus::CONFIRMED => 'success',
    BookingStatus::CANCELLED => 'secondary'
];
$paymentTones = [
    PaymentRepository::PAID => 'success',
    PaymentRepository::PENDING => 'warning text-dark',
    PaymentRepository::FAILED => 'danger',
    PaymentRepository::CANCELLED => 'secondary',
    PaymentRepository::REFUNDED => 'info text-dark'
];
$methodLabel = static function (string $method) use ($text) {
    return $text('MR_METHOD_' . strtoupper($method), $method);
};
$cents = static function (int $value) use ($format) {
    return $format->cents($value);
};
$formatTimestamp = static function (int $ts): string {
    return $ts > 0 ? date('M j, Y · g:i A', $ts) : '';
};
$formatClock = static function (string $time): string {
    $time = trim($time);
    if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $time, $m)) {
        $ts = mktime((int) $m[1], (int) $m[2], 0, 1, 1, 2000);
        if ($ts !== false) {
            return date('g:i A', $ts);
        }
    }
    return $time;
};
$isXendit = static function (string $method): bool {
    return stripos($method, 'xendit') !== false;
};
$xenditLogoUrl = UrlUtils::extensionAsset('multiresorts', 'images/xendit-logo.svg');
$awaited = in_array($status, [BookingStatus::PENDING, BookingStatus::AWAITING_PAYMENT], true) ? $bookingDue : 0;
$deadline = $booking['expires_at'] !== null ? $formatTimestamp((int) $booking['expires_at']) : '';
$statusLabel = static function (string $value) use ($text) {
    return $text('MR_STATUS_' . strtoupper($value), $value);
};
$guests = static function (int $adults, array $ages) use ($text) {
    $label = sprintf($text('MR_GUESTS_ADULTS', '%d adult(s)'), $adults);
    if ($ages !== []) {
        $label .= ', ' . sprintf($text('MR_GUESTS_CHILDREN', '%1$d child(ren): %2$s'), count($ages), implode(', ', $ages));
    }
    return $label;
};
$imported = $bookingOrigin !== null;
$platformLabels = ['airbnb' => 'Airbnb', 'booking' => 'Booking.com', 'vrbo' => 'Vrbo / Abritel', 'google' => 'Google Agenda', 'other' => $text('MR_ICAL_PLATFORM_OTHER', 'Other platform')];
$platformLabel = $imported ? ($platformLabels[(string) $bookingOrigin['platform']] ?? (string) $bookingOrigin['platform']) : '';
// The platforms give no amount: an amount still at zero is shown as unknown.
$amount = static function ($value) use ($format, $imported) {
    return $imported && (float) $value === 0.0 ? '—' : $format->amount((string) $value);
};

// Aggregate guest count & payment progress for the quick-glance summary strip.
$totalAdults = 0;
$totalChildren = 0;
$unplacedRooms = 0;
foreach ($booking['rooms'] ?? [] as $r) {
    $totalAdults += (int) ($r['adults'] ?? 0);
    $totalChildren += count($r['children_ages'] ?? []);
    if (($r['unit'] ?? null) === null) {
        $unplacedRooms++;
    }
}
$totalGuestsSummary = $imported && $totalAdults === 0
    ? '—'
    : sprintf($totalAdults === 1 ? '%d adult' : '%d adults', $totalAdults)
        . ($totalChildren > 0 ? ', ' . sprintf($totalChildren === 1 ? '%d child' : '%d children', $totalChildren) : '');

$totalFloat = (float) ($booking['total'] ?? 0);
$paidFloat = (float) ($booking['paid'] ?? 0);
$balanceCents = (int) $bookingBalance;
$paidPct = $totalFloat > 0 ? (int) min(100, max(0, round(($paidFloat / $totalFloat) * 100))) : 0;
if ($totalFloat > 0 && $balanceCents <= 0) {
    $payBadgeLabel = 'Paid in full';
    $payBadgeTone = 'success';
} elseif ($paidFloat > 0) {
    $payBadgeLabel = $paidPct . '% paid';
    $payBadgeTone = 'warning text-dark';
} else {
    $payBadgeLabel = 'Unpaid';
    $payBadgeTone = 'secondary';
}

$guestFullName = trim((string) $booking['firstname'] . ' ' . (string) $booking['lastname']);
$initials = '';
if ($guestFullName !== '') {
    $parts = preg_split('/\s+/', $guestFullName) ?: [];
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
}
if ($initials === '') {
    $initials = 'G';
}
$normalizeText = static function (string $val): string {
    return strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '', $val)));
};
$opsData = is_array($stayOps ?? null) ? $stayOps : [];
$folioData = is_array($bookingFolio ?? null) ? $bookingFolio : [];
$hkMap = is_array($unitHousekeeping ?? null) ? $unitHousekeeping : [];
$stayStage = (string) ($opsData['stage'] ?? PmsOperationsService::STAGE_EXPECTED);
$dirtyAssignedUnits = [];
foreach ($booking['rooms'] ?? [] as $r) {
    $rKey = (int) ($r['id_room'] ?? 0) . '_' . (int) ($r['unit'] ?? 0);
    $uHk = $hkMap[$rKey] ?? null;
    if (is_array($uHk) && in_array($uHk['status'] ?? '', [PmsOperationsService::HK_DIRTY, PmsOperationsService::HK_OOO], true)) {
        $uName = $bookingUnits[(int) $r['id_room']][(int) $r['unit']] ?? ('Unit ' . (int) $r['unit']);
        $dirtyAssignedUnits[] = $uName . ' (' . (PmsOperationsService::HK_LABELS[$uHk['status']] ?? $uHk['status']) . ')';
    }
}
$stageBadgeHtml = match ($stayStage) {
    PmsOperationsService::STAGE_CHECKED_IN => '<span class="badge rounded-pill bg-success"><i class="fa-light fa-door-open me-1"></i>Checked In</span>',
    PmsOperationsService::STAGE_CHECKED_OUT => '<span class="badge rounded-pill bg-secondary"><i class="fa-light fa-door-closed me-1"></i>Checked Out</span>',
    PmsOperationsService::STAGE_NO_SHOW => '<span class="badge rounded-pill bg-danger"><i class="fa-light fa-user-minus me-1"></i>No Show</span>',
    default => '',
};
?>

<style>
.mr-bk-detail .mr-bk-kpi-strip {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: .85rem;
    margin-bottom: 1.25rem;
}
.mr-bk-detail .mr-bk-kpi {
    display: flex;
    align-items: center;
    gap: .85rem;
    padding: 1rem 1.15rem;
    border: 1px solid rgba(15, 23, 42, .08);
    border-radius: 1rem;
    background: var(--bs-body-bg, #fff);
    box-shadow: 0 4px 16px rgba(15, 23, 42, .04);
}
.mr-bk-detail .mr-bk-kpi__icon {
    display: inline-flex;
    flex: none;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    border-radius: .85rem;
    background: rgba(124, 58, 237, .1);
    color: var(--theme-color-1, #7c3aed);
    font-size: 1.15rem;
}
.mr-bk-detail .mr-bk-kpi--paid .mr-bk-kpi__icon {
    background: rgba(16, 185, 129, .12);
    color: #059669;
}
.mr-bk-detail .mr-bk-kpi--balance .mr-bk-kpi__icon {
    background: rgba(245, 158, 11, .14);
    color: #d97706;
}
.mr-bk-detail .mr-bk-kpi--balance.is-settled .mr-bk-kpi__icon {
    background: rgba(16, 185, 129, .12);
    color: #059669;
}
.mr-bk-detail .mr-bk-kpi__label {
    font-size: .74rem;
    font-weight: 700;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--bs-secondary-color, #64748b);
}
.mr-bk-detail .mr-bk-kpi__value {
    font-size: 1.15rem;
    font-weight: 800;
    line-height: 1.2;
    color: var(--bs-body-color, #0f172a);
}
.mr-bk-detail .mr-bk-kpi__sub {
    font-size: .78rem;
    color: var(--bs-secondary-color, #64748b);
    margin-top: .1rem;
}
.mr-bk-detail .mr-bk-card {
    border: 1px solid rgba(15, 23, 42, .08);
    border-radius: 1rem;
    box-shadow: 0 6px 22px rgba(15, 23, 42, .04);
    overflow: hidden;
}
.mr-bk-detail .mr-bk-card__head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: .65rem;
    padding: .95rem 1.25rem;
    border-bottom: 1px solid rgba(15, 23, 42, .07);
    background: rgba(248, 250, 252, .85);
}
.mr-bk-detail .mr-bk-card__title {
    display: inline-flex;
    align-items: center;
    gap: .5rem;
    margin: 0;
    font-size: .82rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--bs-body-color, #334155);
}
.mr-bk-detail .mr-bk-card__title i {
    color: var(--theme-color-1, #7c3aed);
}
.mr-bk-detail .mr-bk-stay-banner {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.15rem 1.35rem;
    background: linear-gradient(135deg, rgba(124, 58, 237, .04), rgba(16, 185, 129, .03));
    border-bottom: 1px solid rgba(15, 23, 42, .07);
}
.mr-bk-detail .mr-bk-stay-dates {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .75rem;
    flex: 1 1 auto;
}
.mr-bk-detail .mr-bk-date-chip {
    display: flex;
    align-items: center;
    gap: .7rem;
    padding: .62rem .95rem;
    border-radius: .85rem;
    background: #fff;
    border: 1px solid rgba(15, 23, 42, .08);
    box-shadow: 0 2px 8px rgba(15, 23, 42, .04);
    min-width: 170px;
}
.mr-bk-detail .mr-bk-date-chip__icon {
    width: 34px;
    height: 34px;
    border-radius: .65rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(124, 58, 237, .1);
    color: var(--theme-color-1, #7c3aed);
    font-size: .92rem;
    flex-shrink: 0;
}
.mr-bk-detail .mr-bk-date-chip__icon--out {
    background: rgba(245, 158, 11, .14);
    color: #b45309;
}
.mr-bk-detail .mr-bk-date-chip small {
    display: block;
    font-size: .66rem;
    font-weight: 800;
    letter-spacing: .07em;
    text-transform: uppercase;
    color: var(--bs-secondary-color, #64748b);
    line-height: 1.2;
}
.mr-bk-detail .mr-bk-date-chip strong {
    display: block;
    font-size: .92rem;
    font-weight: 800;
    color: var(--bs-body-color, #0f172a);
    line-height: 1.25;
}
.mr-bk-detail .mr-bk-date-chip__time {
    display: block;
    font-size: .72rem;
    color: #64748b;
    margin-top: 1px;
}
.mr-bk-detail .mr-bk-nights-connector {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    padding: .3rem .75rem;
    border-radius: 999px;
    background: rgba(124, 58, 237, .09);
    color: var(--theme-color-1, #7c3aed);
    font-size: .75rem;
    font-weight: 800;
    white-space: nowrap;
}
.mr-bk-detail .mr-bk-bill-sec {
    padding: .85rem 1.35rem .35rem;
}
.mr-bk-detail .mr-bk-bill-sec + .mr-bk-bill-sec {
    border-top: 1px dashed rgba(15, 23, 42, .12);
}
.mr-bk-detail .mr-bk-bill-sec__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .5rem;
    margin-bottom: .55rem;
}
.mr-bk-detail .mr-bk-bill-sec__title {
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: #64748b;
    display: inline-flex;
    align-items: center;
    gap: .45rem;
}
.mr-bk-detail .mr-bk-bill-sec__sub {
    font-size: .78rem;
    font-weight: 700;
    color: #334155;
}
.mr-bk-detail .mr-bk-line {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: .68rem 0;
    border-bottom: 1px solid rgba(15, 23, 42, .055);
}
.mr-bk-detail .mr-bk-line:last-child {
    border-bottom: 0;
}
.mr-bk-detail .mr-bk-line__left {
    display: flex;
    align-items: center;
    gap: .78rem;
    min-width: 0;
    flex: 1 1 auto;
}
.mr-bk-detail .mr-bk-line__icon {
    width: 36px;
    height: 36px;
    border-radius: .7rem;
    flex: 0 0 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: .9rem;
    background: #f1f5f9;
    color: #475569;
}
.mr-bk-detail .mr-bk-line__icon--room {
    width: 40px;
    height: 40px;
    flex-basis: 40px;
    background: rgba(124, 58, 237, .11);
    color: var(--theme-color-1, #7c3aed);
    font-size: 1rem;
}
.mr-bk-detail .mr-bk-line__icon--tax {
    width: 32px;
    height: 32px;
    flex-basis: 32px;
    background: rgba(100, 116, 139, .1);
    color: #64748b;
    font-size: .82rem;
}
.mr-bk-detail .mr-bk-line__icon--discount {
    background: rgba(16, 185, 129, .14);
    color: #047857;
}
.mr-bk-detail .mr-bk-line__body {
    min-width: 0;
    flex: 1 1 auto;
}
.mr-bk-detail .mr-bk-line__title {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .4rem;
    font-size: .92rem;
    font-weight: 700;
    color: var(--bs-body-color, #0f172a);
    line-height: 1.3;
}
.mr-bk-detail .mr-bk-line__meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .35rem .75rem;
    font-size: .78rem;
    color: #64748b;
    margin-top: 2px;
}
.mr-bk-detail .mr-bk-line__amt {
    text-align: right;
    white-space: nowrap;
    flex-shrink: 0;
}
.mr-bk-detail .mr-bk-line__amt strong {
    display: block;
    font-size: .94rem;
    font-weight: 800;
    color: var(--bs-body-color, #0f172a);
}
.mr-bk-detail .mr-bk-line__amt small {
    display: block;
    font-size: .72rem;
    color: #64748b;
}
.mr-bk-detail .mr-bk-chip {
    display: inline-flex;
    align-items: center;
    padding: .16rem .5rem;
    border-radius: 999px;
    font-size: .68rem;
    font-weight: 700;
    line-height: 1.25;
    white-space: nowrap;
}
.mr-bk-detail .mr-bk-chip--unit {
    background: rgba(124, 58, 237, .12);
    color: var(--theme-color-1, #7c3aed);
}
.mr-bk-detail .mr-bk-chip--neutral {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid rgba(15, 23, 42, .08);
}
.mr-bk-detail .mr-bk-chip--ok {
    background: rgba(16, 185, 129, .14);
    color: #047857;
}
.mr-bk-detail .mr-bk-chip--warn {
    background: rgba(245, 158, 11, .16);
    color: #b45309;
}
.mr-bk-detail .mr-bk-total-panel {
    margin: .5rem 1.35rem 1.25rem;
    padding: 1rem 1.15rem;
    border-radius: .95rem;
    background: linear-gradient(135deg, rgba(124, 58, 237, .07), rgba(124, 58, 237, .03));
    border: 1px solid rgba(124, 58, 237, .18);
}
.mr-bk-detail .mr-bk-total-main {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}
.mr-bk-detail .mr-bk-total-main__lbl {
    font-size: .78rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--theme-color-1, #7c3aed);
}
.mr-bk-detail .mr-bk-total-main__hint {
    font-size: .75rem;
    color: #64748b;
    margin-top: 2px;
}
.mr-bk-detail .mr-bk-total-main__val {
    font-size: 1.45rem;
    font-weight: 800;
    letter-spacing: -.02em;
    color: var(--bs-body-color, #0f172a);
    white-space: nowrap;
}
.mr-bk-detail .mr-bk-settle-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: .65rem;
    margin-top: .85rem;
    padding-top: .85rem;
    border-top: 1px dashed rgba(124, 58, 237, .24);
}
.mr-bk-detail .mr-bk-settle-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .5rem;
    padding: .62rem .85rem;
    border-radius: .7rem;
    background: #fff;
    border: 1px solid rgba(15, 23, 42, .07);
}
.mr-bk-detail .mr-bk-settle-box small {
    font-size: .72rem;
    font-weight: 700;
    color: #64748b;
    display: inline-flex;
    align-items: center;
    gap: .35rem;
}
.mr-bk-detail .mr-bk-settle-box strong {
    font-size: .92rem;
    font-weight: 800;
    white-space: nowrap;
}
.mr-bk-detail .mr-bk-settle-box--paid {
    background: rgba(16, 185, 129, .08);
    border-color: rgba(16, 185, 129, .24);
}
.mr-bk-detail .mr-bk-settle-box--due {
    background: rgba(245, 158, 11, .09);
    border-color: rgba(245, 158, 11, .28);
}
@media (max-width: 575.98px) {
    .mr-bk-detail .mr-bk-settle-grid {
        grid-template-columns: 1fr;
    }
    .mr-bk-detail .mr-bk-date-chip {
        min-width: 0;
        flex: 1 1 140px;
    }
}
.mr-bk-detail .mr-bk-table th {
    font-size: .74rem;
    font-weight: 700;
    letter-spacing: .05em;
    text-transform: uppercase;
    color: var(--bs-secondary-color, #64748b);
    background: var(--bs-tertiary-bg, #f8fafc);
    text-align: left;
    border-bottom-width: 1px;
    padding: .72rem 1rem;
}
.mr-bk-detail .mr-bk-table th.text-end {
    text-align: right;
}
.mr-bk-detail .mr-bk-table td {
    padding: .78rem 1rem;
    vertical-align: middle;
}
.mr-bk-detail .mr-bk-table .mr-bk-subrow td {
    padding-top: .58rem;
    padding-bottom: .58rem;
    font-size: .92rem;
}
.mr-bk-detail .mr-bk-table .mr-bk-room-badge {
    font-weight: 700;
    font-size: .74rem;
    padding: .24rem .5rem;
    border-radius: 9999px;
    background: rgba(124, 58, 237, .1);
    color: var(--theme-color-1, #7c3aed);
}
.mr-bk-detail .mr-bk-table tfoot .mr-bk-total-row th,
.mr-bk-detail .mr-bk-table tfoot .mr-bk-total-row td {
    padding: .9rem 1rem;
    font-size: 1.04rem;
    font-weight: 800;
    background: rgba(124, 58, 237, .06);
    border-top: 2px solid rgba(124, 58, 237, .22);
}
.mr-bk-detail .mr-bk-table tfoot .mr-bk-balance-row td {
    padding: .58rem 1rem;
    font-size: .9rem;
    border-top: 0;
}
.mr-bk-detail .mr-bk-pay-metrics {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: .75rem;
    margin-bottom: .85rem;
}
.mr-bk-detail .mr-bk-pay-metric {
    padding: .85rem 1rem;
    border-radius: .8rem;
    border: 1px solid rgba(15, 23, 42, .08);
    background: var(--bs-tertiary-bg, #f8fafc);
}
.mr-bk-detail .mr-bk-pay-metric--paid {
    background: rgba(16, 185, 129, .08);
    border-color: rgba(16, 185, 129, .24);
}
.mr-bk-detail .mr-bk-pay-metric--due {
    background: rgba(245, 158, 11, .09);
    border-color: rgba(245, 158, 11, .28);
}
.mr-bk-detail .mr-bk-pay-metric small {
    display: block;
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .05em;
    text-transform: uppercase;
    color: var(--bs-secondary-color, #64748b);
    margin-bottom: .2rem;
}
.mr-bk-detail .mr-bk-pay-metric strong {
    font-size: 1.18rem;
    font-weight: 800;
}
.mr-bk-detail .mr-bk-progress {
    height: 7px;
    border-radius: 9999px;
    background: rgba(15, 23, 42, .08);
    overflow: hidden;
    margin-bottom: 1rem;
}
.mr-bk-detail .mr-bk-progress__bar {
    height: 100%;
    border-radius: 9999px;
    background: linear-gradient(90deg, #10b981, #059669);
    transition: width .3s ease;
}
.mr-bk-detail .mr-bk-ref {
    display: inline-block;
    padding: .16rem .45rem;
    border-radius: .4rem;
    background: var(--bs-tertiary-bg, #f1f5f9);
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: .78rem;
    color: var(--bs-body-color, #334155);
}
.mr-bk-detail .mr-bk-xendit-logo {
    height: 16px;
    width: auto;
    vertical-align: -3px;
}
.mr-bk-detail .mr-bk-record-box {
    margin-top: .75rem;
    padding: 1rem;
    border-radius: .85rem;
    border: 1px dashed rgba(124, 58, 237, .35);
    background: rgba(124, 58, 237, .03);
}
.mr-bk-detail .mr-bk-guest-head {
    display: flex;
    align-items: center;
    gap: .85rem;
    margin-bottom: .95rem;
}
.mr-bk-detail .mr-bk-avatar {
    display: inline-flex;
    flex: none;
    align-items: center;
    justify-content: center;
    width: 46px;
    height: 46px;
    border-radius: 9999px;
    background: linear-gradient(135deg, #16243d, #2c436b);
    color: #fff;
    font-weight: 800;
    font-size: 1rem;
    letter-spacing: .04em;
}
.mr-bk-detail .mr-bk-contact-list {
    display: grid;
    gap: .5rem;
    margin: 0;
    padding: 0;
    list-style: none;
}
.mr-bk-detail .mr-bk-contact-item {
    display: flex;
    align-items: flex-start;
    gap: .6rem;
    padding: .5rem .7rem;
    border-radius: .65rem;
    background: var(--bs-tertiary-bg, #f8fafc);
    font-size: .9rem;
    word-break: break-word;
}
.mr-bk-detail .mr-bk-contact-item i {
    margin-top: .22rem;
    color: var(--theme-color-1, #7c3aed);
}
.mr-bk-detail .mr-bk-notify-box {
    padding: .55rem .75rem;
    border-radius: .65rem;
    background: var(--bs-tertiary-bg, #f8fafc);
    border: 1px solid rgba(15, 23, 42, .06);
}
html.dark .mr-bk-detail .mr-bk-kpi,
html.dark .mr-bk-detail .mr-bk-card {
    background: var(--gogo-paper, #1f2430);
    border-color: var(--gogo-border-soft, rgba(255, 255, 255, .1));
}
html.dark .mr-bk-detail .mr-bk-card__head,
html.dark .mr-bk-detail .mr-bk-stay-banner,
html.dark .mr-bk-detail .mr-bk-table th {
    background: var(--gogo-subtle, rgba(255, 255, 255, .04));
    border-color: var(--gogo-border-soft, rgba(255, 255, 255, .09));
}
html.dark .mr-bk-detail .mr-bk-date-chip,
html.dark .mr-bk-detail .mr-bk-pay-metric,
html.dark .mr-bk-detail .mr-bk-contact-item,
html.dark .mr-bk-detail .mr-bk-notify-box,
html.dark .mr-bk-detail .mr-bk-ref {
    background: var(--gogo-subtle, rgba(255, 255, 255, .05));
    border-color: var(--gogo-border-soft, rgba(255, 255, 255, .1));
    color: var(--gogo-text, #e2e8f0);
}
html.dark .mr-bk-detail .mr-bk-kpi__value,
html.dark .mr-bk-detail .mr-bk-date-chip strong,
html.dark .mr-bk-detail .mr-bk-card__title,
html.dark .mr-bk-detail .mr-bk-line__title,
html.dark .mr-bk-detail .mr-bk-line__amt strong,
html.dark .mr-bk-detail .mr-bk-total-main__val {
    color: var(--gogo-text-strong, #f8fafc);
}
html.dark .mr-bk-detail .mr-bk-bill-sec + .mr-bk-bill-sec,
html.dark .mr-bk-detail .mr-bk-line {
    border-color: rgba(255, 255, 255, .08);
}
html.dark .mr-bk-detail .mr-bk-line__icon,
html.dark .mr-bk-detail .mr-bk-chip--neutral,
html.dark .mr-bk-detail .mr-bk-settle-box {
    background: rgba(255, 255, 255, .06);
    border-color: rgba(255, 255, 255, .1);
    color: #cbd5e1;
}
html.dark .mr-bk-detail .mr-bk-total-panel {
    background: rgba(167, 139, 250, .1);
    border-color: rgba(167, 139, 250, .28);
}
html.dark .mr-bk-detail .mr-bk-bill-sec__sub {
    color: #cbd5e1;
}
html.dark .mr-bk-detail .mr-bk-settle-box--paid {
    background: rgba(16, 185, 129, .14);
    border-color: rgba(16, 185, 129, .32);
}
html.dark .mr-bk-detail .mr-bk-settle-box--due {
    background: rgba(245, 158, 11, .14);
    border-color: rgba(245, 158, 11, .34);
}
html.dark .mr-bk-detail .mr-bk-table tfoot .mr-bk-total-row th,
html.dark .mr-bk-detail .mr-bk-table tfoot .mr-bk-total-row td {
    background: rgba(167, 139, 250, .12);
    border-top-color: rgba(167, 139, 250, .35);
}
html.dark .mr-bk-detail .mr-bk-pay-metric--paid {
    background: rgba(16, 185, 129, .14);
    border-color: rgba(16, 185, 129, .32);
}
html.dark .mr-bk-detail .mr-bk-pay-metric--due {
    background: rgba(245, 158, 11, .14);
    border-color: rgba(245, 158, 11, .34);
}
@media (max-width: 1199.98px) {
    .mr-bk-detail .mr-bk-kpi-strip {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 575.98px) {
    .mr-bk-detail .mr-bk-kpi-strip,
    .mr-bk-detail .mr-bk-pay-metrics {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5 mr-booking-sheet mr-bk-detail">
            <?php
            $contentHeaderTitle = sprintf($text('MR_BOOKING_TITLE', 'Booking %s'), $booking['reference']);
            $contentHeaderIcon = defined('ICON') ? ICON : 'calendar-check';
            $contentHeaderSubtitle = '<p class="mb-0 mt-1 d-flex flex-wrap align-items-center gap-2">'
                . '<span class="badge rounded-pill bg-' . $statusTones[$status] . '">' . $e($statusLabel($status)) . '</span>'
                . (!empty($isArchived) ? '<span class="badge rounded-pill bg-dark"><i class="fa-light fa-box-archive me-1"></i>Archived</span>' : '')
                . $stageBadgeHtml
                . (!$imported ? '<span class="badge rounded-pill bg-' . $payBadgeTone . '">' . $e($payBadgeLabel) . '</span>' : '')
                . ($unplacedRooms > 0 ? '<span class="badge rounded-pill bg-warning text-dark"><i class="fa-light fa-triangle-exclamation"></i> ' . $e($unplacedRooms === 1 ? '1 room to assign' : $unplacedRooms . ' rooms to assign') . '</span>' : '')
                . ($status === BookingStatus::CANCELLED && ($booking['cancelled_by'] ?? '') === 'guest'
                    ? '<span class="badge rounded-pill bg-light text-dark border">' . $e(sprintf($text('MR_CANCELLED_BY_GUEST', 'Cancelled online by the guest on %s'), $formatTimestamp((int) $booking['cancel_date']))) . '</span>'
                    : '')
                . ($imported ? '<span class="mr-platform mr-platform-' . $e($bookingOrigin['platform']) . '">' . $e($platformLabel) . '</span>' : '')
                . '<span class="text-muted small"><i class="fa-light fa-clock"></i> ' . $e(sprintf($imported ? $text('MR_IMPORTED_AT', 'Imported on %s') : $text('MR_BOOKED_AT', 'Booked on %s'), $formatTimestamp((int) $booking['add_date']))) . '</span></p>';
            $contentHeaderActions = ($canEdit && $status !== BookingStatus::CANCELLED && !$imported
                    ? '<a class="btn btn-primary" href="module=booking&amp;view=edit&amp;id=' . (int) $booking['id'] . '"><i class="fa-light fa-fw fa-pen"></i> ' . $e($text('MR_EDIT', 'Change')) . '</a> '
                    : '')
                . '<a class="btn btn-outline-primary" href="module=booking&amp;view=invoice&amp;id=' . (int) $booking['id'] . '"><i class="fa-light fa-fw fa-receipt"></i> Receipt / Folio</a> '
                . '<a class="btn btn-outline-secondary" href="module=booking&amp;view=planning&amp;hotel=' . (int) $booking['id_hotel'] . '&amp;from=' . $e(gmdate('Y-m-d', (int) $booking['arrival'] - 2 * 86400)) . '">'
                . '<i class="fa-light fa-fw fa-calendar-days"></i> ' . $e($text('MR_PLANNING', 'Planning')) . '</a> '
                . '<a class="btn btn-outline-secondary" href="module=booking&amp;view=list"><i class="fa-light fa-fw fa-arrow-left"></i> ' . $e($text('MR_BACK_TO_LIST', 'Bookings')) . '</a>';
            require SYSBASE . PMS_ADMIN_FOLDER . '/views/partials/content_header.php';
            ?>

            <?php if (!empty($isArchived)): ?>
                <div class="alert alert-secondary d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                    <div>
                        <i class="fa-light fa-fw fa-box-archive me-1" aria-hidden="true"></i>
                        <strong>This booking is archived</strong>
                        <?php if (!empty($opsData['archived_at'])): ?>
                            <span class="small text-muted ms-1">· <?php echo $e($formatTimestamp((int) $opsData['archived_at'])); ?><?php if (!empty($opsData['archived_by'])): ?> by <?php echo $e($opsData['archived_by']); ?><?php endif; ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($canEdit): ?>
                        <form method="post" action="" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                            <input type="hidden" name="do" value="unarchive">
                            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fa-light fa-fw fa-rotate-left"></i> Restore Booking</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($transferGroup) && is_array($transferGroup)): ?>
                <div class="card mr-bk-card mb-4 border-primary">
                    <div class="mr-bk-card__head">
                        <h2 class="mr-bk-card__title"><i class="fa-light fa-arrows-left-right text-primary" aria-hidden="true"></i> Linked Room Transfer Stay</h2>
                        <span class="badge bg-primary text-white">Group <?php echo $e($transferGroup['groupId']); ?> · <?php echo $e($transferGroup['orNumber']); ?></span>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-stretch gap-2 mb-3">
                            <?php foreach ($transferGroup['segments'] as $idx => $seg): ?>
                                <?php if ($idx > 0): ?>
                                    <div class="d-flex align-items-center text-muted px-1"><i class="fa-light fa-arrow-right"></i></div>
                                <?php endif; ?>
                                <a href="module=booking&amp;view=form&amp;id=<?php echo (int) $seg['id']; ?>" class="text-decoration-none p-2 px-3 rounded-3 border <?php echo !empty($seg['isCurrent']) ? 'border-primary bg-primary bg-opacity-10' : 'bg-light'; ?>" style="min-width:210px">
                                    <div class="d-flex justify-content-between align-items-center gap-2 small">
                                        <strong class="text-body"><?php echo $e($seg['reference']); ?></strong>
                                        <?php if (!empty($seg['isCurrent'])): ?><span class="badge bg-primary">Current</span><?php endif; ?>
                                    </div>
                                    <div class="small fw-semibold text-primary mt-1"><?php echo $e(implode(', ', $seg['roomLabels'])); ?></div>
                                    <div class="small text-muted"><?php echo $e($format->dayDate($seg['arrival'])); ?> → <?php echo $e($format->dayDate($seg['departure'])); ?> · <?php echo (int) $seg['nights']; ?> nt</div>
                                    <div class="small fw-semibold text-body mt-1"><?php echo $e($cents((int) $seg['totalCents'])); ?></div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <div class="row g-2 pt-2 border-top small align-items-center">
                            <div class="col-sm-3"><span class="text-muted">Combined Stay:</span> <strong><?php echo (int) $transferGroup['totalNights']; ?> night<?php echo (int) $transferGroup['totalNights'] === 1 ? '' : 's'; ?></strong></div>
                            <div class="col-sm-3"><span class="text-muted">Combined Total:</span> <strong><?php echo $e($cents((int) $transferGroup['finalTotalCents'])); ?></strong></div>
                            <div class="col-sm-3"><span class="text-muted">Total Paid:</span> <strong class="text-success"><?php echo $e($cents((int) $transferGroup['paidCents'])); ?></strong></div>
                            <div class="col-sm-3 text-sm-end"><span class="text-muted">Balance Due:</span> <strong class="<?php echo (int) $transferGroup['balanceCents'] > 0 ? 'text-danger' : 'text-success'; ?>"><?php echo $e($cents((int) $transferGroup['balanceCents'])); ?></strong></div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Quick-Glance KPI Strip for Receptionist / Manager -->
            <div class="mr-bk-kpi-strip">
                <div class="mr-bk-kpi">
                    <span class="mr-bk-kpi__icon"><i class="fa-light fa-calendar-plus" aria-hidden="true"></i></span>
                    <div>
                        <div class="mr-bk-kpi__label"><?php echo $e($text('MR_STAY', 'Stay')); ?></div>
                        <div class="mr-bk-kpi__value"><?php echo $e(sprintf((int) $booking['nights'] > 1 ? $text('MR_NIGHTS', '%d nights') : $text('MR_NIGHT', '%d night'), (int) $booking['nights'])); ?></div>
                        <div class="mr-bk-kpi__sub"><?php echo $e($format->dayDate($arrival)); ?> → <?php echo $e($format->dayDate($departure)); ?></div>
                    </div>
                </div>
                <div class="mr-bk-kpi">
                    <span class="mr-bk-kpi__icon"><i class="fa-light fa-user-group" aria-hidden="true"></i></span>
                    <div>
                        <div class="mr-bk-kpi__label"><?php echo $e($text('MR_GUESTS', 'Guests')); ?></div>
                        <div class="mr-bk-kpi__value"><?php echo $e($totalGuestsSummary); ?></div>
                        <div class="mr-bk-kpi__sub"><?php echo count($booking['rooms'] ?? []); ?> <?php echo count($booking['rooms'] ?? []) === 1 ? 'room' : 'rooms'; ?></div>
                    </div>
                </div>
                <div class="mr-bk-kpi mr-bk-kpi--paid">
                    <span class="mr-bk-kpi__icon"><i class="fa-light fa-circle-check" aria-hidden="true"></i></span>
                    <div>
                        <div class="mr-bk-kpi__label"><?php echo $e($text('MR_AMOUNT_PAID_LABEL', 'Paid')); ?></div>
                        <div class="mr-bk-kpi__value text-success"><?php echo $e($amount($booking['paid'])); ?></div>
                        <div class="mr-bk-kpi__sub"><?php echo $e($text('MR_TOTAL', 'Total')); ?>: <?php echo $e($amount($booking['total'])); ?></div>
                    </div>
                </div>
                <div class="mr-bk-kpi mr-bk-kpi--balance<?php echo $balanceCents <= 0 ? ' is-settled' : ''; ?>">
                    <span class="mr-bk-kpi__icon"><i class="fa-light <?php echo $balanceCents <= 0 ? 'fa-badge-check' : 'fa-wallet'; ?>" aria-hidden="true"></i></span>
                    <div>
                        <div class="mr-bk-kpi__label"><?php echo $e($text('MR_BALANCE', 'Balance Due')); ?></div>
                        <div class="mr-bk-kpi__value <?php echo $balanceCents <= 0 ? 'text-success' : 'text-warning'; ?>"><?php echo $e($cents($bookingBalance)); ?></div>
                        <div class="mr-bk-kpi__sub"><?php echo $balanceCents <= 0 ? 'Fully settled' : $paidPct . '% collected'; ?></div>
                    </div>
                </div>
            </div>

            <div class="row g-4 align-items-start">
                <!-- Main Column -->
                <div class="col-xl-8">
                    <!-- Stay & Charge Breakdown -->
                    <?php
                    $bkNights = max(1, (int) $booking['nights']);
                    $bkRooms = is_array($booking['rooms'] ?? null) ? $booking['rooms'] : [];
                    $bkServices = is_array($booking['services'] ?? null) ? $booking['services'] : [];
                    $bkActivities = is_array($booking['activities'] ?? null) ? $booking['activities'] : [];
                    $bkTaxes = is_array($booking['taxes'] ?? null) ? $booking['taxes'] : [];
                    $bkDiscount = (float) ($booking['discount_amount'] ?? 0);

                    $roomsSubtotal = 0.0;
                    foreach ($bkRooms as $rmTmp) {
                        $roomsSubtotal += (float) ($rmTmp['amount'] ?? 0);
                    }
                    $servicesSubtotal = 0.0;
                    foreach ($bkServices as $svTmp) {
                        $servicesSubtotal += (float) ($svTmp['amount'] ?? 0);
                    }
                    $activitiesSubtotal = 0.0;
                    foreach ($bkActivities as $acTmp) {
                        $activitiesSubtotal += (float) ($acTmp['amount'] ?? 0);
                    }
                    $includedTaxTotal = 0.0;
                    foreach ($bkTaxes as $txTmp) {
                        if ((int) ($txTmp['included'] ?? 0) === 1) {
                            $includedTaxTotal += (float) ($txTmp['amount'] ?? 0);
                        }
                    }

                    $bkFmtGuests = static function (int $adults, array $childAges = []): string {
                        $parts = [];
                        if ($adults > 0) {
                            $parts[] = $adults . ' ' . ($adults === 1 ? 'adult' : 'adults');
                        }
                        $childCount = count($childAges);
                        if ($childCount > 0) {
                            $parts[] = $childCount . ' ' . ($childCount === 1 ? 'child' : 'children');
                        }
                        return $parts !== [] ? implode(', ', $parts) : '—';
                    };
                    $bkServiceIcon = static function (string $title): string {
                        $t = strtolower($title);
                        if (strpos($t, 'clean') !== false || strpos($t, 'housekeep') !== false) return 'fa-broom';
                        if (strpos($t, 'breakfast') !== false || strpos($t, 'dinner') !== false || strpos($t, 'lunch') !== false || strpos($t, 'meal') !== false || strpos($t, 'food') !== false) return 'fa-utensils';
                        if (strpos($t, 'park') !== false || strpos($t, 'shuttle') !== false || strpos($t, 'transfer') !== false || strpos($t, 'car') !== false || strpos($t, 'airport') !== false) return 'fa-car';
                        if (strpos($t, 'pet') !== false || strpos($t, 'dog') !== false || strpos($t, 'cat') !== false) return 'fa-paw';
                        if (strpos($t, 'towel') !== false || strpos($t, 'linen') !== false || strpos($t, 'spa') !== false || strpos($t, 'massage') !== false) return 'fa-sparkles';
                        return 'fa-bell-concierge';
                    };
                    $bkCheckInTime = trim((string) ($bookingHotel['checkin_time'] ?? $bookingHotel['check_in'] ?? ''));
                    $bkCheckOutTime = trim((string) ($bookingHotel['checkout_time'] ?? $bookingHotel['check_out'] ?? ''));
                    ?>
                    <div class="card mr-bk-card mb-4">
                        <div class="mr-bk-card__head">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <h2 class="mr-bk-card__title"><i class="fa-light fa-hotel" aria-hidden="true"></i> <?php echo $e($bookingHotel['title']); ?></h2>
                                <span class="mr-bk-chip mr-bk-chip--neutral">Stay &amp; Billing Summary</span>
                            </div>
                            <?php if (!$imported): ?>
                                <span class="mr-bk-chip <?php echo $balanceCents <= 0 ? 'mr-bk-chip--ok' : 'mr-bk-chip--warn'; ?>">
                                    <i class="fa-light <?php echo $balanceCents <= 0 ? 'fa-circle-check' : 'fa-clock'; ?> me-1" aria-hidden="true"></i>
                                    <?php echo $balanceCents <= 0 ? 'Paid in full' : 'Balance due'; ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="mr-bk-stay-banner">
                            <div class="mr-bk-stay-dates">
                                <div class="mr-bk-date-chip">
                                    <span class="mr-bk-date-chip__icon" aria-hidden="true"><i class="fa-light fa-calendar-days"></i></span>
                                    <div>
                                        <small><?php echo $e($text('MR_ARRIVAL', 'Check-in')); ?></small>
                                        <strong><?php echo $e($format->dayDate($arrival)); ?> <?php echo (int) substr($arrival, 0, 4); ?></strong>
                                        <?php if ($bkCheckInTime !== ''): ?>
                                            <span class="mr-bk-date-chip__time">From <?php echo $e($formatClock($bkCheckInTime)); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span class="mr-bk-nights-connector">
                                    <i class="fa-light fa-arrow-right" aria-hidden="true"></i>
                                    <?php echo $e($bkNights . ' ' . ($bkNights === 1 ? 'night' : 'nights')); ?>
                                </span>
                                <div class="mr-bk-date-chip">
                                    <span class="mr-bk-date-chip__icon mr-bk-date-chip__icon--out" aria-hidden="true"><i class="fa-light fa-calendar-days"></i></span>
                                    <div>
                                        <small><?php echo $e($text('MR_DEPARTURE', 'Check-out')); ?></small>
                                        <strong><?php echo $e($format->dayDate($departure)); ?> <?php echo (int) substr($departure, 0, 4); ?></strong>
                                        <?php if ($bkCheckOutTime !== ''): ?>
                                            <span class="mr-bk-date-chip__time">Until <?php echo $e($formatClock($bkCheckOutTime)); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 1: Rooms & Accommodation -->
                        <div class="mr-bk-bill-sec">
                            <div class="mr-bk-bill-sec__head">
                                <span class="mr-bk-bill-sec__title">
                                    <i class="fa-light fa-bed" aria-hidden="true"></i>
                                    Room<?php echo count($bkRooms) === 1 ? '' : 's'; ?> &amp; Accommodation (<?php echo count($bkRooms); ?>)
                                </span>
                                <?php if (count($bkRooms) > 0): ?>
                                    <span class="mr-bk-bill-sec__sub">Subtotal: <?php echo $e($amount($roomsSubtotal)); ?></span>
                                <?php endif; ?>
                            </div>
                            <?php foreach ($bkRooms as $room):
                                $planTitle = (string) $room['rate_plan_title'];
                                $nonRefundLabel = (string) $text('MR_NON_REFUNDABLE', 'Non-refundable');
                                $isNonRefund = !(int) $room['refundable'];
                                $rmAmount = (float) ($room['amount'] ?? 0);
                                $perNight = $bkNights > 0 ? $rmAmount / $bkNights : $rmAmount;
                                $childAges = is_array($room['children_ages'] ?? null) ? $room['children_ages'] : [];
                                $guestText = ($imported && (int) $room['adults'] === 0) ? '—' : $bkFmtGuests((int) $room['adults'], $childAges);
                            ?>
                                <div class="mr-bk-line">
                                    <div class="mr-bk-line__left">
                                        <span class="mr-bk-line__icon mr-bk-line__icon--room" aria-hidden="true"><i class="fa-light fa-bed"></i></span>
                                        <div class="mr-bk-line__body">
                                            <div class="mr-bk-line__title">
                                                <span><?php echo $e($room['room_title']); ?></span>
                                                <?php if ($room['unit'] !== null && isset($bookingUnits[(int) $room['id_room']][(int) $room['unit']])): ?>
                                                    <span class="mr-bk-chip mr-bk-chip--unit">Unit <?php echo $e($bookingUnits[(int) $room['id_room']][(int) $room['unit']]); ?></span>
                                                <?php elseif ($room['unit'] === null): ?>
                                                    <span class="mr-bk-chip mr-bk-chip--warn"><?php echo $e($text('MR_TO_PLACE', 'To place')); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="mr-bk-line__meta">
                                                <span><i class="fa-light fa-users me-1" aria-hidden="true"></i><?php echo $e($guestText); ?></span>
                                                <span><i class="fa-light fa-shield-check me-1" aria-hidden="true"></i><?php echo $e($planTitle !== '' ? $planTitle : ($isNonRefund ? $nonRefundLabel : 'Standard rate')); ?></span>
                                                <?php if ($isNonRefund && $normalizeText($planTitle) !== $normalizeText($nonRefundLabel)): ?>
                                                    <span class="mr-bk-chip mr-bk-chip--neutral"><?php echo $e($nonRefundLabel); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mr-bk-line__amt">
                                        <strong><?php echo $e($amount($rmAmount)); ?></strong>
                                        <small><?php echo $e($amount($perNight)); ?> &times; <?php echo $bkNights; ?> night<?php echo $bkNights === 1 ? '' : 's'; ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Section 2: Add-ons & Services -->
                        <?php if ($bkServices !== []): ?>
                            <div class="mr-bk-bill-sec">
                                <div class="mr-bk-bill-sec__head">
                                    <span class="mr-bk-bill-sec__title">
                                        <i class="fa-light fa-bell-concierge" aria-hidden="true"></i>
                                        Add-ons &amp; Services (<?php echo count($bkServices); ?>)
                                    </span>
                                    <span class="mr-bk-bill-sec__sub">Subtotal: <?php echo $e($amount($servicesSubtotal)); ?></span>
                                </div>
                                <?php foreach ($bkServices as $service):
                                    $qty = max(1, (int) ($service['quantity'] ?? 1));
                                    $svAmt = (float) ($service['amount'] ?? 0);
                                    $unitAmt = $qty > 1 ? ($svAmt / $qty) : 0;
                                    $isMandatory = (int) ($service['mandatory'] ?? 0) === 1;
                                ?>
                                    <div class="mr-bk-line">
                                        <div class="mr-bk-line__left">
                                            <span class="mr-bk-line__icon" aria-hidden="true"><i class="fa-light <?php echo $bkServiceIcon((string) $service['title']); ?>"></i></span>
                                            <div class="mr-bk-line__body">
                                                <div class="mr-bk-line__title">
                                                    <span><?php echo $e($service['title']); ?></span>
                                                    <?php if ($isMandatory): ?>
                                                        <span class="mr-bk-chip mr-bk-chip--neutral"><?php echo $e($text('MR_SERVICE_MANDATORY', 'Mandatory')); ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($qty > 1): ?>
                                                        <span class="mr-bk-chip mr-bk-chip--unit">&times; <?php echo $qty; ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="mr-bk-line__meta">
                                                    <span><?php echo $isMandatory ? 'Required property fee' : 'Optional guest add-on'; ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mr-bk-line__amt">
                                            <strong><?php echo $e($amount($svAmt)); ?></strong>
                                            <?php if ($qty > 1): ?>
                                                <small><?php echo $e($amount($unitAmt)); ?> each</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Section 3: Activities -->
                        <?php if ($bkActivities !== []): ?>
                            <div class="mr-bk-bill-sec">
                                <div class="mr-bk-bill-sec__head">
                                    <span class="mr-bk-bill-sec__title">
                                        <i class="fa-light fa-person-hiking" aria-hidden="true"></i>
                                        Activities (<?php echo count($bkActivities); ?>)
                                    </span>
                                    <span class="mr-bk-bill-sec__sub">Subtotal: <?php echo $e($amount($activitiesSubtotal)); ?></span>
                                </div>
                                <?php foreach ($bkActivities as $activity):
                                    $acChildAges = (int) $activity['children'] > 0 ? array_fill(0, (int) $activity['children'], 0) : [];
                                ?>
                                    <div class="mr-bk-line">
                                        <div class="mr-bk-line__left">
                                            <span class="mr-bk-line__icon" aria-hidden="true"><i class="fa-light fa-person-hiking"></i></span>
                                            <div class="mr-bk-line__body">
                                                <div class="mr-bk-line__title"><?php echo $e($activity['title']); ?></div>
                                                <div class="mr-bk-line__meta">
                                                    <span><i class="fa-light fa-calendar-days me-1" aria-hidden="true"></i><?php echo $e(date('M j, Y', (int) $activity['date']) . ' · ' . $formatClock((string) $activity['time'])); ?></span>
                                                    <span><i class="fa-light fa-users me-1" aria-hidden="true"></i><?php echo $e($bkFmtGuests((int) $activity['adults'], $acChildAges)); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mr-bk-line__amt">
                                            <strong><?php echo $e($amount($activity['amount'])); ?></strong>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Section 4: Discounts & Taxes -->
                        <?php if ($bkDiscount > 0 || $bkTaxes !== []): ?>
                            <div class="mr-bk-bill-sec">
                                <div class="mr-bk-bill-sec__head">
                                    <span class="mr-bk-bill-sec__title">
                                        <i class="fa-light fa-receipt" aria-hidden="true"></i>
                                        Taxes, Fees &amp; Adjustments
                                    </span>
                                </div>
                                <?php if ($bkDiscount > 0): ?>
                                    <div class="mr-bk-line">
                                        <div class="mr-bk-line__left">
                                            <span class="mr-bk-line__icon mr-bk-line__icon--discount" aria-hidden="true"><i class="fa-light fa-ticket"></i></span>
                                            <div class="mr-bk-line__body">
                                                <div class="mr-bk-line__title text-success">
                                                    <?php echo $e((string) $booking['coupon_code'] !== '' ? sprintf($text('MR_DISCOUNT', 'Promo code %s'), $booking['coupon_code']) : $text('MR_DISCOUNT_LABEL', 'Discount')); ?>
                                                </div>
                                                <div class="mr-bk-line__meta">Applied discount</div>
                                            </div>
                                        </div>
                                        <div class="mr-bk-line__amt">
                                            <strong class="text-success">&minus; <?php echo $e($amount($bkDiscount)); ?></strong>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php foreach ($bkTaxes as $tax):
                                    $isIncluded = (int) ($tax['included'] ?? 0) === 1;
                                ?>
                                    <div class="mr-bk-line">
                                        <div class="mr-bk-line__left">
                                            <span class="mr-bk-line__icon mr-bk-line__icon--tax" aria-hidden="true"><i class="fa-light fa-circle-info"></i></span>
                                            <div class="mr-bk-line__body">
                                                <div class="mr-bk-line__title" style="font-weight:600;">
                                                    <span><?php echo $e($tax['name']); ?></span>
                                                    <span class="mr-bk-chip mr-bk-chip--neutral"><?php echo $isIncluded ? $e($text('MR_INCLUDED', 'Included')) : 'Added'; ?></span>
                                                </div>
                                                <div class="mr-bk-line__meta">
                                                    <?php echo $isIncluded ? 'Already included in room &amp; service rates' : 'Added on top of subtotal'; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mr-bk-line__amt">
                                            <strong class="<?php echo $isIncluded ? 'text-muted' : ''; ?>" style="font-weight:700;"><?php echo $e($amount($tax['amount'])); ?></strong>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Grand Total & Settlement Summary -->
                        <div class="mr-bk-total-panel">
                            <div class="mr-bk-total-main">
                                <div>
                                    <div class="mr-bk-total-main__lbl"><?php echo $e($text('MR_TOTAL', 'Total Amount')); ?></div>
                                    <div class="mr-bk-total-main__hint">
                                        <?php if ($includedTaxTotal > 0): ?>
                                            Includes <?php echo $e($amount($includedTaxTotal)); ?> in included taxes
                                        <?php else: ?>
                                            All applicable charges for <?php echo $bkNights; ?> night<?php echo $bkNights === 1 ? '' : 's'; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="mr-bk-total-main__val"><?php echo $e($amount($booking['total'])); ?></div>
                            </div>

                            <?php if (!$imported): ?>
                                <div class="mr-bk-settle-grid">
                                    <div class="mr-bk-settle-box mr-bk-settle-box--paid">
                                        <small><i class="fa-light fa-circle-check text-success" aria-hidden="true"></i> <?php echo $e($text('MR_AMOUNT_PAID_LABEL', 'Amount paid')); ?></small>
                                        <strong class="text-success"><?php echo $paidFloat > 0 ? '&minus; ' . $e($amount($booking['paid'])) : $e($amount(0)); ?></strong>
                                    </div>
                                    <div class="mr-bk-settle-box <?php echo $balanceCents > 0 ? 'mr-bk-settle-box--due' : 'mr-bk-settle-box--paid'; ?>">
                                        <small><i class="fa-light <?php echo $balanceCents > 0 ? 'fa-clock text-warning' : 'fa-circle-check text-success'; ?>" aria-hidden="true"></i> <?php echo $e($text('MR_BALANCE', 'Balance due')); ?></small>
                                        <strong class="<?php echo $balanceCents > 0 ? 'text-warning' : 'text-success'; ?>"><?php echo $e($cents($bookingBalance)); ?><?php echo $balanceCents <= 0 ? ' · Settled' : ''; ?></strong>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Payments Card -->
                    <div class="card mr-bk-card mb-4">
                        <div class="mr-bk-card__head">
                            <div class="d-flex align-items-center gap-2">
                                <h2 class="mr-bk-card__title"><i class="fa-light fa-credit-card" aria-hidden="true"></i> <?php echo $e($text('MR_PAYMENTS', 'Payments')); ?></h2>
                                <?php if (!$imported): ?>
                                    <span class="badge rounded-pill bg-<?php echo $payBadgeTone; ?>"><?php echo $e($payBadgeLabel); ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if (!$imported): ?>
                                <div class="d-flex align-items-center gap-2 small text-muted">
                                    <span><?php echo $e($text('MR_CHOSEN_METHOD_SHORT', 'Method:')); ?></span>
                                    <?php if ($isXendit((string) $booking['payment_method'])): ?>
                                        <img src="<?php echo HtmlUtils::url($xenditLogoUrl); ?>" alt="Xendit" class="mr-bk-xendit-logo">
                                    <?php else: ?>
                                        <strong class="text-body"><?php echo $e($methodLabel((string) $booking['payment_method'])); ?></strong>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <div class="mr-bk-pay-metrics">
                                <div class="mr-bk-pay-metric">
                                    <small><?php echo $e($text('MR_PREPAYMENT_ASKED', 'Amount asked')); ?></small>
                                    <strong><?php echo $e($amount($booking['due_now'])); ?></strong>
                                </div>
                                <div class="mr-bk-pay-metric mr-bk-pay-metric--paid">
                                    <small><?php echo $e($text('MR_AMOUNT_PAID_LABEL', 'Paid')); ?></small>
                                    <strong class="text-success"><?php echo $e($amount($booking['paid'])); ?></strong>
                                </div>
                                <div class="mr-bk-pay-metric<?php echo $balanceCents > 0 ? ' mr-bk-pay-metric--due' : ' mr-bk-pay-metric--paid'; ?>">
                                    <small><?php echo $e($text('MR_BALANCE', 'Balance')); ?></small>
                                    <strong class="<?php echo $balanceCents > 0 ? 'text-warning' : 'text-success'; ?>"><?php echo $e($cents($bookingBalance)); ?></strong>
                                </div>
                            </div>

                            <?php if (!$imported && $totalFloat > 0): ?>
                                <div class="mr-bk-progress" role="progressbar" aria-valuenow="<?php echo $paidPct; ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Payment progress">
                                    <div class="mr-bk-progress__bar" style="width: <?php echo $paidPct; ?>%;"></div>
                                </div>
                            <?php endif; ?>

                            <?php if ($status === BookingStatus::AWAITING_PAYMENT): ?>
                                <div class="alert alert-info small py-2 mb-3">
                                    <i class="fa-light fa-fw fa-hourglass-half" aria-hidden="true"></i>
                                    <?php echo $e(sprintf($text('MR_AWAITING_AMOUNT', 'Awaiting a prepayment of %s.'), $cents($bookingDue))); ?>
                                    <?php if ($deadline !== ''): ?> <?php echo $e(sprintf($text('MR_HELD_UNTIL', 'Rooms held until %s, then released.'), $deadline)); ?><?php endif; ?>
                                    <?php if (($booking['reminded_at'] ?? null) !== null): ?>
                                        <br><i class="fa-light fa-fw fa-envelope" aria-hidden="true"></i> <?php echo $e(sprintf($text('MR_REMINDER_SENT', 'Payment reminder sent on %s.'), $formatTimestamp((int) $booking['reminded_at']))); ?>
                                    <?php endif; ?>
                                </div>
                            <?php elseif ($status === BookingStatus::CANCELLED && $paidFloat > 0): ?>
                                <div class="alert alert-danger small py-2 mb-3" role="alert">
                                    <i class="fa-light fa-fw fa-triangle-exclamation" aria-hidden="true"></i>
                                    <?php echo $e(sprintf($text('MR_LATE_PAYMENT_CANCELLED_ALERT', 'Payment of %s was received on a cancelled booking. Check room availability to rebook the guest or process a manual refund/payout.'), $amount($booking['paid']))); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($bookingPayments !== []): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm mr-bk-table align-middle mb-3">
                                        <thead>
                                            <tr>
                                                <th><?php echo $e($text('MR_DATE', 'Date')); ?></th>
                                                <th><?php echo $e($text('MR_PAYMENT_METHOD', 'Method')); ?></th>
                                                <th><?php echo $e($text('MR_PAYMENT_REFERENCE', 'Reference')); ?></th>
                                                <th><?php echo $e($text('MR_STATUS', 'Status')); ?></th>
                                                <th class="text-end"><?php echo $e($text('MR_AMOUNT', 'Amount')); ?></th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($bookingPayments as $payment):
                                                $reference = trim(implode(' · ', array_filter([(string) $payment['transaction_ref'], (string) $payment['note']])));
                                                $displayRef = $reference !== '' ? $reference : (string) $payment['provider_ref']; ?>
                                                <tr class="<?php echo $payment['status'] === PaymentRepository::PAID ? '' : 'text-muted'; ?>">
                                                    <td class="text-nowrap small"><?php echo $e($formatTimestamp((int) ($payment['paid_date'] ?: $payment['add_date']))); ?></td>
                                                    <td>
                                                        <?php if ($isXendit((string) $payment['method'])): ?>
                                                            <img src="<?php echo HtmlUtils::url($xenditLogoUrl); ?>" alt="Xendit" class="mr-bk-xendit-logo me-1">
                                                            <span class="small text-muted d-block"><?php echo $e($methodLabel((string) $payment['method'])); ?></span>
                                                        <?php else: ?>
                                                            <?php echo $e($methodLabel((string) $payment['method'])); ?>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-break">
                                                        <?php if ($displayRef !== ''): ?>
                                                            <span class="mr-bk-ref"><?php echo $e($displayRef); ?></span>
                                                        <?php else: ?>
                                                            <span class="text-muted small">—</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><span class="badge rounded-pill bg-<?php echo $e($paymentTones[$payment['status']] ?? 'secondary'); ?>"><?php echo $e($text('MR_PAYMENT_STATUS_' . strtoupper((string) $payment['status']), (string) $payment['status'])); ?></span></td>
                                                    <td class="text-end text-nowrap fw-semibold">
                                                        <?php echo $e($amount($payment['amount'])); ?>
                                                        <?php if (trim((string) ($payment['charged_currency'] ?? '')) !== ''): ?>
                                                            <div class="small text-muted fw-normal"><?php echo $e(sprintf($text('MR_PAYMENT_CHARGED', 'Charged: %s'), number_format((float) $payment['charged_amount'], 2, '.', ' ') . ' ' . $payment['charged_currency'])); ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-end">
                                                        <?php if ($canEdit && $payment['provider_ref'] === null): ?>
                                                            <form method="post" action="" class="d-inline" data-gogo-confirm="<?php echo $e($text('MR_CONFIRM_PAYMENT_DELETE', 'Delete this payment?')); ?>">
                                                                <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                                                <input type="hidden" name="do" value="delete_payment">
                                                                <input type="hidden" name="payment" value="<?php echo (int) $payment['id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="<?php echo $e($text('MR_DELETE', 'Delete')); ?>"><i class="fa-light fa-trash-can"></i></button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>

                            <?php if ($canEdit && $status !== BookingStatus::CANCELLED): ?>
                                <details class="mr-record-payment"<?php echo $status === BookingStatus::AWAITING_PAYMENT && !PaymentMethod::isOnline((string) $booking['payment_method']) ? ' open' : ''; ?>>
                                    <summary class="btn btn-sm btn-primary"><i class="fa-light fa-plus"></i> <?php echo $e($text('MR_RECORD_PAYMENT', 'Record a payment')); ?></summary>
                                    <div class="mr-bk-record-box">
                                        <form method="post" action="" class="row g-2 align-items-end">
                                            <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                            <input type="hidden" name="do" value="record_payment">
                                            <div class="col-sm-3">
                                                <label class="form-label small fw-semibold" for="mr-pay-amount"><?php echo $e($text('MR_AMOUNT', 'Amount')); ?></label>
                                                <input class="form-control" type="text" inputmode="decimal" name="amount" id="mr-pay-amount" required value="<?php echo $e(number_format(($bookingDue > 0 ? $bookingDue : $bookingBalance) / 100, 2, '.', '')); ?>">
                                            </div>
                                            <div class="col-sm-3">
                                                <label class="form-label small fw-semibold" for="mr-pay-method"><?php echo $e($text('MR_PAYMENT_METHOD', 'Method')); ?></label>
                                                <select class="form-select" name="method" id="mr-pay-method">
                                                    <?php foreach (PaymentMethod::RECORDED as $method): ?>
                                                        <option value="<?php echo $e($method); ?>"<?php echo $method === $booking['payment_method'] ? ' selected' : ''; ?>><?php echo $e($methodLabel($method)); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-sm-3">
                                                <label class="form-label small fw-semibold" for="mr-pay-date"><?php echo $e($text('MR_DATE', 'Date')); ?></label>
                                                <input class="form-control" type="date" name="date" id="mr-pay-date" required value="<?php echo $e(date('Y-m-d')); ?>">
                                            </div>
                                            <div class="col-sm-3">
                                                <label class="form-label small fw-semibold" for="mr-pay-note"><?php echo $e($text('MR_PAYMENT_NOTE', 'Reference or note')); ?></label>
                                                <input class="form-control" type="text" name="note" id="mr-pay-note" maxlength="250" placeholder="OR #, ref...">
                                            </div>
                                            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="notify" value="1" id="mr-pay-notify"<?php echo $status === BookingStatus::AWAITING_PAYMENT ? ' checked' : ''; ?>>
                                                    <label class="form-check-label small" for="mr-pay-notify"><?php echo $e($text('MR_NOTIFY_CONFIRMATION', 'Send the confirmation to the guest when the booking is confirmed')); ?></label>
                                                </div>
                                                <button type="submit" class="btn btn-success"><i class="fa-light fa-check"></i> <?php echo $e($text('MR_SAVE_PAYMENT', 'Save the payment')); ?></button>
                                            </div>
                                        </form>
                                    </div>
                                </details>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (trim((string) $booking['comments']) !== ''): ?>
                        <div class="card mr-bk-card mb-4">
                            <div class="mr-bk-card__head">
                                <h2 class="mr-bk-card__title"><i class="fa-light fa-comment-dots" aria-hidden="true"></i> <?php echo $e($text('MR_COMMENTS', 'Special requests')); ?></h2>
                            </div>
                            <div class="card-body">
                                <p class="mb-0"><?php echo nl2br($e($booking['comments']), false); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!$imported && trim((string) ($booking['notes'] ?? '')) !== ''): ?>
                        <div class="card mr-bk-card mb-4 border-warning">
                            <div class="mr-bk-card__head">
                                <h2 class="mr-bk-card__title"><i class="fa-light fa-lock text-warning" aria-hidden="true"></i> <?php echo $e($text('MR_NOTES', 'Notes of the hotel')); ?></h2>
                            </div>
                            <div class="card-body">
                                <p class="mb-0"><?php echo nl2br($e($booking['notes']), false); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Incidental Folio Charges & PH SC/PWD Discount -->
                    <?php if (!$imported):
                        $folioCharges = $folioData['charges'] ?? [];
                        $scPwd = $folioData['scPwd'] ?? null;
                        $scEnabled = is_array($scPwd) && !empty($scPwd['enabled']);
                        ?>
                        <div class="card mr-bk-card mb-4">
                            <div class="mr-bk-card__head">
                                <h2 class="mr-bk-card__title"><i class="fa-light fa-receipt" aria-hidden="true"></i> Incidental Folio Charges</h2>
                                <?php if (!empty($folioData['orNumber'])): ?>
                                    <span class="mr-bk-ref"><?php echo $e($folioData['orNumber']); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <?php if ($folioCharges !== []): ?>
                                    <div class="table-responsive mb-3">
                                        <table class="table table-sm mr-bk-table align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Item</th>
                                                    <th>Category</th>
                                                    <th class="text-end">Qty</th>
                                                    <th class="text-end">Amount</th>
                                                    <th></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($folioCharges as $chg): ?>
                                                    <tr>
                                                        <td class="fw-semibold"><?php echo $e($chg['title']); ?></td>
                                                        <td><span class="badge bg-light text-dark border"><?php echo $e(PmsOperationsService::FOLIO_CATEGORIES[$chg['category']] ?? $chg['category']); ?></span></td>
                                                        <td class="text-end"><?php echo (int) ($chg['qty'] ?? 1); ?></td>
                                                        <td class="text-end fw-semibold text-nowrap"><?php echo $e($cents((int) ($chg['amount_cents'] ?? 0))); ?></td>
                                                        <td class="text-end">
                                                            <?php if ($canEdit): ?>
                                                                <form method="post" action="module=booking&amp;view=folio" class="d-inline" data-gogo-confirm="Remove this folio charge?">
                                                                    <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                                                    <input type="hidden" name="booking_id" value="<?php echo (int) $booking['id']; ?>">
                                                                    <input type="hidden" name="ops_action" value="remove_charge">
                                                                    <input type="hidden" name="charge_id" value="<?php echo $e($chg['id']); ?>">
                                                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Remove"><i class="fa-light fa-trash-can"></i></button>
                                                                </form>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="small text-muted mb-3">No extra room charges yet (mini-bar, restaurant, late check-out, laundry, etc.).</p>
                                <?php endif; ?>

                                <?php if ($canEdit): ?>
                                    <form method="post" action="module=booking&amp;view=folio" class="row g-2 align-items-end mb-3">
                                        <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                        <input type="hidden" name="booking_id" value="<?php echo (int) $booking['id']; ?>">
                                        <input type="hidden" name="ops_action" value="add_charge">
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold mb-1">Description</label>
                                            <input type="text" name="title" class="form-control form-control-sm" placeholder="e.g. Late check-out 2hrs" required maxlength="140">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold mb-1">Category</label>
                                            <select name="category" class="form-select form-select-sm">
                                                <?php foreach (PmsOperationsService::FOLIO_CATEGORIES as $ck => $cl): ?>
                                                    <option value="<?php echo $e($ck); ?>"><?php echo $e($cl); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small fw-semibold mb-1">Unit Price</label>
                                            <input type="number" step="0.01" min="1" name="amount" class="form-control form-control-sm" placeholder="0.00" required>
                                        </div>
                                        <div class="col-3 col-md-1">
                                            <label class="form-label small fw-semibold mb-1">Qty</label>
                                            <input type="number" min="1" max="99" name="qty" class="form-control form-control-sm" value="1">
                                        </div>
                                        <div class="col-3 col-md-2 d-grid">
                                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa-light fa-plus me-1"></i>Add</button>
                                        </div>
                                    </form>
                                <?php endif; ?>

                                <div class="pt-3 border-top">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <div class="small fw-bold"><i class="fa-light fa-id-card me-1 text-primary"></i>PH Senior Citizen / PWD Discount (RA 9994 / 10754)</div>
                                        <?php if ($scEnabled): ?>
                                            <span class="badge bg-success">Applied · −<?php echo $e($cents((int) ($folioData['scPwdDiscountCents'] ?? 0))); ?> (VAT-Exempt)</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($canEdit): ?>
                                        <form method="post" action="module=booking&amp;view=folio" class="row g-2 align-items-end">
                                            <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                            <input type="hidden" name="booking_id" value="<?php echo (int) $booking['id']; ?>">
                                            <input type="hidden" name="ops_action" value="sc_pwd">
                                            <div class="col-sm-3">
                                                <select name="type" class="form-select form-select-sm">
                                                    <option value="senior"<?php echo ($scPwd['type'] ?? 'senior') === 'senior' ? ' selected' : ''; ?>>Senior Citizen</option>
                                                    <option value="pwd"<?php echo ($scPwd['type'] ?? '') === 'pwd' ? ' selected' : ''; ?>>PWD</option>
                                                </select>
                                            </div>
                                            <div class="col-sm-3">
                                                <input type="text" name="id_number" class="form-control form-control-sm" placeholder="OSCA / PWD ID #" value="<?php echo $e($scPwd['id_number'] ?? ''); ?>">
                                            </div>
                                            <div class="col-sm-3">
                                                <input type="text" name="guest_name" class="form-control form-control-sm" placeholder="Holder Name" value="<?php echo $e($scPwd['guest_name'] ?? $guestFullName); ?>">
                                            </div>
                                            <div class="col-sm-3 d-flex gap-1">
                                                <button type="submit" name="enabled" value="1" class="btn btn-sm btn-outline-success flex-fill">Apply 20%</button>
                                                <?php if ($scEnabled): ?>
                                                    <button type="submit" name="enabled" value="0" class="btn btn-sm btn-outline-secondary">Remove</button>
                                                <?php endif; ?>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-2 border-top small">
                                    <span class="text-muted">Adjusted Folio Total (Rooms + Incidentals<?php echo $scEnabled ? ' − SC/PWD' : ''; ?>):</span>
                                    <strong class="fs-6"><?php echo $e($cents((int) ($folioData['finalTotalCents'] ?? $balanceCents))); ?></strong>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Right Sidebar -->
                <div class="col-xl-4">
                    <?php if ($canEdit && !$imported && $status !== BookingStatus::CANCELLED): ?>
                        <div class="card mr-bk-card mb-4">
                            <div class="mr-bk-card__head">
                                <h2 class="mr-bk-card__title"><i class="fa-light fa-key" aria-hidden="true"></i> Front Desk Lifecycle</h2>
                            </div>
                            <div class="card-body">
                                <?php if ($dirtyAssignedUnits !== [] && $stayStage === PmsOperationsService::STAGE_EXPECTED): ?>
                                    <div class="alert alert-warning small py-2 mb-2">
                                        <i class="fa-light fa-triangle-exclamation me-1"></i>
                                        Room housekeeping warning: <?php echo $e(implode(', ', $dirtyAssignedUnits)); ?>.
                                    </div>
                                <?php endif; ?>
                                <form method="post" action="module=booking&amp;view=folio" class="d-grid gap-2">
                                    <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                    <input type="hidden" name="booking_id" value="<?php echo (int) $booking['id']; ?>">
                                    <input type="hidden" name="ops_action" value="stage">
                                    <?php if ($stayStage !== PmsOperationsService::STAGE_CHECKED_IN && $stayStage !== PmsOperationsService::STAGE_CHECKED_OUT): ?>
                                        <button type="submit" name="stage" value="<?php echo PmsOperationsService::STAGE_CHECKED_IN; ?>" class="btn btn-success"><i class="fa-light fa-door-open me-1"></i>Check In Guest</button>
                                    <?php endif; ?>
                                    <?php if ($stayStage === PmsOperationsService::STAGE_CHECKED_IN): ?>
                                        <button type="submit" name="stage" value="<?php echo PmsOperationsService::STAGE_CHECKED_OUT; ?>" class="btn btn-primary" data-gogo-confirm="Check out this guest? Assigned room units will automatically be marked Dirty for Housekeeping."><i class="fa-light fa-door-closed me-1"></i>Check Out Guest</button>
                                    <?php endif; ?>
                                    <?php if ($stayStage === PmsOperationsService::STAGE_EXPECTED): ?>
                                        <button type="submit" name="stage" value="<?php echo PmsOperationsService::STAGE_NO_SHOW; ?>" class="btn btn-outline-danger btn-sm" data-gogo-confirm="Mark this booking as No-Show?"><i class="fa-light fa-user-minus me-1"></i>Mark No-Show</button>
                                    <?php endif; ?>
                                    <?php if (in_array($stayStage, [PmsOperationsService::STAGE_CHECKED_OUT, PmsOperationsService::STAGE_NO_SHOW], true)): ?>
                                        <button type="submit" name="stage" value="<?php echo PmsOperationsService::STAGE_EXPECTED; ?>" class="btn btn-outline-secondary btn-sm"><i class="fa-light fa-rotate-left me-1"></i>Reset to Expected</button>
                                    <?php endif; ?>
                                </form>
                                <?php if (!empty($opsData['checked_in_at'])): ?>
                                    <div class="small text-muted mt-2">Checked in: <?php echo $e(date('M j, Y · g:i A', (int) $opsData['checked_in_at'])); ?> <?php echo !empty($opsData['checked_in_by']) ? '(' . $e($opsData['checked_in_by']) . ')' : ''; ?></div>
                                <?php endif; ?>
                                <?php if (!empty($opsData['checked_out_at'])): ?>
                                    <div class="small text-muted">Checked out: <?php echo $e(date('M j, Y · g:i A', (int) $opsData['checked_out_at'])); ?> <?php echo !empty($opsData['checked_out_by']) ? '(' . $e($opsData['checked_out_by']) . ')' : ''; ?></div>
                                <?php endif; ?>
                                <?php if (!empty($canExtendStay)): ?>
                                    <button type="button" class="btn btn-success btn-sm w-100 mt-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#mrExtendModal">
                                        <i class="fa-light fa-calendar-plus me-1"></i>Extend Stay
                                    </button>
                                <?php endif; ?>
                                <?php if (!empty($transferDates)): ?>
                                    <button type="button" class="btn btn-outline-warning btn-sm w-100 mt-2 text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#mrTransferModal">
                                        <i class="fa-light fa-arrows-left-right me-1"></i>Transfer Room (Mid-Stay)
                                    </button>
                                <?php endif; ?>
                                <a href="module=booking&amp;view=invoice&amp;id=<?php echo (int) $booking['id']; ?>" class="btn btn-outline-primary btn-sm w-100 mt-2"><i class="fa-light fa-print me-1"></i>Print <?php echo !empty($transferGroup) ? 'Combined ' : ''; ?>Official Receipt</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!$imported && (!empty($opsData['precheckin']) || $canEdit)):
                        $pre = is_array($opsData['precheckin'] ?? null) ? $opsData['precheckin'] : null;
                        ?>
                        <div class="card mr-bk-card mb-4">
                            <div class="mr-bk-card__head">
                                <h2 class="mr-bk-card__title"><i class="fa-light fa-id-card" aria-hidden="true"></i> Guest Registration Card</h2>
                                <?php if ($pre !== null): ?><span class="badge bg-success">Submitted</span><?php endif; ?>
                            </div>
                            <div class="card-body">
                                <?php if ($pre !== null): ?>
                                    <div class="small d-grid gap-1 mb-2">
                                        <div><strong>ID:</strong> <?php echo $e(($pre['id_type'] ?? '') . ' · ' . ($pre['id_number'] ?? '')); ?></div>
                                        <div><strong>ETA:</strong> <?php echo $e($pre['eta'] ?? '3:00 PM'); ?></div>
                                        <?php if (!empty($pre['vehicle_plate'])): ?><div><strong>Plate:</strong> <?php echo $e($pre['vehicle_plate']); ?></div><?php endif; ?>
                                        <?php if (!empty($pre['notes'])): ?><div><strong>Notes:</strong> <?php echo $e($pre['notes']); ?></div><?php endif; ?>
                                        <div class="text-muted">Signed: <?php echo $e($pre['signature_name'] ?? ''); ?> · <?php echo $e(date('M j · g:i A', (int) ($pre['submitted_at'] ?? time()))); ?></div>
                                    </div>
                                    <?php if (!empty($pre['id_front_url']) || !empty($pre['id_back_url'])): ?>
                                        <div class="row g-2 mb-2">
                                            <?php foreach (['id_front_url' => 'ID Front', 'id_back_url' => 'ID Back'] as $idKey => $idLabel):
                                                if (empty($pre[$idKey])) continue;
                                                $idUrl = (string) $pre[$idKey]; ?>
                                                <div class="col-6">
                                                    <a href="<?php echo HtmlUtils::url($idUrl); ?>" target="_blank" rel="noopener" class="d-block border rounded overflow-hidden text-decoration-none">
                                                        <img src="<?php echo HtmlUtils::url($idUrl); ?>" alt="<?php echo $e($idLabel); ?>" style="width:100%;height:78px;object-fit:cover;display:block">
                                                        <div class="small text-center py-1 text-muted bg-body-tertiary fw-semibold"><?php echo $e($idLabel); ?></div>
                                                    </a>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <p class="small text-muted mb-2">Guest has not submitted online pre-check-in yet.</p>
                                <?php endif; ?>
                                <?php if ($canEdit): ?>
                                    <details>
                                        <summary class="small fw-semibold text-primary" style="cursor:pointer"><?php echo $pre !== null ? 'Update registration' : 'Record at front desk'; ?></summary>
                                        <form method="post" action="module=booking&amp;view=folio" class="row g-2 mt-1">
                                            <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                            <input type="hidden" name="booking_id" value="<?php echo (int) $booking['id']; ?>">
                                            <input type="hidden" name="ops_action" value="precheckin">
                                            <input type="hidden" name="consent" value="1">
                                            <div class="col-6"><input type="text" name="id_type" class="form-control form-control-sm" placeholder="ID Type" value="<?php echo $e($pre['id_type'] ?? 'PhilSys / Passport'); ?>"></div>
                                            <div class="col-6"><input type="text" name="id_number" class="form-control form-control-sm" placeholder="ID Number" value="<?php echo $e($pre['id_number'] ?? ''); ?>"></div>
                                            <div class="col-6"><input type="text" name="eta" class="form-control form-control-sm" placeholder="ETA e.g. 3:00 PM" value="<?php echo $e($pre['eta'] ?? '3:00 PM'); ?>"></div>
                                            <div class="col-6"><input type="text" name="vehicle_plate" class="form-control form-control-sm" placeholder="Vehicle Plate" value="<?php echo $e($pre['vehicle_plate'] ?? ''); ?>"></div>
                                            <div class="col-12"><input type="text" name="signature_name" class="form-control form-control-sm" placeholder="Signed Name" value="<?php echo $e($pre['signature_name'] ?? $guestFullName); ?>"></div>
                                            <div class="col-12"><button type="submit" class="btn btn-sm btn-primary w-100">Save Card</button></div>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($nextStatuses !== [] || $canEdit): ?>
                        <div class="card mr-bk-card mb-4">
                            <div class="mr-bk-card__head">
                                <h2 class="mr-bk-card__title"><i class="fa-light fa-bolt" aria-hidden="true"></i> <?php echo $e($text('MR_ACTIONS', 'Actions')); ?></h2>
                            </div>
                            <div class="card-body d-grid gap-2">
                                <?php if ($nextStatuses !== []): ?>
                                    <form method="post" action="" class="d-grid gap-2">
                                        <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                        <input type="hidden" name="do" value="status">
                                        <?php if ($status === BookingStatus::PENDING): ?>
                                            <button type="submit" name="status" value="<?php echo BookingStatus::CONFIRMED; ?>" class="btn btn-success"><i class="fa-light fa-fw fa-check"></i> <?php echo $e($text('MR_ACCEPT_REQUEST', 'Accept the request')); ?></button>
                                            <?php if ($awaited > 0): ?>
                                                <p class="small text-muted mb-0"><?php echo $e(sprintf($text('MR_ACCEPT_NOTE', 'The guest will then be asked to pay %s.'), $cents($awaited))); ?></p>
                                            <?php endif; ?>
                                        <?php elseif (in_array(BookingStatus::CONFIRMED, $nextStatuses, true)): ?>
                                            <button type="submit" name="status" value="<?php echo BookingStatus::CONFIRMED; ?>" class="btn btn-outline-success"><i class="fa-light fa-fw fa-check"></i> <?php echo $e($text('MR_CONFIRM_WITHOUT_PAYMENT', 'Confirm without waiting for the payment')); ?></button>
                                        <?php endif; ?>
                                        <?php if (in_array(BookingStatus::CANCELLED, $nextStatuses, true)): ?>
                                            <button type="submit" name="status" value="<?php echo BookingStatus::CANCELLED; ?>" class="btn btn-outline-danger" data-gogo-confirm="<?php echo $e($text('MR_CONFIRM_CANCEL', 'Cancel this booking? Its rooms will be for sale again.')); ?>"><i class="fa-light fa-fw fa-ban"></i> <?php echo $e($status === BookingStatus::PENDING ? $text('MR_REFUSE_REQUEST', 'Refuse the request') : $text('MR_CANCEL_BOOKING', 'Cancel the booking')); ?></button>
                                        <?php endif; ?>
                                        <div class="mr-bk-notify-box mt-1">
                                            <div class="form-check mb-0">
                                                <input class="form-check-input" type="checkbox" name="notify" value="1" id="mr-notify" checked>
                                                <label class="form-check-label small" for="mr-notify"><?php echo $e($text('MR_NOTIFY_GUEST', 'Notify the guest by e-mail')); ?></label>
                                            </div>
                                        </div>
                                    </form>
                                <?php endif; ?>
                                <?php if ($canEdit): ?>
                                    <?php if ($nextStatuses !== []): ?><hr class="my-1"><?php endif; ?>
                                    <?php if (!empty($isArchived)): ?>
                                        <form method="post" action="" class="d-grid">
                                            <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                            <input type="hidden" name="do" value="unarchive">
                                            <button type="submit" class="btn btn-outline-primary"><i class="fa-light fa-fw fa-rotate-left"></i> Restore booking</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="" class="d-grid" data-gogo-confirm="<?php echo $e($status !== BookingStatus::CANCELLED && !$imported ? 'Archive this booking? It will be cancelled (freeing its room) and hidden from active lists.' : 'Archive this booking? It will be moved to the Archived tab.'); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                            <input type="hidden" name="do" value="archive">
                                            <button type="submit" class="btn btn-outline-secondary"><i class="fa-light fa-fw fa-box-archive"></i> Archive booking</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($imported): ?>
                        <div class="card mr-bk-card mb-4 border-info">
                            <div class="mr-bk-card__head">
                                <h2 class="mr-bk-card__title"><i class="fa-light fa-calendar" aria-hidden="true"></i> <?php echo $e(sprintf($text('MR_IMPORTED_FROM', 'Imported from %s'), $platformLabel)); ?></h2>
                            </div>
                            <div class="card-body">
                                <p class="small mb-2"><?php echo $e(sprintf($text('MR_IMPORTED_NOTICE', 'Its dates and its room follow the calendar of %s: change or cancel it on the platform, the next read brings the change here.'), $platformLabel)); ?></p>
                                <?php if ((string) ($bookingOrigin['summary'] ?? '') !== ''): ?>
                                    <p class="small text-muted mb-2">« <?php echo $e($bookingOrigin['summary']); ?> »</p>
                                <?php endif; ?>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php if ((string) ($bookingOrigin['link'] ?? '') !== ''): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="<?php echo $e($bookingOrigin['link']); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-light fa-arrow-up-right-from-square"></i> <?php echo $e(sprintf($text('MR_SEE_ON_PLATFORM', 'See it on %s'), $platformLabel)); ?></a>
                                    <?php endif; ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="module=hotel&amp;view=calendars&amp;hotel=<?php echo (int) $booking['id_hotel']; ?>#calendar-<?php echo (int) $bookingOrigin['id']; ?>"><i class="fa-light fa-sliders"></i> <?php echo $e($text('MR_HOTEL_CALENDARS', 'Calendars')); ?></a>
                                </div>
                                <?php if ($canEdit && $status !== BookingStatus::CANCELLED): ?>
                                    <form method="post" action="" class="mt-3" data-gogo-confirm="<?php echo $e($text('MR_ICAL_IGNORE_CONFIRM', 'The room will be for sale again on your site while the platform keeps this stay. Continue?')); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                        <input type="hidden" name="do" value="ignore">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-light fa-eye-slash"></i> <?php echo $e($text('MR_ICAL_IGNORE', 'Do not block these nights')); ?></button>
                                        <p class="small text-muted mt-1 mb-0"><?php echo $e($text('MR_ICAL_IGNORE_NOTICE', 'Only for nights blocked by mistake: a closing of Booking.com, one of your own bookings sent back by the platform.')); ?></p>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($canEdit && $status !== BookingStatus::CANCELLED): ?>
                            <div class="card mr-bk-card mb-4">
                                <div class="mr-bk-card__head">
                                    <h2 class="mr-bk-card__title"><i class="fa-light fa-user" aria-hidden="true"></i> <?php echo $e($text('MR_GUEST', 'Guest')); ?></h2>
                                </div>
                                <div class="card-body">
                                    <p class="small text-muted"><?php echo $e($text('MR_IMPORTED_GUEST_NOTICE', 'The platforms do not share the guest: add what you know, and the amount to collect at the hotel if the guest pays here.')); ?></p>
                                    <form method="post" action="" class="row g-2">
                                        <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                        <input type="hidden" name="do" value="guest">
                                        <?php foreach (['firstname' => ['MR_FIRSTNAME', 'First name', 'text', 100], 'lastname' => ['MR_LASTNAME', 'Last name', 'text', 100], 'phone' => ['MR_PHONE', 'Phone', 'tel', 50], 'email' => ['MR_EMAIL', 'E-mail', 'email', 190]] as $field => [$key, $fallback, $type, $limit]): ?>
                                            <div class="col-sm-6 col-xl-12 col-xxl-6">
                                                <label class="form-label small" for="mr-guest-<?php echo $field; ?>"><?php echo $e($text($key, $fallback)); ?></label>
                                                <input class="form-control form-control-sm" type="<?php echo $type; ?>" name="<?php echo $field; ?>" id="mr-guest-<?php echo $field; ?>" maxlength="<?php echo $limit; ?>" value="<?php echo $e($booking[$field] ?? ''); ?>">
                                            </div>
                                        <?php endforeach; ?>
                                        <div class="col-4">
                                            <label class="form-label small" for="mr-guest-adults"><?php echo $e($text('MR_ADULTS', 'Adults')); ?></label>
                                            <input class="form-control form-control-sm" type="number" min="0" max="50" name="adults" id="mr-guest-adults" value="<?php echo (int) $booking['adults'] > 0 ? (int) $booking['adults'] : ''; ?>">
                                        </div>
                                        <div class="col-4">
                                            <label class="form-label small" for="mr-guest-children"><?php echo $e($text('MR_CHILDREN', 'Children')); ?></label>
                                            <input class="form-control form-control-sm" type="number" min="0" max="20" name="children" id="mr-guest-children" value="<?php echo (int) $booking['children'] > 0 ? (int) $booking['children'] : ''; ?>">
                                        </div>
                                        <div class="col-4">
                                            <label class="form-label small" for="mr-guest-total"><?php echo $e($text('MR_TO_COLLECT_AMOUNT', 'To collect')); ?></label>
                                            <input class="form-control form-control-sm" type="text" inputmode="decimal" name="total" id="mr-guest-total" value="<?php echo (float) $booking['total'] > 0 ? $e(number_format((float) $booking['total'], 2, '.', '')) : ''; ?>">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small" for="mr-guest-notes"><i class="fa-light fa-lock" aria-hidden="true"></i> <?php echo $e($text('MR_NOTES', 'Notes of the hotel')); ?></label>
                                            <textarea class="form-control form-control-sm" name="notes" id="mr-guest-notes" rows="3" maxlength="2000"><?php echo $e($booking['notes'] ?? ''); ?></textarea>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-sm btn-success"><i class="fa-light fa-save"></i> <?php echo $e($text('SAVE', 'Save')); ?></button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if (!$imported || !$canEdit || $status === BookingStatus::CANCELLED): ?>
                        <div class="card mr-bk-card mb-4">
                            <div class="mr-bk-card__head">
                                <h2 class="mr-bk-card__title"><i class="fa-light fa-user" aria-hidden="true"></i> <?php echo $e($text('MR_GUEST', 'Guest')); ?></h2>
                                <?php $source = (string) ($booking['source'] ?? 'website'); ?>
                                <span class="badge bg-light text-dark border"><?php echo $e($text('MR_SOURCE_' . strtoupper($source), ucfirst($source))); ?></span>
                            </div>
                            <div class="card-body">
                                <div class="mr-bk-guest-head">
                                    <span class="mr-bk-avatar" aria-hidden="true"><?php echo $e($initials); ?></span>
                                    <div>
                                        <div class="fw-bold fs-6"><?php echo $e($guestFullName !== '' ? $guestFullName : 'Guest'); ?></div>
                                        <?php if ((string) $booking['company'] !== ''): ?>
                                            <div class="small text-muted"><i class="fa-light fa-building me-1" aria-hidden="true"></i><?php echo $e($booking['company']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <ul class="mr-bk-contact-list">
                                    <?php if (trim((string) $booking['email']) !== ''): ?>
                                        <li class="mr-bk-contact-item">
                                            <i class="fa-light fa-fw fa-envelope" aria-hidden="true"></i>
                                            <a href="mailto:<?php echo $e($booking['email']); ?>"><?php echo $e($booking['email']); ?></a>
                                        </li>
                                    <?php endif; ?>
                                    <?php if (trim((string) $booking['phone']) !== ''): ?>
                                        <li class="mr-bk-contact-item">
                                            <i class="fa-light fa-fw fa-phone" aria-hidden="true"></i>
                                            <a href="tel:<?php echo $e(preg_replace('/[^0-9+]/', '', (string) $booking['phone'])); ?>"><?php echo $e($booking['phone']); ?></a>
                                        </li>
                                    <?php endif; ?>
                                    <?php
                                    $address = array_filter([(string) $booking['address'], trim($booking['postcode'] . ' ' . $booking['city']), (string) $booking['country']]);
                                    if ($address !== []): ?>
                                        <li class="mr-bk-contact-item">
                                            <i class="fa-light fa-fw fa-location-dot" aria-hidden="true"></i>
                                            <span class="text-muted"><?php echo implode('<br>', array_map($e, $address)); ?></span>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<style>
.mr-ops-modal .modal-content {
    border-radius: 1rem;
    border: 1px solid var(--bs-border-color, rgba(148, 163, 184, .22));
    overflow: hidden;
    box-shadow: 0 24px 60px rgba(0, 0, 0, .35);
}
.mr-ops-modal .modal-header {
    padding: 1.15rem 1.5rem;
    border-bottom: 1px solid var(--bs-border-color, rgba(148, 163, 184, .18));
    gap: .85rem;
}
.mr-ops-modal .modal-body {
    padding: 1.25rem 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
}
.mr-ops-modal .modal-footer {
    padding: .95rem 1.5rem;
    border-top: 1px solid var(--bs-border-color, rgba(148, 163, 184, .18));
    background: var(--bs-tertiary-bg, rgba(148, 163, 184, .06));
}
.mr-ops-icon {
    width: 42px;
    height: 42px;
    border-radius: .75rem;
    display: grid;
    place-items: center;
    font-size: 1.1rem;
    flex: none;
}
.mr-ops-icon--green { background: rgba(16, 185, 129, .15); color: #10b981; }
.mr-ops-icon--amber { background: rgba(245, 158, 45, .18); color: #f59e2d; }
.mr-ops-stay-pill {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .4rem .6rem;
    font-size: .8rem;
    color: var(--bs-secondary-color, #94a3b8);
    margin-top: .15rem;
}
.mr-ops-ref {
    display: inline-block;
    padding: .1rem .45rem;
    border-radius: .35rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-weight: 700;
    font-size: .76rem;
    background: rgba(245, 158, 45, .15);
    color: #f59e2d;
}
.mr-ops-step {
    padding: 1rem 1.15rem;
    border-radius: .85rem;
    border: 1px solid var(--bs-border-color, rgba(148, 163, 184, .2));
    background: var(--bs-tertiary-bg, rgba(148, 163, 184, .05));
}
.mr-ops-step__head {
    display: flex;
    align-items: center;
    gap: .55rem;
    margin-bottom: .8rem;
}
.mr-ops-step__num {
    width: 22px;
    height: 22px;
    border-radius: 999px;
    background: #16243d;
    color: #f59e2d;
    font-size: .72rem;
    font-weight: 800;
    display: grid;
    place-items: center;
    flex: none;
}
.mr-ops-step__title {
    font-size: .8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: var(--bs-body-color);
    margin: 0;
}
.mr-ops-chips {
    display: flex;
    flex-wrap: wrap;
    gap: .4rem;
    margin-top: .6rem;
}
.mr-ops-chip {
    border: 1px solid var(--bs-border-color, rgba(148, 163, 184, .28));
    background: transparent;
    color: var(--bs-body-color);
    font-size: .75rem;
    font-weight: 600;
    padding: .24rem .62rem;
    border-radius: 999px;
    cursor: pointer;
    transition: all .15s ease;
}
.mr-ops-chip:hover,
.mr-ops-chip.is-active {
    background: #10b981;
    border-color: #10b981;
    color: #fff;
}
.mr-ops-status {
    display: flex;
    align-items: center;
    gap: .7rem;
    padding: .78rem .95rem;
    border-radius: .7rem;
    border: 1px solid var(--bs-border-color);
    font-size: .84rem;
    line-height: 1.35;
}
.mr-ops-status--ok {
    background: rgba(16, 185, 129, .12);
    border-color: rgba(16, 185, 129, .35);
    color: #10b981;
}
.mr-ops-status--warn {
    background: rgba(245, 158, 45, .13);
    border-color: rgba(245, 158, 45, .4);
    color: #f59e2d;
}
.mr-ops-status--err {
    background: rgba(239, 68, 68, .12);
    border-color: rgba(239, 68, 68, .35);
    color: #ef4444;
}
.mr-ops-split {
    display: grid;
    grid-template-columns: 1fr auto 1fr;
    align-items: center;
    gap: .65rem;
    padding: .75rem .95rem;
    border-radius: .7rem;
    background: var(--bs-body-bg);
    border: 1px solid var(--bs-border-color, rgba(148, 163, 184, .18));
    font-size: .8rem;
}
.mr-ops-split__seg small {
    display: block;
    font-size: .66rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: var(--bs-secondary-color, #94a3b8);
}
.mr-ops-split__seg strong {
    display: block;
    color: var(--bs-body-color);
    margin-top: .12rem;
}
.mr-ops-toggle {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: .7rem .95rem;
    border-radius: .65rem;
    border: 1px solid var(--bs-border-color, rgba(148, 163, 184, .2));
    background: var(--bs-body-bg);
}
.mr-ops-summary {
    border-radius: .85rem;
    padding: 1.05rem 1.25rem;
    background: linear-gradient(135deg, #16243d 0%, #1f3354 100%);
    color: #f8fafc;
    border: 1px solid rgba(245, 158, 45, .32);
}
.mr-ops-summary__grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: .85rem;
    align-items: center;
}
.mr-ops-summary__label {
    font-size: .68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: #94a3b8;
    margin-bottom: .18rem;
}
.mr-ops-summary__val {
    font-size: 1.08rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    color: #ffffff;
}
.mr-ops-summary__val--accent {
    font-size: 1.32rem;
    color: #f59e2d;
}
.mr-ops-delta {
    display: inline-block;
    font-size: .74rem;
    font-weight: 700;
    padding: .14rem .48rem;
    border-radius: 999px;
    margin-left: .25rem;
    vertical-align: middle;
}
.mr-ops-delta--up { background: rgba(245, 158, 45, .22); color: #fbbf24; }
.mr-ops-delta--down { background: rgba(16, 185, 129, .24); color: #34d399; }
.mr-ops-delta--zero { background: rgba(148, 163, 184, .2); color: #cbd5e1; }
.mr-ops-modal .form-label {
    font-size: .78rem;
    font-weight: 600;
    margin-bottom: .35rem;
    color: var(--bs-body-color);
}
.mr-ops-modal .gogo-sel-trigger {
    width: 100%;
    text-align: left;
}
.mr-ops-modal .input-group-text {
    background: var(--bs-body-bg);
    color: #f59e2d;
    border-color: var(--bs-border-color);
}
@media (max-width: 767.98px) {
    .mr-ops-summary__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .mr-ops-split { grid-template-columns: 1fr; text-align: left; }
}
</style>

<?php if ($canEdit && !$imported && $status !== BookingStatus::CANCELLED && !empty($canExtendStay)): ?>
<div class="modal fade mr-ops-modal" id="mrExtendModal" tabindex="-1" aria-labelledby="mrExtendModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="post" action="module=booking&amp;view=folio" class="modal-content" id="mrExtendForm">
            <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
            <input type="hidden" name="booking_id" value="<?php echo (int) $booking['id']; ?>">
            <input type="hidden" name="ops_action" value="extend_stay">
            <div class="modal-header">
                <div class="mr-ops-icon mr-ops-icon--green"><i class="fa-light fa-calendar-plus"></i></div>
                <div class="flex-fill">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title fw-bold mb-0" id="mrExtendModalLabel">Extend Stay</h5>
                        <span class="mr-ops-ref"><?php echo $e($booking['reference']); ?></span>
                    </div>
                    <div class="mr-ops-stay-pill">
                        <span><i class="fa-light fa-calendar me-1"></i><?php echo $e($format->dayDate($arrival)); ?> → <?php echo $e($format->dayDate($departure)); ?> (<?php echo (int) $booking['nights']; ?> nt)</span>
                        <?php if (!empty($booking['rooms'][0]['room_title'])): ?>
                            <span>•</span>
                            <span><i class="fa-light fa-bed me-1"></i><?php echo $e($booking['rooms'][0]['room_title']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mr-ops-step">
                    <div class="mr-ops-step__head">
                        <span class="mr-ops-step__num">1</span>
                        <h6 class="mr-ops-step__title">New Check-out Date &amp; Availability</h6>
                    </div>
                    <div class="row g-3 align-items-start">
                        <div class="col-md-5">
                            <label class="form-label" for="mr-ext-date">Extend Check-out Until</label>
                            <input type="date" name="new_departure" id="mr-ext-date" class="form-control" min="<?php echo $e($extendDefaultDate ?? ''); ?>" value="<?php echo $e($extendDefaultDate ?? ''); ?>" required>
                            <div class="mr-ops-chips" id="mr-ext-chips">
                                <button type="button" class="mr-ops-chip is-active" data-add-days="1">+1 night</button>
                                <button type="button" class="mr-ops-chip" data-add-days="2">+2 nights</button>
                                <button type="button" class="mr-ops-chip" data-add-days="3">+3 nights</button>
                                <button type="button" class="mr-ops-chip" data-add-days="7">+7 nights</button>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label">Current Room Status</label>
                            <div id="mr-ext-status" class="mr-ops-status">
                                <i class="fa-light fa-spinner fa-spin"></i>
                                <div>Checking room availability for the added night(s)…</div>
                            </div>
                            <div class="small text-muted mt-2">
                                If another guest already reserved this unit, PH Hotelier automatically creates a linked extension stay sharing the same Official Receipt (<code>OR-YYYY-NNNNN</code>).
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mr-ops-step">
                    <div class="mr-ops-step__head">
                        <span class="mr-ops-step__num">2</span>
                        <h6 class="mr-ops-step__title">Room Assignment</h6>
                    </div>
                    <div class="mr-ops-toggle">
                        <div>
                            <div class="fw-semibold small">Switch to a different room for the extra night(s)</div>
                            <div class="text-muted" style="font-size:.75rem">Creates a linked booking from <?php echo $e($format->dayDate($departure)); ?> onward sharing one OR#.</div>
                        </div>
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="switch_room" value="1" id="mr-ext-switch">
                        </div>
                    </div>
                    <div class="mt-3 d-none" id="mr-ext-room-wrap">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="mr-ext-room">Extension Room Type</label>
                                <select name="ext_room_id" id="mr-ext-room" class="form-select"></select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="mr-ext-unit">Room Unit</label>
                                <select name="ext_unit" id="mr-ext-unit" class="form-select">
                                    <option value="0">Auto-assign first free unit</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="mr-ext-plan">Rate Plan</label>
                                <select name="ext_rate_plan_id" id="mr-ext-plan" class="form-select">
                                    <option value="0">Standard rate</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mr-ops-step">
                    <div class="mr-ops-step__head">
                        <span class="mr-ops-step__num">3</span>
                        <h6 class="mr-ops-step__title">Optional Pricing &amp; Notes</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label" for="mr-ext-override">Custom Extra Rate Override</label>
                            <div class="input-group">
                                <span class="input-group-text fw-bold">₱</span>
                                <input type="number" step="0.01" min="0.01" name="ext_override_amount" id="mr-ext-override" class="form-control" placeholder="Auto-quoted rate">
                            </div>
                            <div class="form-text">Total added amount for the extra night(s) only.</div>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="mr-ext-reason">Reason / Front Desk Note</label>
                            <input type="text" name="ext_reason" id="mr-ext-reason" class="form-control" maxlength="250" placeholder="e.g. Guest extended flight, late return…">
                        </div>
                    </div>
                </div>

                <div class="mr-ops-summary" id="mr-ext-preview">
                    <div class="small text-light opacity-75">Choose a new check-out date to preview the extension charges.</div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <span class="small text-muted"><i class="fa-light fa-shield-check me-1"></i>Existing payments stay intact</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-semibold px-3" id="mr-ext-submit">
                        <i class="fa-light fa-calendar-plus me-1"></i>Confirm Stay Extension
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var modal = document.getElementById('mrExtendModal');
    if (!modal) return;
    var bookingId = <?php echo (int) $booking['id']; ?>;
    var csrfToken = <?php echo json_encode((string) $csrf_token); ?>;
    var baseDeparture = <?php echo json_encode($departure); ?>;
    var extendQuoteUrl = 'module=booking&view=folio';
    var dateEl = document.getElementById('mr-ext-date');
    var chipsWrap = document.getElementById('mr-ext-chips');
    var statusEl = document.getElementById('mr-ext-status');
    var switchEl = document.getElementById('mr-ext-switch');
    var roomWrap = document.getElementById('mr-ext-room-wrap');
    var roomEl = document.getElementById('mr-ext-room');
    var unitEl = document.getElementById('mr-ext-unit');
    var planEl = document.getElementById('mr-ext-plan');
    var overrideEl = document.getElementById('mr-ext-override');
    var previewEl = document.getElementById('mr-ext-preview');
    var submitEl = document.getElementById('mr-ext-submit');
    var roomsCache = [];
    var syncing = false;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
    }
    function syncSelect(el) {
        if (!el) return;
        syncing = true;
        el.dispatchEvent(new Event('change', { bubbles: false }));
        syncing = false;
    }
    function addDays(ymd, days) {
        var p = ymd.split('-');
        var d = new Date(Date.UTC(+p[0], +p[1] - 1, +p[2] + days));
        return d.toISOString().slice(0, 10);
    }
    function highlightChip() {
        if (!chipsWrap) return;
        chipsWrap.querySelectorAll('.mr-ops-chip').forEach(function (btn) {
            var target = addDays(baseDeparture, parseInt(btn.getAttribute('data-add-days'), 10));
            btn.classList.toggle('is-active', dateEl.value === target);
        });
    }
    function errText(data, fallback) {
        if (data && typeof data.error === 'string' && data.error) return data.error;
        if (data && data.error && typeof data.error.message === 'string' && data.error.message) return data.error.message;
        return fallback;
    }
    function populateUnitsAndPlans() {
        var rId = parseInt(roomEl.value || '0', 10);
        var rm = roomsCache.find(function (r) { return r.id === rId; });
        var prevUnit = unitEl.value;
        var prevPlan = planEl.value;
        unitEl.innerHTML = '<option value="0">Auto-assign first free unit</option>';
        planEl.innerHTML = '';
        if (rm) {
            rm.freeUnits.forEach(function (u) {
                var opt = document.createElement('option');
                opt.value = u.unit;
                opt.textContent = u.name + ' (Free)';
                if (String(u.unit) === prevUnit) opt.selected = true;
                unitEl.appendChild(opt);
            });
            if (rm.freeUnits.length === 0) {
                unitEl.innerHTML = '<option value="0">No free units — place manually</option>';
            }
            rm.plans.forEach(function (p) {
                var opt = document.createElement('option');
                opt.value = p.id;
                opt.textContent = p.title;
                if (String(p.id) === prevPlan) opt.selected = true;
                planEl.appendChild(opt);
            });
        }
        syncSelect(unitEl);
        syncSelect(planEl);
    }
    function syncRoomWrap() {
        roomWrap.classList.toggle('d-none', !switchEl.checked);
    }
    function loadQuote(repopulate) {
        highlightChip();
        var params = new URLSearchParams({
            csrf_token: csrfToken,
            ops_action: 'extend_quote',
            booking_id: bookingId,
            id: bookingId,
            departure: dateEl.value,
            switch: switchEl.checked ? '1' : '0',
            room: roomEl.value || '0',
            plan: planEl.value || '0',
            override: overrideEl.value || ''
        });
        previewEl.innerHTML = '<div class="small text-light opacity-75"><i class="fa-light fa-spinner fa-spin me-2"></i>Calculating extension quote…</div>';
        fetch(extendQuoteUrl, {
            method: 'POST',
            mode: 'same-origin',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: params.toString()
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.ok) {
                    var msg = errText(data, 'Could not compute quote.');
                    statusEl.className = 'mr-ops-status mr-ops-status--err';
                    statusEl.innerHTML = '<i class="fa-light fa-circle-xmark fs-5"></i><div>' + esc(msg) + '</div>';
                    previewEl.innerHTML = '<div class="small text-warning">' + esc(msg) + '</div>';
                    submitEl.disabled = true;
                    return;
                }
                submitEl.disabled = false;
                if (data.sameUnitFree) {
                    statusEl.className = 'mr-ops-status mr-ops-status--ok';
                    statusEl.innerHTML = '<i class="fa-light fa-circle-check fs-5"></i><div><strong>Current room unit is FREE</strong><br><span class="opacity-75">Extends in place by +' + data.addedNights + ' night' + (data.addedNights === 1 ? '' : 's') + '.</span></div>';
                    switchEl.disabled = false;
                } else {
                    statusEl.className = 'mr-ops-status mr-ops-status--warn';
                    statusEl.innerHTML = '<i class="fa-light fa-triangle-exclamation fs-5"></i><div><strong>Current unit is booked next</strong><br><span class="opacity-75">Choose a free extension room below (shared OR#).</span></div>';
                    switchEl.checked = true;
                    switchEl.disabled = true;
                }
                syncRoomWrap();
                if (repopulate || roomsCache.length === 0) {
                    var prevRoom = roomEl.value;
                    roomsCache = data.rooms || [];
                    roomEl.innerHTML = '';
                    roomsCache.forEach(function (rm) {
                        var opt = document.createElement('option');
                        opt.value = rm.id;
                        opt.textContent = rm.title + ' (' + rm.freeCount + ' free)';
                        if (String(rm.id) === prevRoom) opt.selected = true;
                        roomEl.appendChild(opt);
                    });
                    syncSelect(roomEl);
                    populateUnitsAndPlans();
                    if (switchEl.checked && prevRoom !== roomEl.value && roomEl.value) {
                        loadQuote(false);
                        return;
                    }
                }
                var f = data.formatted || {};
                var dCls = (data.deltaCents || 0) > 0 ? 'mr-ops-delta--up' : ((data.deltaCents || 0) < 0 ? 'mr-ops-delta--down' : 'mr-ops-delta--zero');
                previewEl.innerHTML =
                    '<div class="mr-ops-summary__grid">'
                    + '<div><div class="mr-ops-summary__label">Previous Total</div><div class="mr-ops-summary__val">' + esc(f.oldTotal || '—') + '</div></div>'
                    + '<div><div class="mr-ops-summary__label">Added Nights</div><div class="mr-ops-summary__val">+' + data.addedNights + ' nt <span style="font-size:.75rem;color:#94a3b8">(' + data.totalNights + ' total)</span></div></div>'
                    + '<div><div class="mr-ops-summary__label">Extra Charge</div><div class="mr-ops-summary__val"><span class="mr-ops-delta ' + dCls + '" style="margin-left:0;font-size:.86rem">' + esc(f.delta || '—') + '</span></div></div>'
                    + '<div class="text-md-end"><div class="mr-ops-summary__label">' + (data.switchMode ? 'Combined Total' : 'New Total') + '</div><div class="mr-ops-summary__val mr-ops-summary__val--accent">' + esc(f.newTotal || '—') + '</div></div>'
                    + '</div>';
            })
            .catch(function () {
                previewEl.innerHTML = '<div class="small text-warning">Failed to load extension quote.</div>';
            });
    }

    if (chipsWrap) {
        chipsWrap.addEventListener('click', function (e) {
            var btn = e.target.closest('.mr-ops-chip');
            if (!btn) return;
            var newDate = addDays(baseDeparture, parseInt(btn.getAttribute('data-add-days'), 10));
            dateEl.value = newDate;
            syncSelect(dateEl);
            loadQuote(true);
        });
    }
    document.getElementById('mrExtendForm').addEventListener('submit', function () {
        switchEl.disabled = false;
    });
    modal.addEventListener('shown.bs.modal', function () { loadQuote(true); });
    dateEl.addEventListener('change', function () { if (!syncing) loadQuote(true); });
    switchEl.addEventListener('change', function () { syncRoomWrap(); loadQuote(true); });
    roomEl.addEventListener('change', function () { if (syncing) return; populateUnitsAndPlans(); loadQuote(false); });
    planEl.addEventListener('change', function () { if (!syncing) loadQuote(false); });
    var timer = null;
    overrideEl.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () { loadQuote(false); }, 350);
    });
})();
</script>
<?php endif; ?>

<?php if ($canEdit && !$imported && $status !== BookingStatus::CANCELLED && !empty($transferDates)): ?>
<div class="modal fade mr-ops-modal" id="mrTransferModal" tabindex="-1" aria-labelledby="mrTransferModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="post" action="module=booking&amp;view=folio" class="modal-content" id="mrTransferForm">
            <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
            <input type="hidden" name="booking_id" value="<?php echo (int) $booking['id']; ?>">
            <input type="hidden" name="ops_action" value="transfer_room">
            <div class="modal-header">
                <div class="mr-ops-icon mr-ops-icon--amber"><i class="fa-light fa-arrows-left-right"></i></div>
                <div class="flex-fill">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title fw-bold mb-0" id="mrTransferModalLabel">Mid-Stay Room Transfer</h5>
                        <span class="mr-ops-ref"><?php echo $e($booking['reference']); ?></span>
                    </div>
                    <div class="mr-ops-stay-pill">
                        <span><i class="fa-light fa-calendar me-1"></i><?php echo $e($format->dayDate($arrival)); ?> → <?php echo $e($format->dayDate($departure)); ?> (<?php echo (int) $booking['nights']; ?> nt)</span>
                        <?php if (!empty($booking['rooms'][0]['room_title'])): ?>
                            <span>•</span>
                            <span><i class="fa-light fa-bed me-1"></i>From <?php echo $e($booking['rooms'][0]['room_title']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mr-ops-step">
                    <div class="mr-ops-step__head">
                        <span class="mr-ops-step__num">1</span>
                        <h6 class="mr-ops-step__title">Transfer Date &amp; Stay Split</h6>
                    </div>
                    <div class="row g-3 align-items-center">
                        <div class="col-md-4">
                            <label class="form-label" for="mr-tr-date">Move Guest On</label>
                            <select name="transfer_date" id="mr-tr-date" class="form-select" required>
                                <?php foreach ($transferDates as $td): ?>
                                    <option value="<?php echo $e($td); ?>"<?php echo $td === ($transferDefaultDate ?? '') ? ' selected' : ''; ?>><?php echo $e($format->dayDate($td) . ' ' . substr($td, 0, 4)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">How This Stay Will Split</label>
                            <div class="mr-ops-split" id="mr-tr-split">
                                <div class="mr-ops-split__seg">
                                    <small>Segment 1 · Current Room</small>
                                    <strong id="mr-tr-seg1-label"><?php echo $e($format->dayDate($arrival)); ?> → <?php echo $e($format->dayDate($transferDefaultDate ?? $departure)); ?></strong>
                                </div>
                                <i class="fa-light fa-arrow-right text-warning"></i>
                                <div class="mr-ops-split__seg">
                                    <small>Segment 2 · New Room</small>
                                    <strong id="mr-tr-seg2-label"><?php echo $e($format->dayDate($transferDefaultDate ?? $arrival)); ?> → <?php echo $e($format->dayDate($departure)); ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mr-ops-step">
                    <div class="mr-ops-step__head">
                        <span class="mr-ops-step__num">2</span>
                        <h6 class="mr-ops-step__title">Select New Room &amp; Rate Plan</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="mr-tr-room">New Room Type</label>
                            <select name="new_room_id" id="mr-tr-room" class="form-select" required>
                                <option value="">Loading rooms…</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="mr-tr-unit">Physical Room Unit</label>
                            <select name="new_unit" id="mr-tr-unit" class="form-select">
                                <option value="0">Auto-assign first free unit</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="mr-tr-plan">Rate Plan</label>
                            <select name="new_rate_plan_id" id="mr-tr-plan" class="form-select">
                                <option value="0">Standard rate</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="mr-ops-step">
                    <div class="mr-ops-step__head">
                        <span class="mr-ops-step__num">3</span>
                        <h6 class="mr-ops-step__title">Optional Pricing &amp; Housekeeping</h6>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label" for="mr-tr-override">Custom Rate Override</label>
                            <div class="input-group">
                                <span class="input-group-text fw-bold">₱</span>
                                <input type="number" step="0.01" min="0.01" name="override_amount" id="mr-tr-override" class="form-control" placeholder="Auto-quoted rate">
                            </div>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="mr-tr-reason">Reason / Transfer Note</label>
                            <input type="text" name="reason" id="mr-tr-reason" class="form-control" maxlength="250" placeholder="e.g. Guest requested suite upgrade, AC repair…">
                        </div>
                    </div>
                    <div class="mr-ops-toggle">
                        <div>
                            <div class="fw-semibold small"><i class="fa-light fa-broom text-warning me-1"></i>Mark vacated room unit as <strong>Dirty</strong></div>
                            <div class="text-muted" style="font-size:.75rem">Automatically notifies Housekeeping to clean the previous room.</div>
                        </div>
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="mark_old_dirty" value="1" id="mr-tr-dirty" checked>
                        </div>
                    </div>
                </div>

                <div class="mr-ops-summary" id="mr-tr-preview">
                    <div class="small text-light opacity-75">Select a transfer date and room type to preview the prorated billing.</div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <span class="small text-muted"><i class="fa-light fa-receipt me-1"></i>Shares one Official Receipt (<code>OR-YYYY-NNNNN</code>)</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-3" id="mr-tr-submit">
                        <i class="fa-light fa-arrows-left-right me-1"></i>Confirm Room Transfer
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var modal = document.getElementById('mrTransferModal');
    if (!modal) return;
    var bookingId = <?php echo (int) $booking['id']; ?>;
    var csrfToken = <?php echo json_encode((string) $csrf_token); ?>;
    var transferQuoteUrl = 'module=booking&view=folio';
    var dateEl = document.getElementById('mr-tr-date');
    var roomEl = document.getElementById('mr-tr-room');
    var unitEl = document.getElementById('mr-tr-unit');
    var planEl = document.getElementById('mr-tr-plan');
    var overrideEl = document.getElementById('mr-tr-override');
    var previewEl = document.getElementById('mr-tr-preview');
    var seg1Label = document.getElementById('mr-tr-seg1-label');
    var seg2Label = document.getElementById('mr-tr-seg2-label');
    var submitEl = document.getElementById('mr-tr-submit');
    var roomsCache = [];
    var syncing = false;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
    }
    function syncSelect(el) {
        if (!el) return;
        syncing = true;
        el.dispatchEvent(new Event('change', { bubbles: false }));
        syncing = false;
    }
    function shortDate(ymd) {
        try {
            var p = ymd.split('-');
            return new Date(Date.UTC(+p[0], +p[1] - 1, +p[2])).toLocaleDateString('en-US', { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' });
        } catch (e) {
            return ymd;
        }
    }
    function populateUnitsAndPlans() {
        var rId = parseInt(roomEl.value || '0', 10);
        var rm = roomsCache.find(function (r) { return r.id === rId; });
        var prevUnit = unitEl.value;
        var prevPlan = planEl.value;
        unitEl.innerHTML = '<option value="0">Auto-assign first free unit</option>';
        planEl.innerHTML = '';
        if (rm) {
            rm.freeUnits.forEach(function (u) {
                var opt = document.createElement('option');
                opt.value = u.unit;
                opt.textContent = u.name + ' (Free)';
                if (String(u.unit) === prevUnit) opt.selected = true;
                unitEl.appendChild(opt);
            });
            if (rm.freeUnits.length === 0) {
                unitEl.innerHTML = '<option value="0">No free units — place manually</option>';
            }
            rm.plans.forEach(function (p) {
                var opt = document.createElement('option');
                opt.value = p.id;
                opt.textContent = p.title;
                if (String(p.id) === prevPlan) opt.selected = true;
                planEl.appendChild(opt);
            });
        }
        syncSelect(unitEl);
        syncSelect(planEl);
    }
    function errText(data, fallback) {
        if (data && typeof data.error === 'string' && data.error) return data.error;
        if (data && data.error && typeof data.error.message === 'string' && data.error.message) return data.error.message;
        return fallback;
    }
    function loadQuote(repopulate) {
        var params = new URLSearchParams({
            csrf_token: csrfToken,
            ops_action: 'transfer_quote',
            booking_id: bookingId,
            id: bookingId,
            date: dateEl.value,
            room: roomEl.value || '0',
            plan: planEl.value || '0',
            override: overrideEl.value || ''
        });
        previewEl.innerHTML = '<div class="small text-light opacity-75"><i class="fa-light fa-spinner fa-spin me-2"></i>Calculating live transfer quote…</div>';
        fetch(transferQuoteUrl, {
            method: 'POST',
            mode: 'same-origin',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: params.toString()
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.ok) {
                    previewEl.innerHTML = '<div class="small text-warning">' + esc(errText(data, 'Could not compute transfer quote.')) + '</div>';
                    submitEl.disabled = true;
                    return;
                }
                submitEl.disabled = false;
                if (seg1Label && seg2Label) {
                    seg1Label.textContent = shortDate(data.arrival) + ' → ' + shortDate(data.transferDate) + ' (' + data.seg1Nights + ' nt)';
                    seg2Label.textContent = shortDate(data.transferDate) + ' → ' + shortDate(data.departure) + ' (' + data.seg2Nights + ' nt)';
                }
                if (repopulate || roomsCache.length === 0) {
                    var prevRoom = roomEl.value;
                    roomsCache = data.rooms || [];
                    roomEl.innerHTML = '';
                    roomsCache.forEach(function (rm) {
                        var opt = document.createElement('option');
                        opt.value = rm.id;
                        opt.textContent = rm.title + ' (' + rm.freeCount + ' free)';
                        if (String(rm.id) === prevRoom) opt.selected = true;
                        roomEl.appendChild(opt);
                    });
                    syncSelect(roomEl);
                    populateUnitsAndPlans();
                    if (prevRoom !== roomEl.value && roomEl.value) {
                        loadQuote(false);
                        return;
                    }
                }
                var f = data.formatted || {};
                var dCls = (data.deltaCents || 0) > 0 ? 'mr-ops-delta--up' : ((data.deltaCents || 0) < 0 ? 'mr-ops-delta--down' : 'mr-ops-delta--zero');
                previewEl.innerHTML =
                    '<div class="mr-ops-summary__grid">'
                    + '<div><div class="mr-ops-summary__label">Previous Total</div><div class="mr-ops-summary__val">' + esc(f.oldTotal || '—') + '</div></div>'
                    + '<div><div class="mr-ops-summary__label">Segment 1 (' + data.seg1Nights + ' nt)</div><div class="mr-ops-summary__val">' + esc(f.seg1Total || '—') + '</div></div>'
                    + '<div><div class="mr-ops-summary__label">Segment 2 (' + data.seg2Nights + ' nt)</div><div class="mr-ops-summary__val">' + esc(f.seg2Total || '—') + '</div></div>'
                    + '<div class="text-md-end"><div class="mr-ops-summary__label">New Combined</div><div class="mr-ops-summary__val mr-ops-summary__val--accent">' + esc(f.combinedTotal || '—') + ' <span class="mr-ops-delta ' + dCls + '">' + esc(f.delta || '—') + '</span></div></div>'
                    + '</div>';
            })
            .catch(function () {
                previewEl.innerHTML = '<div class="small text-warning">Failed to load transfer quote.</div>';
            });
    }

    modal.addEventListener('shown.bs.modal', function () { loadQuote(true); });
    dateEl.addEventListener('change', function () { if (!syncing) loadQuote(true); });
    roomEl.addEventListener('change', function () { if (syncing) return; populateUnitsAndPlans(); loadQuote(false); });
    planEl.addEventListener('change', function () { if (!syncing) loadQuote(false); });
    var timer = null;
    overrideEl.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () { loadQuote(false); }, 350);
    });
})();
</script>
<?php endif; ?>
