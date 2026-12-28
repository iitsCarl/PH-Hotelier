<?php

namespace DevCarl\Extensions\Multiresorts\Services;

use DevCarl\Common\Services\OptionStore;
use DevCarl\Extensions\Multiresorts\Booking\BookingStatus;
use DevCarl\Extensions\Multiresorts\Booking\RoomUnits;
use DevCarl\Extensions\Multiresorts\Pricing\Stay;

/**
 * Operational PMS suite (zero database migrations — persists stay lifecycle,
 * housekeeping unit states, guest pre-check-in, incidental folio charges,
 * PH SC/PWD discounts, and sequential Official Receipt numbers in pm_option).
 */
final class PmsOperationsService
{
    private const OPS_SCOPE = 'pms_ops';
    private const HK_SCOPE = 'pms_hk';
    private const SEQ_SCOPE = 'pms_seq';

    public const STAGE_EXPECTED = 'expected';
    public const STAGE_CHECKED_IN = 'checked_in';
    public const STAGE_CHECKED_OUT = 'checked_out';
    public const STAGE_NO_SHOW = 'no_show';

    public const HK_CLEAN = 'clean';
    public const HK_DIRTY = 'dirty';
    public const HK_INSPECTED = 'inspected';
    public const HK_OOO = 'out_of_order';

    public const HK_LABELS = [
        self::HK_CLEAN => 'Clean',
        self::HK_DIRTY => 'Dirty',
        self::HK_INSPECTED => 'Inspected',
        self::HK_OOO => 'Out of Order',
    ];

    public const HK_TASKS = [
        'linens' => 'Strip & replace bed linens',
        'bathroom' => 'Clean & sanitize bathroom',
        'amenities' => 'Restock towels & toiletries',
        'floors' => 'Vacuum / mop floors & dust',
        'fixtures' => 'Check AC, lights, TV & locks',
        'inspect' => 'Final supervisor inspection',
    ];

    public const FOLIO_CATEGORIES = [
        'minibar' => 'Mini-bar & Snacks',
        'restaurant' => 'Restaurant / Room Service',
        'late_checkout' => 'Late Check-out',
        'early_checkin' => 'Early Check-in',
        'laundry' => 'Laundry',
        'damage' => 'Damage / Lost Key',
        'deposit' => 'Security Deposit',
        'other' => 'Other Charge',
    ];

    private $db;
    private $store;

    public function __construct($db)
    {
        $this->db = $db;
        $this->store = new OptionStore($db);
    }

    public function getStayOps(int $bookingId): array
    {
        $default = [
            'stage' => self::STAGE_EXPECTED,
            'checked_in_at' => null,
            'checked_out_at' => null,
            'checked_in_by' => '',
            'checked_out_by' => '',
            'precheckin' => null,
            'sc_pwd' => null,
            'folio' => [],
            'or_number' => '',
            'archived_at' => null,
            'archived_by' => '',
            'archive_reason' => '',
        ];
        if ($bookingId <= 0) {
            return $default;
        }
        $saved = $this->store->get(self::OPS_SCOPE, 'stay_' . $bookingId, null);
        if (!is_array($saved)) {
            return $default;
        }
        return array_replace($default, $saved);
    }

    public function saveStayOps(int $bookingId, array $data): bool
    {
        if ($bookingId <= 0) {
            return false;
        }
        return $this->store->set(self::OPS_SCOPE, 'stay_' . $bookingId, $data);
    }

    public function isArchived(int $bookingId, ?array $ops = null): bool
    {
        $data = $ops ?? $this->getStayOps($bookingId);
        return !empty($data['archived_at']);
    }

    public function archiveBooking(int $bookingId, string $actor, string $reason = ''): bool
    {
        if ($bookingId <= 0) {
            return false;
        }
        $ops = $this->getStayOps($bookingId);
        $ops['archived_at'] = time();
        $ops['archived_by'] = mb_substr(trim($actor), 0, 100);
        $ops['archive_reason'] = mb_substr(trim($reason), 0, 250);
        return $this->saveStayOps($bookingId, $ops);
    }

    public function unarchiveBooking(int $bookingId): bool
    {
        if ($bookingId <= 0) {
            return false;
        }
        $ops = $this->getStayOps($bookingId);
        $ops['archived_at'] = null;
        $ops['archived_by'] = '';
        $ops['archive_reason'] = '';
        return $this->saveStayOps($bookingId, $ops);
    }

