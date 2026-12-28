<?php

namespace DevCarl\Extensions\Multiresorts\Services;

use DevCarl\Common\Services\OptionStore;
use DevCarl\Common\Services\UserPermissions;
use DevCarl\Extensions\Multiresorts\Booking\BookingStatus;
use DevCarl\Extensions\Multiresorts\Pricing\Stay;
use PDO;

/**
 * Unit-level room blocking for Emergency Cleaning, Maintenance, Renovation,
 * Deep Sanitization, and VIP Holds (zero database migrations).
 *
 * Writes real inventory deductions into pm_room_closing (so website, mobile
 * app, iCal/OTA exports, and Planning Grid availability immediately respect
 * every block), and stores unit-level metadata (unit #, reason, housekeeping
 * sync, author) in pm_option scope "pms_block".
 */
final class RoomBlockService
{
    public const SCOPE = 'pms_block';
    public const PERMISSION_KEY = 'room_block';

    /** Roles allowed to create, edit, and remove room blocks by default. */
    public const DEFAULT_ROLES = ['administrator', 'manager'];

    public const REASONS = [
        'emergency_cleaning' => [
            'label' => 'Emergency Cleaning',
            'tone' => 'amber',
            'hk_status' => PmsOperationsService::HK_DIRTY,
            'guest_label' => 'Temporarily unavailable — preparing room',
        ],
        'maintenance' => [
            'label' => 'Maintenance / Repair',
            'tone' => 'danger',
            'hk_status' => PmsOperationsService::HK_OOO,
            'guest_label' => 'Temporarily unavailable — scheduled maintenance',
        ],
        'sanitization' => [
            'label' => 'Deep Sanitization',
            'tone' => 'amber',
            'hk_status' => PmsOperationsService::HK_DIRTY,
            'guest_label' => 'Temporarily unavailable — enhanced cleaning',
        ],
        'renovation' => [
            'label' => 'Renovation',
            'tone' => 'danger',
            'hk_status' => PmsOperationsService::HK_OOO,
            'guest_label' => 'Unavailable — room upgrades in progress',
        ],
        'vip_hold' => [
            'label' => 'VIP / Event Hold',
            'tone' => 'navy',
            'hk_status' => null,
            'guest_label' => null,
        ],
        'other' => [
            'label' => 'Other Hold',
            'tone' => 'slate',
            'hk_status' => null,
            'guest_label' => 'Unavailable on these dates',
        ],
    ];

