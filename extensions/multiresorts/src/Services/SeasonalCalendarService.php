<?php

namespace DevCarl\Extensions\Multiresorts\Services;

use DevCarl\Common\Services\OptionStore;
use DevCarl\Extensions\Multiresorts\Pricing\Stay;
use PDO;

/**
 * Computes discounted holiday/promo nights for guest-facing calendars (web
 * Flatpickr and mobile StayDatePickerSheet) so discounted dates highlight red.
 * Zero database migrations — reads pm_rate vs pm_room.price and optional labels
 * stored in pm_option scope "pms_season".
 */
final class SeasonalCalendarService
{
    public const SCOPE = 'pms_season';

    public static function saveMeta(PDO $db, int $rateId, float $percent, string $label): void
    {
        if ($rateId <= 0) {
            return;
        }
        (new OptionStore($db))->set(self::SCOPE, 'rate_' . $rateId, [
            'percent' => round($percent, 1),
            'label' => mb_substr(trim($label), 0, 80),
        ]);
    }

    /**
     * Map of YYYY-MM-DD => ['percent' => int, 'label' => string] for nights
     * where at least one published room rate is discounted below base price
     * (or explicitly tagged with a negative seasonal % adjustment).
     *
     * @return array<string,array{percent:int,label:string}>
     */
    public static function discountDays(PDO $db, int $hotelId, string $from, string $to): array
    {
        if ($hotelId <= 0 || !Stay::isDate($from) || !Stay::isDate($to) || $to < $from) {
            return [];
        }
        $fromTs = gmmktime(0, 0, 0, (int) substr($from, 5, 2), (int) substr($from, 8, 2), (int) substr($from, 0, 4));
        $toTs = gmmktime(0, 0, 0, (int) substr($to, 5, 2), (int) substr($to, 8, 2), (int) substr($to, 0, 4));

        $roomStmt = $db->prepare('SELECT id, price FROM pm_room WHERE id_hotel = :hotel AND checked = 1');
        $basePrices = [];
        if ($roomStmt !== false && $roomStmt->execute([':hotel' => $hotelId])) {
            foreach ($roomStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $basePrices[(int) $r['id']] = (float) ($r['price'] ?? 0);
            }
        }

        $stmt = $db->prepare(
            'SELECT id, id_room, start_date, end_date, price
             FROM pm_rate
             WHERE id_hotel = :hotel AND checked = 1 AND start_date <= :to_ts AND end_date >= :from_ts
             ORDER BY start_date ASC, id ASC'
        );
        if ($stmt === false || !$stmt->execute([':hotel' => $hotelId, ':from_ts' => $fromTs, ':to_ts' => $toTs])) {
            return [];
        }

        $store = new OptionStore($db);
        $metaAll = $store->all(self::SCOPE);
        $days = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $rateId = (int) $row['id'];
            $roomId = (int) $row['id_room'];
            $ratePrice = (float) ($row['price'] ?? 0);
            $meta = is_array($metaAll['rate_' . $rateId] ?? null) ? $metaAll['rate_' . $rateId] : [];
            $pct = isset($meta['percent']) ? (float) $meta['percent'] : 0.0;

            if ($pct >= 0) {
                $base = (float) ($basePrices[$roomId] ?? 0);
                if ($base > 0 && $ratePrice > 0 && $ratePrice < ($base - 0.01)) {
                    $pct = (($ratePrice / $base) - 1.0) * 100.0;
                } else {
                    continue;
                }
            }
            $pctInt = (int) round($pct);
            if ($pctInt >= 0) {
                continue;
            }

            $label = trim((string) ($meta['label'] ?? ''));
            if ($label === '') {
                $label = 'Holiday / Promo Discount (' . $pctInt . '%)';
            }

            $cur = max($from, gmdate('Y-m-d', (int) $row['start_date']));
            $end = min($to, gmdate('Y-m-d', (int) $row['end_date']));
            $guard = 0;
            while ($cur <= $end && $guard < 400) {
                if (!isset($days[$cur]) || $pctInt < $days[$cur]['percent']) {
                    $days[$cur] = ['percent' => $pctInt, 'label' => $label];
                }
                $cur = Stay::addDays($cur, 1);
                $guard++;
            }
        }

        ksort($days);
        return $days;
    }
}