    public function setStage(array $booking, string $stage, string $actor): array
    {
        $valid = [self::STAGE_EXPECTED, self::STAGE_CHECKED_IN, self::STAGE_CHECKED_OUT, self::STAGE_NO_SHOW];
        if (!in_array($stage, $valid, true)) {
            return $this->getStayOps((int) $booking['id']);
        }
        $ops = $this->getStayOps((int) $booking['id']);
        $ops['stage'] = $stage;
        $now = time();
        if ($stage === self::STAGE_CHECKED_IN) {
            $ops['checked_in_at'] = $now;
            $ops['checked_in_by'] = $actor;
        } elseif ($stage === self::STAGE_CHECKED_OUT) {
            $ops['checked_out_at'] = $now;
            $ops['checked_out_by'] = $actor;
            // Automatically mark all assigned room units as Dirty on checkout!
            foreach ($booking['rooms'] ?? [] as $room) {
                $roomId = (int) ($room['id_room'] ?? 0);
                $unit = isset($room['unit']) ? (int) $room['unit'] : 0;
                if ($roomId > 0 && $unit > 0) {
                    $this->setHousekeeping($roomId, $unit, self::HK_DIRTY, '', 'Auto-marked dirty on checkout (' . ($booking['reference'] ?? '') . ')', $actor);
                }
            }
        }
        $this->saveStayOps((int) $booking['id'], $ops);
        return $ops;
    }

    public function addFolioCharge(int $bookingId, string $title, string $category, float $amount, int $qty, string $actor): array
    {
        $ops = $this->getStayOps($bookingId);
        $title = trim($title);
        if ($title === '' || $amount <= 0) {
            return $ops;
        }
        if (!isset(self::FOLIO_CATEGORIES[$category])) {
            $category = 'other';
        }
        $qty = max(1, min(99, $qty));
        $unitCents = (int) round($amount * 100);
        $ops['folio'][] = [
            'id' => bin2hex(random_bytes(4)),
            'title' => mb_substr($title, 0, 140),
            'category' => $category,
            'qty' => $qty,
            'unit_cents' => $unitCents,
            'amount_cents' => $unitCents * $qty,
            'added_by' => $actor,
            'added_at' => time(),
        ];
        $this->saveStayOps($bookingId, $ops);
        return $ops;
    }

    public function removeFolioCharge(int $bookingId, string $chargeId): array
    {
        $ops = $this->getStayOps($bookingId);
        $ops['folio'] = array_values(array_filter($ops['folio'] ?? [], static fn($c) => ($c['id'] ?? '') !== $chargeId));
        $this->saveStayOps($bookingId, $ops);
        return $ops;
    }

    public function saveScPwd(int $bookingId, bool $enabled, string $type, string $idNumber, string $guestName): array
    {
        $ops = $this->getStayOps($bookingId);
        if (!$enabled) {
            $ops['sc_pwd'] = null;
        } else {
            $ops['sc_pwd'] = [
                'enabled' => true,
                'type' => $type === 'pwd' ? 'pwd' : 'senior',
                'id_number' => mb_substr(trim($idNumber), 0, 60),
                'guest_name' => mb_substr(trim($guestName), 0, 120),
                'updated_at' => time(),
            ];
        }
        $this->saveStayOps($bookingId, $ops);
        return $ops;
    }

