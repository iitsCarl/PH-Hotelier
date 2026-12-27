<?php

namespace DevCarl\Extensions\Multiresorts\Payments;

use DevCarl\Extensions\Multiresorts\Pricing\Stay;

/**
 * Payment deadlines, Xendit invoice durations, and over-the-counter (OTC)
 * check-in cutoffs.
 *
 * Ensures unpaid holds never spill past a stay's check-in time, keeps Xendit
 * invoices expiring slightly before the room hold releases (so an OTC code
 * cannot be paid after the room is put back on sale), and restricts Xendit
 * checkout to instant payment rails (GCash, Maya, QR Ph, cards, direct debit)
 * when check-in is within the OTC cutoff window.
 */
final class PaymentDeadline
{
    /** Fallback local check-in hour when a hotel has none configured. */
    public const DEFAULT_CHECK_IN_HOUR = 14;
    public const DEFAULT_CHECK_IN_MINUTE = 0;
    /** Minimum instant-payment hold for same-day bookings near or after check-in (30 min). */
    public const INSTANT_HOLD_SECONDS = 1800;
    /** Buffer so a Xendit invoice expires before the room hold releases (5 min). */
    public const INVOICE_BUFFER_SECONDS = 300;
    /** Minimum Xendit invoice duration in seconds (1 min). */
    public const MIN_INVOICE_SECONDS = 60;
    /** Maximum Xendit invoice duration in seconds (24 hours). */
    public const MAX_INVOICE_SECONDS = 86400;
    /** Default hours before check-in after which Xendit OTC retail channels are excluded. */
    public const DEFAULT_OTC_CUTOFF_HOURS = 24;

    /**
     * Unix timestamp of a stay's check-in date and time in the site timezone.
     */
    public static function checkInTimestamp(string $arrivalDate, string $checkInTime = '', ?string $timezone = null): ?int
    {
        if (!Stay::isDate($arrivalDate)) {
            return null;
        }
        [$hour, $minute] = self::parseTime($checkInTime);
        $tzName = $timezone ?? (defined('PMS_TIME_ZONE') && PMS_TIME_ZONE !== '' ? (string) PMS_TIME_ZONE : date_default_timezone_get());
        try {
            $zone = new \DateTimeZone($tzName);
        } catch (\Exception $exception) {
            $zone = new \DateTimeZone(date_default_timezone_get());
        }

        $dt = \DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            sprintf('%s %02d:%02d:00', $arrivalDate, $hour, $minute),
            $zone
        );