    private PDO $db;
    private OptionStore $store;
    private PmsOperationsService $ops;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->store = new OptionStore($db);
        $this->ops = new PmsOperationsService($db);
    }

    /**
     * Check whether the user can create, edit, and lift room blocks.
     * Administrators and Managers have this permission by default; other roles
     * only if explicitly granted "room_block" in UserPermissions.
     *
     * @param PDO|false $db
     */
    public static function canManage($db = null, ?array $user = null): bool
    {
        $u = $user ?? ($_SESSION['user'] ?? null);
        if (!is_array($u)) {
            return false;
        }
        $role = (string) ($u['type'] ?? '');
        if ($role === 'administrator') {
            return true;
        }
        $userId = (int) ($u['id'] ?? 0);
        if ($db instanceof PDO && $userId > 0) {
            $overrides = UserPermissions::get($db, $userId);
            if (is_array($overrides) && isset($overrides[self::PERMISSION_KEY])) {
                $perms = $overrides[self::PERMISSION_KEY];
                return in_array('edit', $perms, true) || in_array('add', $perms, true);
            }
        }
        return in_array($role, self::DEFAULT_ROLES, true);
    }

    /**
     * Load all room blocks overlapping [first, last] for a hotel.
     *
     * @return array<int,array<string,mixed>>
     */
    public function forRange(int $hotelId, string $first, string $last): array
    {
        $firstTs = self::timestamp($first);
        $lastTs = self::timestamp($last);
        $stmt = $this->db->prepare(
            'SELECT id, id_hotel, id_room, start_date, end_date, quantity, note, checked
             FROM pm_room_closing
             WHERE id_hotel = :hotel AND checked = 1 AND start_date <= :last AND end_date >= :first
             ORDER BY start_date, id'
        );
        if ($stmt === false || !$stmt->execute([':hotel' => $hotelId, ':first' => $firstTs, ':last' => $lastTs])) {
            return [];
        }

        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = (int) $row['id'];
            $meta = $this->store->get(self::SCOPE, 'closing_' . $id, null);
            $meta = is_array($meta) ? $meta : [];
            $reason = (string) ($meta['reason'] ?? 'maintenance');
            if (!isset(self::REASONS[$reason])) {
                $reason = 'maintenance';
            }
            $rMeta = self::REASONS[$reason];
            $out[] = [
                'id' => $id,
                'hotel' => (int) $row['id_hotel'],
                'room' => (int) $row['id_room'],
                'unit' => isset($meta['unit']) && (int) $meta['unit'] > 0 ? (int) $meta['unit'] : null,
                'quantity' => max(1, (int) $row['quantity']),
                'start' => gmdate('Y-m-d', (int) $row['start_date']),
                'end' => gmdate('Y-m-d', (int) $row['end_date']),
                'reason' => $reason,
                'reasonLabel' => $rMeta['label'],
                'tone' => $rMeta['tone'],
                'note' => (string) ($meta['note'] ?? ($row['note'] ?? '')),
                'syncHousekeeping' => !empty($meta['sync_housekeeping']),
                'createdBy' => (string) ($meta['created_by'] ?? ''),
                'createdAt' => (int) ($meta['created_at'] ?? 0),
            ];
        }
        return $out;
    }

    /**
     * Create a new room block in pm_room_closing + metadata in pm_option.
     *
     * @return array{ok:bool,error?:string,id?:int}
     */
    public function create(
        int $hotelId,
        int $roomId,
        ?int $unit,
        string $start,
        string $end,
        string $reason,
        string $note,
        bool $syncHk,
        string $actor
    ): array {
        if (!Stay::isDate($start) || !Stay::isDate($end) || $end < $start) {
            return ['ok' => false, 'error' => 'Select a valid start and end date.'];
        }
        if (!isset(self::REASONS[$reason])) {
            $reason = 'maintenance';
        }
        $room = $this->findRoom($hotelId, $roomId);
        if ($room === null) {
            return ['ok' => false, 'error' => 'Room type not found for this property.'];
        }
        $stock = max(1, (int) $room['stock']);
        if ($unit !== null && ($unit < 1 || $unit > $stock)) {
            return ['ok' => false, 'error' => 'Invalid room unit selected.'];
        }
        $quantity = $unit !== null ? 1 : $stock;

        $conflict = $this->findConflict($roomId, $unit, $start, $end, $quantity, $stock);
        if ($conflict !== null) {
            return ['ok' => false, 'error' => $conflict];
        }

        $cleanNote = mb_substr(trim($note), 0, 200);
        $rLabel = self::REASONS[$reason]['label'];
        $closingNote = $rLabel
            . ($unit !== null ? ' (#' . $unit . ')' : ' (All units)')
            . ($cleanNote !== '' ? ' — ' . $cleanNote : '');

        $ins = $this->db->prepare(
            'INSERT INTO pm_room_closing (id_hotel, id_room, start_date, end_date, quantity, note, checked)
             VALUES (:hotel, :room, :start_date, :end_date, :qty, :note, 1)'
        );
        if ($ins === false || !$ins->execute([
            ':hotel' => $hotelId,
            ':room' => $roomId,
            ':start_date' => self::timestamp($start),
            ':end_date' => self::timestamp($end),
            ':qty' => $quantity,
            ':note' => mb_substr($closingNote, 0, 250),
        ])) {
            return ['ok' => false, 'error' => 'Could not save room block to database.'];
        }
        $closingId = (int) $this->db->lastInsertId();

        $this->store->set(self::SCOPE, 'closing_' . $closingId, [
            'closing_id' => $closingId,
            'id_hotel' => $hotelId,
            'id_room' => $roomId,
            'unit' => $unit,
            'reason' => $reason,
            'note' => $cleanNote,
            'sync_housekeeping' => $syncHk,
            'created_by' => $actor,
            'created_at' => time(),
        ]);

        if ($syncHk) {
            $this->syncHousekeeping($roomId, $unit, $stock, $start, $end, $reason, $cleanNote, $actor);
        }

        return ['ok' => true, 'id' => $closingId];
    }

    /**
     * Update an existing room block.
     *
     * @return array{ok:bool,error?:string}
     */
    public function update(
        int $hotelId,
        int $closingId,
        string $start,
        string $end,
        string $reason,
        string $note,
        bool $syncHk,
        string $actor
    ): array {
        if (!Stay::isDate($start) || !Stay::isDate($end) || $end < $start) {
            return ['ok' => false, 'error' => 'Select a valid start and end date.'];
        }
        $row = $this->findClosing($hotelId, $closingId);
        if ($row === null) {
            return ['ok' => false, 'error' => 'Room block not found.'];
        }
        $meta = $this->store->get(self::SCOPE, 'closing_' . $closingId, null);
        $meta = is_array($meta) ? $meta : [];
        $roomId = (int) $row['id_room'];
        $room = $this->findRoom($hotelId, $roomId);
        $stock = $room !== null ? max(1, (int) $room['stock']) : max(1, (int) $row['quantity']);
        $unit = isset($meta['unit']) && (int) $meta['unit'] > 0 ? (int) $meta['unit'] : null;
        $quantity = $unit !== null ? 1 : max(1, (int) $row['quantity']);

        if (!isset(self::REASONS[$reason])) {
            $reason = 'maintenance';
        }
        $conflict = $this->findConflict($roomId, $unit, $start, $end, $quantity, $stock);
        if ($conflict !== null) {
            return ['ok' => false, 'error' => $conflict];
        }

        $cleanNote = mb_substr(trim($note), 0, 200);
        $rLabel = self::REASONS[$reason]['label'];
        $closingNote = $rLabel
            . ($unit !== null ? ' (#' . $unit . ')' : ' (All units)')
            . ($cleanNote !== '' ? ' — ' . $cleanNote : '');

        $upd = $this->db->prepare(
            'UPDATE pm_room_closing SET start_date = :start_date, end_date = :end_date, note = :note
             WHERE id = :id AND id_hotel = :hotel'
        );
        if ($upd === false || !$upd->execute([
            ':start_date' => self::timestamp($start),
            ':end_date' => self::timestamp($end),
            ':note' => mb_substr($closingNote, 0, 250),
            ':id' => $closingId,
            ':hotel' => $hotelId,
        ])) {
            return ['ok' => false, 'error' => 'Could not update room block.'];
        }

        $meta['reason'] = $reason;
        $meta['note'] = $cleanNote;
        $meta['sync_housekeeping'] = $syncHk;
        $meta['updated_by'] = $actor;
        $meta['updated_at'] = time();
        $this->store->set(self::SCOPE, 'closing_' . $closingId, $meta);

        if ($syncHk) {
            $this->syncHousekeeping($roomId, $unit, $stock, $start, $end, $reason, $cleanNote, $actor);
        }

        return ['ok' => true];
    }

    /**
     * Remove a room block and optionally revert Housekeeping unit status.
     *
     * @return array{ok:bool,error?:string}
     */
    public function remove(int $hotelId, int $closingId, string $revertHkStatus, string $actor): array
    {
        $row = $this->findClosing($hotelId, $closingId);
        if ($row === null) {
            return ['ok' => false, 'error' => 'Room block not found.'];
        }
        $meta = $this->store->get(self::SCOPE, 'closing_' . $closingId, null);
        $meta = is_array($meta) ? $meta : [];
        $roomId = (int) $row['id_room'];
        $unit = isset($meta['unit']) && (int) $meta['unit'] > 0 ? (int) $meta['unit'] : null;

        $del = $this->db->prepare('DELETE FROM pm_room_closing WHERE id = :id AND id_hotel = :hotel');
        if ($del === false || !$del->execute([':id' => $closingId, ':hotel' => $hotelId])) {
            return ['ok' => false, 'error' => 'Could not remove room block.'];
        }
        $this->store->delete(self::SCOPE, 'closing_' . $closingId);

        if ($revertHkStatus !== '' && isset(PmsOperationsService::HK_LABELS[$revertHkStatus])) {
            $room = $this->findRoom($hotelId, $roomId);
            $stock = $room !== null ? max(1, (int) $room['stock']) : 1;
            $targets = $unit !== null ? [$unit] : range(1, $stock);
            foreach ($targets as $u) {
                $existing = $this->ops->getHousekeeping($roomId, $u);
                $this->ops->setHousekeeping(
                    $roomId,
                    $u,
                    $revertHkStatus,
                    (string) $existing['assignee'],
                    'Block lifted by ' . $actor,
                    $actor,
                    $existing['tasks']
                );
            }
        }

        return ['ok' => true];
    }

    private function syncHousekeeping(int $roomId, ?int $unit, int $stock, string $start, string $end, string $reason, string $note, string $actor): void
    {
        $hkStatus = self::REASONS[$reason]['hk_status'] ?? null;
        if ($hkStatus === null) {
            return;
        }
        $today = Stay::today();
        if ($today < $start || $today > $end) {
            return;
        }
        $targets = $unit !== null ? [$unit] : range(1, $stock);
        $hkNote = self::REASONS[$reason]['label'] . ($note !== '' ? ' — ' . $note : '') . ' (until ' . $end . ')';
        foreach ($targets as $u) {
            $existing = $this->ops->getHousekeeping($roomId, $u);
            $this->ops->setHousekeeping($roomId, $u, $hkStatus, (string) $existing['assignee'], $hkNote, $actor, $existing['tasks']);
        }
    }

    private function findConflict(int $roomId, ?int $unit, string $start, string $end, int $quantity, int $stock): ?string
    {
        $startTs = self::timestamp($start);
        // Exclusive checkout timestamp: end is last blocked night.
        $depTs = self::timestamp(Stay::addDays($end, 1));
        $statuses = BookingStatus::HOLDING_ROOMS;
        $placeholders = [];
        $params = [':room' => $roomId, ':start_ts' => $startTs, ':dep_ts' => $depTs, ':now' => time(), ':awaiting' => BookingStatus::AWAITING_PAYMENT];
        foreach ($statuses as $idx => $st) {
            $k = ':st_' . $idx;
            $placeholders[] = $k;
            $params[$k] = $st;
        }
        $in = implode(', ', $placeholders);

        $sql = "SELECT b.id, b.reference, br.unit, b.arrival, b.departure
                FROM pm_booking_room br
                INNER JOIN pm_booking b ON b.id = br.id_booking
                WHERE br.id_room = :room AND b.status IN ($in)
                  AND (b.status <> :awaiting OR b.expires_at IS NULL OR b.expires_at > :now)
                  AND b.arrival < :dep_ts AND b.departure > :start_ts";
        $stmt = $this->db->prepare($sql);
        if ($stmt === false || !$stmt->execute($params)) {
            return null;
        }
        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $bOps = $this->ops->getStayOps((int) $row['id']);
            if ($this->ops->isArchived((int) $row['id'], $bOps) || ($bOps['stage'] ?? '') === PmsOperationsService::STAGE_CHECKED_OUT) {
                continue;
            }
            $rows[] = $row;
        }
        if ($unit !== null) {
            foreach ($rows as $row) {
                if (isset($row['unit']) && (int) $row['unit'] === $unit) {
                    return 'Unit #' . $unit . ' already has booking ' . $row['reference'] . ' (' . gmdate('M j', (int) $row['arrival']) . ' → ' . gmdate('M j', (int) $row['departure']) . '). Move or transfer the guest first.';
                }
            }
            return null;
        }
        if (count($rows) + $quantity > $stock) {
            return 'Cannot block all units — ' . count($rows) . ' booking(s) already occupy this room type during these dates.';
        }
        return null;
    }

    private function findRoom(int $hotelId, int $roomId): ?array
    {
        $stmt = $this->db->prepare('SELECT id, stock FROM pm_room WHERE id = :room AND id_hotel = :hotel LIMIT 1');
        if ($stmt === false || !$stmt->execute([':room' => $roomId, ':hotel' => $hotelId])) {
            return null;
        }
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    private function findClosing(int $hotelId, int $closingId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM pm_room_closing WHERE id = :id AND id_hotel = :hotel LIMIT 1');
        if ($stmt === false || !$stmt->execute([':id' => $closingId, ':hotel' => $hotelId])) {
            return null;
        }
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    private static function timestamp(string $date): int
    {
        return gmmktime(0, 0, 0, (int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
    }

    /**
     * Return a calm, guest-safe public message when a room type is unavailable
     * because of a hotel room block (never exposing internal notes, "emergency",
     * "dirty", or VIP holds). Returns null when genuinely booked or no block applies.
     */
    public static function guestLabelForRange(PDO $db, int $roomId, string $arrival, string $departure): ?string
    {
        if ($roomId <= 0 || !Stay::isDate($arrival) || !Stay::isDate($departure) || $departure <= $arrival) {
            return null;
        }
        $lastNight = Stay::addDays($departure, -1);
        $stmt = $db->prepare(
            'SELECT id FROM pm_room_closing
             WHERE id_room = :room AND checked = 1 AND start_date <= :last_ts AND end_date >= :first_ts
             ORDER BY quantity DESC, id DESC LIMIT 5'
        );
        if ($stmt === false || !$stmt->execute([
            ':room' => $roomId,
            ':first_ts' => self::timestamp($arrival),
            ':last_ts' => self::timestamp($lastNight),
        ])) {
            return null;
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($rows === []) {
            return null;
        }
        $store = new OptionStore($db);
        foreach ($rows as $row) {
            $meta = $store->get(self::SCOPE, 'closing_' . (int) $row['id'], null);
            $reason = is_array($meta) ? (string) ($meta['reason'] ?? 'maintenance') : 'maintenance';
            if (!isset(self::REASONS[$reason])) {
                $reason = 'other';
            }
            $guestLabel = self::REASONS[$reason]['guest_label'] ?? null;
            if (is_string($guestLabel) && $guestLabel !== '') {
                return $guestLabel;
            }
        }
        return null;
    }
}