    public function savePreCheckIn(int $bookingId, array $data): array
    {
        $ops = $this->getStayOps($bookingId);
        $prev = is_array($ops['precheckin'] ?? null) ? $ops['precheckin'] : [];
        $ops['precheckin'] = [
            'id_type' => mb_substr(trim((string) ($data['id_type'] ?? 'Passport')), 0, 60),
            'id_number' => mb_substr(trim((string) ($data['id_number'] ?? '')), 0, 80),
            'eta' => mb_substr(trim((string) ($data['eta'] ?? '3:00 PM')), 0, 40),
            'vehicle_plate' => mb_substr(trim((string) ($data['vehicle_plate'] ?? '')), 0, 40),
            'notes' => mb_substr(trim((string) ($data['notes'] ?? '')), 0, 500),
            'signature_name' => mb_substr(trim((string) ($data['signature_name'] ?? '')), 0, 120),
            'consent' => !empty($data['consent']),
            'id_front_url' => array_key_exists('id_front_url', $data)
                ? (string) $data['id_front_url']
                : (string) ($prev['id_front_url'] ?? ''),
            'id_back_url' => array_key_exists('id_back_url', $data)
                ? (string) $data['id_back_url']
                : (string) ($prev['id_back_url'] ?? ''),
            'submitted_at' => time(),
        ];
        if (!empty($data['sc_pwd_type']) && !empty($data['sc_pwd_id'])) {
            $ops['sc_pwd'] = [
                'enabled' => true,
                'type' => $data['sc_pwd_type'] === 'pwd' ? 'pwd' : 'senior',
                'id_number' => mb_substr(trim((string) $data['sc_pwd_id']), 0, 60),
                'guest_name' => mb_substr(trim((string) ($data['signature_name'] ?? '')), 0, 120),
                'updated_at' => time(),
            ];
        }
        $this->saveStayOps($bookingId, $ops);
        return $ops;
    }

    public function ensureOrNumber(int $bookingId): string
    {
        $ops = $this->getStayOps($bookingId);
        if (!empty($ops['or_number'])) {
            return (string) $ops['or_number'];
        }
        $year = date('Y');
        $key = 'or_' . $year;
        $seq = (int) $this->store->get(self::SEQ_SCOPE, $key, 0) + 1;
        $this->store->set(self::SEQ_SCOPE, $key, $seq);
        $or = sprintf('OR-%s-%05d', $year, $seq);
        $ops['or_number'] = $or;
        $this->saveStayOps($bookingId, $ops);
        return $or;
    }

    /**
     * Computes full folio totals including incidental charges and PH RA 9994 / RA 10754
     * Senior Citizen / PWD 20% discount + 12% VAT exemption.
     */
    public function computeFolio(array $booking, ?array $ops = null): array
    {
        $ops = $ops ?? $this->getStayOps((int) ($booking['id'] ?? 0));
        $baseTotalCents = (int) round(((float) ($booking['total'] ?? 0)) * 100);
        $paidCents = (int) round(((float) ($booking['paid'] ?? 0)) * 100);

        $folioCents = 0;
        foreach ($ops['folio'] ?? [] as $item) {
            $folioCents += (int) ($item['amount_cents'] ?? 0);
        }

        $grossCents = $baseTotalCents + $folioCents;
        $vatExemptCents = 0;
        $scPwdDiscountCents = 0;
        $vatableSalesCents = (int) round($grossCents / 1.12);
        $vatAmountCents = $grossCents - $vatableSalesCents;

        $sc = $ops['sc_pwd'] ?? null;
        if (is_array($sc) && !empty($sc['enabled'])) {
            // PH RA 9994 / RA 10754: strip 12% VAT then apply 20% discount on net amount.
            $netOfVat = (int) round($grossCents / 1.12);
            $vatExemptCents = $netOfVat;
            $vatAmountCents = 0;
            $vatableSalesCents = 0;
            $scPwdDiscountCents = (int) round($netOfVat * 0.20);
            $finalTotalCents = $netOfVat - $scPwdDiscountCents;
        } else {
            $finalTotalCents = $grossCents;
        }

        return [
            'baseTotalCents' => $baseTotalCents,
            'folioCents' => $folioCents,
            'grossCents' => $grossCents,
            'vatableSalesCents' => $vatableSalesCents,
            'vatAmountCents' => $vatAmountCents,
            'vatExemptCents' => $vatExemptCents,
            'scPwdDiscountCents' => $scPwdDiscountCents,
            'scPwd' => $sc,
            'finalTotalCents' => $finalTotalCents,
            'paidCents' => $paidCents,
            'balanceCents' => max(0, $finalTotalCents - $paidCents),
            'charges' => $ops['folio'] ?? [],
            'orNumber' => (string) ($ops['or_number'] ?? ''),
        ];
    }