        return $dt instanceof \DateTimeImmutable ? $dt->getTimestamp() : null;
    }

    /**
     * Check-in timestamp computed from a pm_booking row (arrival stored as midnight UTC).
     *
     * @param array<string,mixed> $booking
     */
    public static function fromBooking(array $booking, string $checkInTime = '', ?string $timezone = null): ?int
    {
        $arrival = (int) ($booking['arrival'] ?? 0);
        if ($arrival <= 0) {
            return null;
        }

        return self::checkInTimestamp(gmdate('Y-m-d', $arrival), $checkInTime, $timezone);
    }

    /**
     * Payment deadline (expires_at) for a booking awaiting payment, clamped so
     * unpaid holds never extend past check-in time.
     *
     * For same-day bookings made within 30 minutes of check-in or after the
     * nominal check-in hour, caps the hold at 30 minutes so instant payments
     * (GCash, Maya, QR Ph, cards) can still complete without leaving a long hold.
     */
    public static function deadline(string $method, int $now, int $holdMinutes, int $paymentDays, ?int $checkInAt = null): ?int
    {
        if (PaymentMethod::isOnline($method)) {
            $raw = $now + max(30, $holdMinutes) * 60;
        } elseif (in_array($method, PaymentMethod::DEFERRED, true)) {
            if ($paymentDays <= 0) {
                return null;
            }
            $raw = $now + $paymentDays * 86400;
        } else {
            return null;
        }

        return self::clampToCheckIn($now, $raw, $checkInAt);
    }

    /**
     * Clamp a computed deadline against the stay's check-in timestamp.
     *
     * When check-in is more than 30 minutes away, the deadline never exceeds
     * check-in. When check-in is within 30 minutes or already passed (same-day
     * check-in), caps the deadline at 30 minutes from now.
     */
    public static function clampToCheckIn(int $now, ?int $rawDeadline, ?int $checkInAt): ?int
    {
        if ($rawDeadline === null || $checkInAt === null) {
            return $rawDeadline;
        }
        $instantCap = $now + self::INSTANT_HOLD_SECONDS;
        if ($checkInAt > $instantCap) {
            return min($rawDeadline, $checkInAt);
        }

        return min($rawDeadline, $instantCap);
    }

    /**
     * Hold timestamp when opening a payment page: ensures enough room-hold time
     * for the checkout page while never extending past check-in time.
     */
    public static function extendHoldForPayment(int $now, ?int $currentExpiresAt, int $pageMinutes, ?int $checkInAt = null): ?int
    {
        if ($currentExpiresAt === null) {
            return null;
        }
        $target = $now + max(10, $pageMinutes) * 60;
        $instantCap = $now + self::INSTANT_HOLD_SECONDS;
        if ($checkInAt !== null && $checkInAt > $instantCap) {
            $target = min($target, $checkInAt);
        }

        return max($currentExpiresAt, $target);
    }

    /**
     * Xendit invoice_duration (in seconds) synchronized to expire before the
     * booking's room hold releases.
     */
    public static function invoiceDuration(int $now, ?int $expiresAt, int $fallbackSeconds = self::INSTANT_HOLD_SECONDS): int
    {
        if ($expiresAt === null) {
            return max(self::MIN_INVOICE_SECONDS, min(self::MAX_INVOICE_SECONDS, $fallbackSeconds));
        }
        $remaining = $expiresAt - $now;
        if ($remaining <= self::MIN_INVOICE_SECONDS) {
            return self::MIN_INVOICE_SECONDS;
        }
        $buffered = $remaining > self::INVOICE_BUFFER_SECONDS + self::MIN_INVOICE_SECONDS
            ? $remaining - self::INVOICE_BUFFER_SECONDS
            : max(self::MIN_INVOICE_SECONDS, $remaining - 60);

        return max(self::MIN_INVOICE_SECONDS, min(self::MAX_INVOICE_SECONDS, $buffered));
    }

    /**
     * Whether over-the-counter (OTC) retail channels should remain available
     * on the Xendit invoice page for this stay.
     */
    public static function allowsOtc(int $now, ?int $checkInAt, int $otcCutoffHours, bool $allowOtc = true): bool
    {
        if (!$allowOtc) {
            return false;
        }
        if ($otcCutoffHours <= 0 || $checkInAt === null) {
            return true;
        }

        return ($checkInAt - $now) >= $otcCutoffHours * 3600;
    }

    /**
     * Parse hotel check-in time strings ("14:00", "14:00:00", "2:00 PM") into [hour, minute].
     *
     * @return array{0:int,1:int}
     */
    public static function parseTime(string $time): array
    {
        $time = trim($time);
        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?\s*([ap]m)?$/i', $time, $matches) === 1) {
            $hour = (int) $matches[1];
            $minute = (int) $matches[2];
            $meridiem = isset($matches[3]) ? strtolower($matches[3]) : '';
            if ($meridiem !== '') {
                if ($hour >= 1 && $hour <= 12 && $minute >= 0 && $minute <= 59) {
                    if ($meridiem === 'pm' && $hour < 12) {
                        $hour += 12;
                    } elseif ($meridiem === 'am' && $hour === 12) {
                        $hour = 0;
                    }
                    return [$hour, $minute];
                }
            } elseif ($hour >= 0 && $hour <= 23 && $minute >= 0 && $minute <= 59) {
                return [$hour, $minute];
            }
        }

        return [self::DEFAULT_CHECK_IN_HOUR, self::DEFAULT_CHECK_IN_MINUTE];
    }
}