    public function getHousekeeping(int $roomId, int $unit): array
    {
        $default = [
            'status' => self::HK_CLEAN,
            'assignee' => '',
            'note' => '',
            'tasks' => [],
            'updated_at' => null,
            'updated_by' => '',
        ];
        $saved = $this->store->get(self::HK_SCOPE, 'unit_' . $roomId . '_' . $unit, null);
        if (!is_array($saved)) {
            return $default;
        }
        $merged = array_replace($default, $saved);
        $merged['tasks'] = array_values(array_intersect(
            array_map('strval', is_array($merged['tasks']) ? $merged['tasks'] : []),
            array_keys(self::HK_TASKS)
        ));
        return $merged;
    }

    public function setHousekeeping(int $roomId, int $unit, string $status, string $assignee, string $note, string $actor, ?array $tasks = null): array
    {
        if (!isset(self::HK_LABELS[$status])) {
            $status = self::HK_CLEAN;
        }
        if ($tasks === null) {
            $existing = $this->getHousekeeping($roomId, $unit);
            $cleanTasks = $existing['tasks'];
        } else {
            $cleanTasks = array_values(array_unique(array_intersect(
                array_map('strval', $tasks),
                array_keys(self::HK_TASKS)
            )));
        }
        $data = [
            'status' => $status,
            'assignee' => mb_substr(trim($assignee), 0, 80),
            'note' => mb_substr(trim($note), 0, 250),
            'tasks' => $cleanTasks,
            'updated_at' => time(),
            'updated_by' => $actor,
        ];
        $this->store->set(self::HK_SCOPE, 'unit_' . $roomId . '_' . $unit, $data);
        return $data;
    }

    /**
     * Today's Front-Desk lists: Arrivals, Departures, In-House, and Pending/Awaiting.
     */
    public function frontDeskSummary(array $hotelIds, ?string $date = null): array
    {
        $day = $date && Stay::isDate($date) ? $date : Stay::today();
        $dayStart = strtotime($day . ' 00:00:00 UTC');
        $dayEnd = $dayStart + 86399;

        $whereHotel = $hotelIds !== []
            ? ' AND b.id_hotel IN (' . implode(',', array_map('intval', $hotelIds)) . ')'
            : '';

        $lang = defined('PMS_DEFAULT_LANG') ? (int) PMS_DEFAULT_LANG : 2;
        $sql = "SELECT b.*, h.title AS hotel_title
                FROM pm_booking b
                LEFT JOIN pm_hotel h ON h.id = b.id_hotel AND h.lang = $lang
                WHERE b.status != '" . BookingStatus::CANCELLED . "' $whereHotel
                AND (
                    (b.arrival BETWEEN :s1 AND :e1)
                    OR (b.departure BETWEEN :s2 AND :e2)
                    OR (b.arrival < :s3 AND b.departure > :s4)
                    OR b.status IN ('pending', 'awaiting_payment')
                )
                ORDER BY b.arrival ASC, b.id DESC
                LIMIT 200";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':s1' => $dayStart, ':e1' => $dayEnd,
            ':s2' => $dayStart, ':e2' => $dayEnd,
            ':s3' => $dayStart, ':s4' => $dayStart,
        ]);
        $rows = $stmt ? $stmt->fetchAll(\PDO::FETCH_ASSOC) : [];

        $arrivals = [];
        $departures = [];
        $inHouse = [];
        $pending = [];

        foreach ($rows as $row) {
            $ops = $this->getStayOps((int) $row['id']);
            if ($this->isArchived((int) $row['id'], $ops)) {
                continue;
            }
            $row['ops'] = $ops;
            $arrDate = gmdate('Y-m-d', (int) $row['arrival']);
            $depDate = gmdate('Y-m-d', (int) $row['departure']);
            $stage = (string) $ops['stage'];

            if (in_array($row['status'], [BookingStatus::PENDING, BookingStatus::AWAITING_PAYMENT], true)) {
                $pending[] = $row;
            }
            if ($stage === self::STAGE_CHECKED_IN) {
                $inHouse[] = $row;
                if ($depDate === $day) {
                    $departures[] = $row;
                }
            } elseif ($arrDate === $day && $stage !== self::STAGE_CHECKED_OUT) {
                $arrivals[] = $row;
            } elseif ($depDate === $day && $stage === self::STAGE_EXPECTED) {
                $departures[] = $row;
            } elseif ($arrDate < $day && $depDate > $day && $stage === self::STAGE_EXPECTED) {
                $inHouse[] = $row;
            }
        }

        // Count cash collections today (for Shift / Night Audit quick card).
        $cashStmt = $this->db->prepare("SELECT COALESCE(SUM(amount), 0) FROM pm_booking_payment WHERE status = 'paid' AND method = 'cash' AND COALESCE(paid_date, add_date) BETWEEN :s AND :e");
        $cashToday = ($cashStmt && $cashStmt->execute([':s' => strtotime($day . ' 00:00:00'), ':e' => strtotime($day . ' 23:59:59')]))
            ? (float) $cashStmt->fetchColumn()
            : 0.0;

        return [
            'date' => $day,
            'arrivals' => $arrivals,
            'departures' => $departures,
            'inHouse' => $inHouse,
            'pending' => $pending,
            'cashToday' => $cashToday,
        ];
    }

    /**
     * Revenue, Occupancy, ADR, RevPAR, Collections by Method, and Booking Sources.
     */
    public function reports(array $hotelIds, string $from, string $to): array
    {
        $from = Stay::isDate($from) ? $from : Stay::addDays(Stay::today(), -29);
        $to = Stay::isDate($to) ? $to : Stay::today();
        if ($to < $from) {
            $to = $from;
        }
        $days = max(1, Stay::daysBetween($from, $to) + 1);
        $fromTs = strtotime($from . ' 00:00:00 UTC');
        $toTs = strtotime($to . ' 23:59:59 UTC');
        $whereHotel = $hotelIds !== []
            ? ' AND id_hotel IN (' . implode(',', array_map('intval', $hotelIds)) . ')'
            : '';

        // Total inventory (available room nights) in the default site language.
        $lang = defined('PMS_DEFAULT_LANG') ? (int) PMS_DEFAULT_LANG : 2;
        $stockSql = "SELECT COALESCE(SUM(stock), 0) FROM pm_room WHERE lang = $lang AND checked = 1" . $whereHotel;
        $stock = (int) ($this->db->query($stockSql)?->fetchColumn() ?: 0);
        $availableRoomNights = max(1, $stock * $days);

        // Bookings overlapping period.
        $bStmt = $this->db->prepare("SELECT id, status, source, nights, total, paid, arrival, departure FROM pm_booking WHERE arrival <= :to AND departure > :from $whereHotel");
        $bStmt->execute([':from' => $fromTs, ':to' => $toTs]);
        $bookings = $bStmt ? $bStmt->fetchAll(\PDO::FETCH_ASSOC) : [];

        $roomNightsSold = 0;
        $revenue = 0.0;
        $outstanding = 0.0;
        $cancelledCount = 0;
        $activeCount = 0;
        $sources = [];

        foreach ($bookings as $b) {
            if ($this->isArchived((int) $b['id'])) {
                continue;
            }
            $src = (string) ($b['source'] ?: 'website');
            if ($b['status'] === BookingStatus::CANCELLED) {
                $cancelledCount++;
                continue;
            }
            $activeCount++;
            $sources[$src] = ($sources[$src] ?? 0) + 1;
            $revenue += (float) $b['total'];
            $outstanding += max(0.0, (float) $b['total'] - (float) $b['paid']);

            $overlapStart = max($fromTs, (int) $b['arrival']);
            $overlapEnd = min($toTs + 1, (int) $b['departure']);
            $overlapNights = max(0, (int) round(($overlapEnd - $overlapStart) / 86400));
            $roomNightsSold += $overlapNights;
        }

        // Collections by payment method.
        $pStmt = $this->db->prepare("SELECT p.method, COALESCE(SUM(p.amount), 0) AS total, COUNT(*) AS cnt
            FROM pm_booking_payment p
            INNER JOIN pm_booking b ON b.id = p.id_booking
            WHERE p.status = 'paid' AND COALESCE(p.paid_date, p.add_date) BETWEEN :from AND :to
            " . ($hotelIds !== [] ? ' AND b.id_hotel IN (' . implode(',', array_map('intval', $hotelIds)) . ')' : '') . '
            GROUP BY p.method ORDER BY total DESC');
        $pStmt->execute([':from' => strtotime($from . ' 00:00:00'), ':to' => strtotime($to . ' 23:59:59')]);
        $paymentsByMethod = $pStmt ? $pStmt->fetchAll(\PDO::FETCH_ASSOC) : [];

        $collected = 0.0;
        foreach ($paymentsByMethod as $pm) {
            $collected += (float) $pm['total'];
        }

        $occupancy = $stock > 0 ? round(min(100, ($roomNightsSold / $availableRoomNights) * 100), 1) : 0.0;
        $adr = $roomNightsSold > 0 ? round($revenue / $roomNightsSold, 2) : 0.0;
        $revpar = $stock > 0 ? round($revenue / $availableRoomNights, 2) : 0.0;
        $totalCount = $activeCount + $cancelledCount;
        $cancellationRate = $totalCount > 0 ? round(($cancelledCount / $totalCount) * 100, 1) : 0.0;

        arsort($sources);

        return [
            'from' => $from,
            'to' => $to,
            'days' => $days,
            'roomCount' => $stock,
            'availableRoomNights' => $availableRoomNights,
            'roomNightsSold' => $roomNightsSold,
            'occupancyPct' => $occupancy,
            'adr' => $adr,
            'revpar' => $revpar,
            'revenue' => round($revenue, 2),
            'collected' => round($collected, 2),
            'outstanding' => round($outstanding, 2),
            'activeBookings' => $activeCount,
            'cancelledBookings' => $cancelledCount,
            'cancellationRate' => $cancellationRate,
            'paymentsByMethod' => $paymentsByMethod,
            'sources' => $sources,
        ];
    }

    /**
     * All physical room units across accessible hotels for the Housekeeping Board.
     */
    public function housekeepingUnits(array $hotelIds): array
    {
        $lang = defined('PMS_DEFAULT_LANG') ? (int) PMS_DEFAULT_LANG : 2;
        $whereHotel = $hotelIds !== []
            ? ' AND r.id_hotel IN (' . implode(',', array_map('intval', $hotelIds)) . ')'
            : '';
        $sql = "SELECT r.id, r.id_hotel, r.stock, r.unit_names, r.title AS room_title, h.title AS hotel_title
                FROM pm_room r
                LEFT JOIN pm_hotel h ON h.id = r.id_hotel AND h.lang = $lang
                WHERE r.lang = $lang AND r.checked = 1 $whereHotel
                ORDER BY r.id_hotel ASC, r.title ASC";
        $rooms = $this->db->query($sql)?->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        $today = strtotime(Stay::today() . ' 00:00:00 UTC');
        $occStmt = $this->db->prepare("SELECT br.id_room, br.unit, b.id AS booking_id, b.reference, b.firstname, b.lastname, b.departure
            FROM pm_booking_room br
            INNER JOIN pm_booking b ON b.id = br.id_booking
            WHERE b.status != 'cancelled' AND br.unit IS NOT NULL AND b.arrival <= :t1 AND b.departure > :t2");
        $occStmt->execute([':t1' => $today, ':t2' => $today]);
        $occupied = [];
        foreach ($occStmt ? $occStmt->fetchAll(\PDO::FETCH_ASSOC) : [] as $o) {
            $occId = (int) $o['booking_id'];
            $occOps = $this->getStayOps($occId);
            if ($this->isArchived($occId, $occOps) || ($occOps['stage'] ?? '') === self::STAGE_CHECKED_OUT) {
                continue;
            }
            $occupied[(int) $o['id_room'] . '_' . (int) $o['unit']] = $o;
        }

        $units = [];
        foreach ($rooms as $room) {
            $stock = max(1, (int) $room['stock']);
            $unitNames = RoomUnits::names($stock, (string) ($room['unit_names'] ?? ''));
            for ($u = 1; $u <= $stock; $u++) {
                $hk = $this->getHousekeeping((int) $room['id'], $u);
                $occ = $occupied[(int) $room['id'] . '_' . $u] ?? null;
                $units[] = [
                    'roomId' => (int) $room['id'],
                    'roomTitle' => (string) ($room['room_title'] ?: 'Room #' . $room['id']),
                    'hotelTitle' => (string) ($room['hotel_title'] ?: 'PH Hotelier'),
                    'unit' => $u,
                    'unitName' => (string) ($unitNames[$u] ?? ('#' . $u)),
                    'status' => $hk['status'],
                    'assignee' => $hk['assignee'],
                    'note' => $hk['note'],
                    'tasks' => $hk['tasks'],
                    'updatedAt' => $hk['updated_at'],
                    'occupiedBy' => $occ,
                ];
            }
        }
        return $units;
    }
}
