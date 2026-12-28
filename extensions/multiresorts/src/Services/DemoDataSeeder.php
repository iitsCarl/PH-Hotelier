<?php

namespace DevCarl\Extensions\Multiresorts\Services;

use DevCarl\Common\Services\OptionStore;
use DevCarl\Extensions\Multiresorts\Booking\RoomUnits;
use DevCarl\Extensions\Multiresorts\Pricing\Stay;
use DevCarl\Extensions\Multiresorts\Repositories\PaymentRepository;
use PDO;

/**
 * Reusable, idempotent sample booking & housekeeping data seeder.
 * Every seeded booking uses a "DEMO-" reference prefix so it is safe to re-run
 * and cleanly removable without touching real reservations.
 */
final class DemoDataSeeder
{
    public static function count(PDO $db): int
    {
        try {
            $stmt = $db->query("SELECT COUNT(*) FROM pm_booking WHERE reference LIKE 'DEMO-%'");
            return $stmt !== false ? (int) $stmt->fetchColumn() : 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Remove only DEMO-* bookings, their pms_ops entries, and the TR-DEMO transfer group.
     *
     * @return array{ok:bool,removed:int}
     */
    public static function remove(PDO $db): array
    {
        $store = new OptionStore($db);
        $stmt = $db->query("SELECT id, reference FROM pm_booking WHERE reference LIKE 'DEMO-%'");
        $rows = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        $delBooking = $db->prepare('DELETE FROM pm_booking WHERE id = :id');
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $store->delete('pms_ops', 'stay_' . $id);
            if ($delBooking !== false) {
                $delBooking->execute([':id' => $id]);
            }
        }
        $store->delete('pms_transfer', 'TR-DEMO');

        return ['ok' => true, 'removed' => count($rows)];
    }

    /**
     * Seed realistic DEMO-* bookings (check-ins, in-house w/ SC/PWD & folio,
     * check-out, awaiting payment, pending, linked room transfer, 6 historical
     * bookings for reports, and housekeeping states).
     *
     * @return array{ok:bool,error?:string,created:int,total:int,hotel:string,currency:string,transferOr:string}
     */
    public static function seed(PDO $db): array
    {
        $store = new OptionStore($db);
        $ops = new PmsOperationsService($db);

        $lang = defined('PMS_DEFAULT_LANG') ? (int) PMS_DEFAULT_LANG : 2;
        $hotelStmt = $db->query("SELECT id, title, users FROM pm_hotel WHERE checked = 1 ORDER BY lang = {$lang} DESC, id ASC LIMIT 1");
        $hotel = $hotelStmt !== false ? $hotelStmt->fetch(PDO::FETCH_ASSOC) : false;
        if (!$hotel) {
            $hotelStmt = $db->query('SELECT id, title, users FROM pm_hotel ORDER BY id ASC LIMIT 1');
            $hotel = $hotelStmt !== false ? $hotelStmt->fetch(PDO::FETCH_ASSOC) : false;
        }
        if (!$hotel) {
            return ['ok' => false, 'error' => 'No hotel found in pm_hotel. Please create a property first.', 'created' => 0, 'total' => 0, 'hotel' => '', 'currency' => 'PHP', 'transferOr' => ''];
        }

        $hotelId = (int) $hotel['id'];
        $hotelUsers = (string) ($hotel['users'] ?? '');
        $currency = defined('PMS_DEFAULT_CURRENCY_CODE') && PMS_DEFAULT_CURRENCY_CODE !== ''
            ? substr((string) PMS_DEFAULT_CURRENCY_CODE, 0, 3)
            : 'PHP';

        $roomStmt = $db->query("SELECT id, title, stock, unit_names, price FROM pm_room WHERE id_hotel = {$hotelId} AND lang = {$lang} ORDER BY id ASC");
        $roomRows = $roomStmt !== false ? $roomStmt->fetchAll(PDO::FETCH_ASSOC) : [];
        if ($roomRows === []) {
            $roomStmt = $db->query("SELECT id, title, stock, unit_names, price FROM pm_room WHERE id_hotel = {$hotelId} ORDER BY id ASC");
            $roomRows = $roomStmt !== false ? $roomStmt->fetchAll(PDO::FETCH_ASSOC) : [];
        }
        if ($roomRows === []) {
            return ['ok' => false, 'error' => "No rooms found for hotel '{$hotel['title']}'. Please add at least one room first.", 'created' => 0, 'total' => 0, 'hotel' => (string) $hotel['title'], 'currency' => $currency, 'transferOr' => ''];
        }

        $rooms = [];
        foreach ($roomRows as $rr) {
            $stock = max(1, (int) $rr['stock']);
            $unitNames = RoomUnits::names($stock, (string) ($rr['unit_names'] ?? ''));
            $baseRate = (float) $rr['price'] > 0 ? (float) $rr['price'] : 3500.00;
            $rooms[] = [
                'id' => (int) $rr['id'],
                'title' => (string) $rr['title'],
                'stock' => $stock,
                'units' => $unitNames,
                'rate' => $baseRate,
            ];
        }
        $rA = $rooms[0];
        $rB = $rooms[1] ?? $rooms[0];
        $rC = $rooms[2] ?? $rB;

        $pickUnit = static fn(array $room, int $preferred): int => min($room['stock'], max(1, $preferred));
        $utcTs = static fn(string $date): int => gmmktime(0, 0, 0, (int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));

        $today = Stay::today();
        $now = time();
        $createdCount = 0;

        $checkExists = $db->prepare('SELECT id FROM pm_booking WHERE reference = :ref LIMIT 1');
        $insBooking = $db->prepare(
            'INSERT INTO pm_booking (
                reference, token, id_hotel, users, lang, status, source,
                arrival, departure, nights, adults, children, currency,
                room_amount, vat_amount, fees_amount, extras_amount, activities_amount, discount_amount,
                total, paid, due_now, expires_at, payment_method,
                firstname, lastname, email, phone, city, country,
                comments, notes, add_date, edit_date, cancel_date
            ) VALUES (
                :reference, :token, :id_hotel, :users, :lang, :status, :source,
                :arrival, :departure, :nights, :adults, :children, :currency,
                :room_amount, :vat_amount, 0, 0, 0, 0,
                :total, :paid, :due_now, :expires_at, :payment_method,
                :firstname, :lastname, :email, :phone, :city, :country,
                :comments, :notes, :add_date, :edit_date, :cancel_date
            )'
        );
        $insRoom = $db->prepare(
            'INSERT INTO pm_booking_room (
                id_booking, id_room, unit, room_title, id_rate_plan, rate_plan_title,
                meal_plan, refundable, free_cancellation_days, adults, children_ages,
                nights, amount, total
            ) VALUES (
                :id_booking, :id_room, :unit, :room_title, 0, :plan_title,
                :meal_plan, 1, 3, :adults, :ages,
                :nights, :amount, :total
            )'
        );
        $insTax = $db->prepare(
            'INSERT INTO pm_booking_tax (id_booking, id_tax, name, type, included, amount)
             VALUES (:id_booking, 0, :name, :type, 1, :amount)'
        );
        $insPay = $db->prepare(
            'INSERT INTO pm_booking_payment (
                id_booking, method, status, amount, currency, provider_ref, transaction_ref, note, add_date, paid_date
            ) VALUES (
                :id_booking, :method, :status, :amount, :currency, :provider_ref, :tx_ref, :note, :add_date, :paid_date
            )'
        );

        $seedBooking = static function (array $spec) use (
            $db, $hotelId, $hotelUsers, $lang, $currency, $now, $utcTs,
            $checkExists, $insBooking, $insRoom, $insTax, $insPay, &$createdCount
        ): int {
            $ref = $spec['ref'];
            $checkExists->execute([':ref' => $ref]);
            $existing = $checkExists->fetchColumn();
            if ($existing !== false) {
                return (int) $existing;
            }

            $arr = $spec['arrival'];
            $dep = $spec['departure'];
            $nights = max(1, Stay::daysBetween($arr, $dep));
            $room = $spec['room'];
            $nightRate = round((float) ($spec['rate'] ?? $room['rate']), 2);
            $total = round($nightRate * $nights, 2);
            $vat = round($total - ($total / 1.12), 2);
            $paid = round((float) ($spec['paid'] ?? 0), 2);
            $dueNow = round((float) ($spec['due_now'] ?? 0), 2);

            $nightlyMap = [];
            for ($i = 0; $i < $nights; $i++) {
                $nightlyMap[Stay::addDays($arr, $i)] = number_format($nightRate, 2, '.', '');
            }

            $insBooking->execute([
                ':reference' => $ref,
                ':token' => bin2hex(random_bytes(16)),
                ':id_hotel' => $hotelId,
                ':users' => $hotelUsers,
                ':lang' => $lang,
                ':status' => $spec['status'],
                ':source' => $spec['source'] ?? 'website',
                ':arrival' => $utcTs($arr),
                ':departure' => $utcTs($dep),
                ':nights' => $nights,
                ':adults' => (int) ($spec['adults'] ?? 2),
                ':children' => (int) ($spec['children'] ?? 0),
                ':currency' => $currency,
                ':room_amount' => $total,
                ':vat_amount' => $vat,
                ':total' => $total,
                ':paid' => $paid,
                ':due_now' => $dueNow,
                ':expires_at' => $spec['expires_at'] ?? null,
                ':payment_method' => $spec['pay_method'] ?? 'xendit',
                ':firstname' => $spec['first'],
                ':lastname' => $spec['last'],
                ':email' => $spec['email'],
                ':phone' => $spec['phone'] ?? '+63 917 555 0100',
                ':city' => $spec['city'] ?? 'Manila',
                ':country' => 'Philippines',
                ':comments' => $spec['comments'] ?? '',
                ':notes' => $spec['notes'] ?? '[DEMO] Presentation sample booking.',
                ':add_date' => $spec['add_date'] ?? ($now - 86400 * 3),
                ':edit_date' => $now,
                ':cancel_date' => $spec['cancel_date'] ?? null,
            ]);
            $id = (int) $db->lastInsertId();

            $insRoom->execute([
                ':id_booking' => $id,
                ':id_room' => $room['id'],
                ':unit' => $spec['unit'] ?? 1,
                ':room_title' => $room['title'],
                ':plan_title' => $spec['plan_title'] ?? 'Standard Rate',
                ':meal_plan' => $spec['meal_plan'] ?? 'breakfast',
                ':adults' => (int) ($spec['adults'] ?? 2),
                ':ages' => (string) ($spec['ages'] ?? ''),
                ':nights' => json_encode($nightlyMap),
                ':amount' => $total,
                ':total' => $total,
            ]);

            $insTax->execute([
                ':id_booking' => $id,
                ':name' => '12% VAT',
                ':type' => 'vat',
                ':amount' => $vat,
            ]);

            foreach ($spec['payments'] ?? [] as $p) {
                $insPay->execute([
                    ':id_booking' => $id,
                    ':method' => $p['method'],
                    ':status' => $p['status'] ?? PaymentRepository::PAID,
                    ':amount' => round((float) $p['amount'], 2),
                    ':currency' => $currency,
                    ':provider_ref' => $p['provider_ref'] ?? null,
                    ':tx_ref' => $p['tx_ref'] ?? null,
                    ':note' => $p['note'] ?? '',
                    ':add_date' => $p['date'] ?? $now,
                    ':paid_date' => ($p['status'] ?? PaymentRepository::PAID) === PaymentRepository::PAID ? ($p['date'] ?? $now) : null,
                ]);
            }

            $createdCount++;
            return $id;
        };

        // 1. Today's Check-Ins (Arrivals)
        $idArr1 = $seedBooking([
            'ref' => 'DEMO-ARR1',
            'status' => 'confirmed',
            'source' => 'website',
            'arrival' => $today,
            'departure' => Stay::addDays($today, 2),
            'room' => $rA,
            'unit' => $pickUnit($rA, 2),
            'paid' => $rA['rate'] * 2,
            'pay_method' => 'xendit',
            'first' => 'Maria',
            'last' => 'Santos',
            'email' => 'maria.santos@demo.local',
            'phone' => '+63 917 821 4401',
            'city' => 'Makati City',
            'comments' => 'Check-in around 2:30 PM, non-smoking room preferred.',
            'payments' => [[
                'method' => 'xendit',
                'amount' => $rA['rate'] * 2,
                'provider_ref' => 'xnd-demo-arr1',
                'tx_ref' => 'GCASH-DEMO-90124',
                'note' => 'Paid online via Xendit (GCash)',
                'date' => $now - 7200,
            ]],
        ]);
        $ops->ensureOrNumber($idArr1);
        $ops->savePreCheckIn($idArr1, [
            'id_type' => 'PhilSys National ID',
            'id_number' => 'PH-4821-9034-1122',
            'eta' => '2:30 PM',
            'vehicle_plate' => 'NBC 4821',
            'notes' => 'Early check-in requested if ready.',
            'signature_name' => 'Maria Santos',
            'consent' => 1,
        ]);

        $idArr2 = $seedBooking([
            'ref' => 'DEMO-ARR2',
            'status' => 'confirmed',
            'source' => 'website',
            'arrival' => Stay::addDays($today, 1),
            'departure' => Stay::addDays($today, 4),
            'room' => $rB,
            'unit' => $pickUnit($rB, 1),
            'paid' => round($rB['rate'] * 3 * 0.30, 2),
            'pay_method' => 'xendit',
            'first' => 'Juan',
            'last' => 'Dela Cruz',
            'email' => 'juan.delacruz@demo.local',
            'phone' => '+63 918 552 8820',
            'city' => 'Quezon City',
            'payments' => [[
                'method' => 'xendit',
                'amount' => round($rB['rate'] * 3 * 0.30, 2),
                'provider_ref' => 'xnd-demo-arr2',
                'tx_ref' => 'QRPH-DEMO-77412',
                'note' => '30% deposit via Xendit (QRPh)',
                'date' => $now - 14400,
            ]],
        ]);
        $ops->ensureOrNumber($idArr2);

        // 2. In-House Stays (with Incidental Folio + SC/PWD + Cash Today)
        $idInh1 = $seedBooking([
            'ref' => 'DEMO-INH1',
            'status' => 'confirmed',
            'source' => 'walk_in',
            'arrival' => Stay::addDays($today, -1),
            'departure' => Stay::addDays($today, 2),
            'room' => $rA,
            'unit' => $pickUnit($rA, 1),
            'paid' => $rA['rate'],
            'pay_method' => 'cash',
            'first' => 'Andrea',
            'last' => 'Reyes',
            'email' => 'andrea.reyes@demo.local',
            'phone' => '+63 917 301 9912',
            'city' => 'BGC, Taguig',
            'comments' => 'Great demo booking for Transfer Room, Extend Stay & SC/PWD Receipt.',
            'payments' => [[
                'method' => 'cash',
                'amount' => $rA['rate'],
                'note' => '1st night paid at front desk',
                'date' => $now - 3600 * 18,
            ]],
        ]);
        $ops1Data = $ops->getStayOps($idInh1);
        if (($ops1Data['stage'] ?? '') !== PmsOperationsService::STAGE_CHECKED_IN) {
            $ops1Data['stage'] = PmsOperationsService::STAGE_CHECKED_IN;
            $ops1Data['checked_in_at'] = $now - 3600 * 18;
            $ops1Data['checked_in_by'] = 'Reception Demo';
            $ops->saveStayOps($idInh1, $ops1Data);
            $ops->addFolioCharge($idInh1, 'Mini-bar & Drinks', 'minibar', 420.00, 1, 'Reception Demo');
            $ops->addFolioCharge($idInh1, 'Room Service Dinner', 'restaurant', 880.00, 1, 'Reception Demo');
            $ops->saveScPwd($idInh1, true, 'senior', 'OSCA-2026-08421', 'Andrea Reyes');
            $ops->ensureOrNumber($idInh1);
        }

        $idInh2 = $seedBooking([
            'ref' => 'DEMO-INH2',
            'status' => 'confirmed',
            'source' => 'walk_in',
            'arrival' => Stay::addDays($today, -1),
            'departure' => Stay::addDays($today, 1),
            'room' => $rB,
            'unit' => $pickUnit($rB, 1),
            'paid' => $rB['rate'] * 2,
            'pay_method' => 'cash',
            'first' => 'Carlo',
            'last' => 'Mendoza',
            'email' => 'carlo.mendoza@demo.local',
            'phone' => '+63 920 441 7731',
            'city' => 'Pasig City',
            'payments' => [[
                'method' => 'cash',
                'amount' => $rB['rate'] * 2,
                'note' => 'Cash collected on shift (Today)',
                'date' => $now - 1800,
            ]],
        ]);
        $ops2Data = $ops->getStayOps($idInh2);
        if (($ops2Data['stage'] ?? '') !== PmsOperationsService::STAGE_CHECKED_IN) {
            $ops2Data['stage'] = PmsOperationsService::STAGE_CHECKED_IN;
            $ops2Data['checked_in_at'] = $now - 3600 * 20;
            $ops2Data['checked_in_by'] = 'Reception Demo';
            $ops->saveStayOps($idInh2, $ops2Data);
            $ops->ensureOrNumber($idInh2);
        }

        // 3. Today's Check-Out
        $idDep1 = $seedBooking([
            'ref' => 'DEMO-DEP1',
            'status' => 'confirmed',
            'source' => 'phone',
            'arrival' => Stay::addDays($today, -2),
            'departure' => $today,
            'room' => $rC,
            'unit' => $pickUnit($rC, 1),
            'paid' => $rC['rate'] * 2,
            'pay_method' => 'transfer',
            'first' => 'Liza',
            'last' => 'Bautista',
            'email' => 'liza.bautista@demo.local',
            'phone' => '+63 917 612 3309',
            'city' => 'Cebu City',
            'payments' => [[
                'method' => 'transfer',
                'amount' => $rC['rate'] * 2,
                'note' => 'BPI bank transfer verified',
                'date' => $now - 86400 * 2,
            ]],
        ]);
        $opsDep = $ops->getStayOps($idDep1);
        if (($opsDep['stage'] ?? '') !== PmsOperationsService::STAGE_CHECKED_IN) {
            $opsDep['stage'] = PmsOperationsService::STAGE_CHECKED_IN;
            $opsDep['checked_in_at'] = $now - 86400 * 2;
            $opsDep['checked_in_by'] = 'Reception Demo';
            $ops->saveStayOps($idDep1, $opsDep);
            $ops->ensureOrNumber($idDep1);
        }

        // 4. Awaiting Online Payment & Pending Request
        $seedBooking([
            'ref' => 'DEMO-AWT1',
            'status' => 'awaiting_payment',
            'source' => 'website',
            'arrival' => Stay::addDays($today, 3),
            'departure' => Stay::addDays($today, 5),
            'room' => $rA,
            'unit' => $pickUnit($rA, 1),
            'paid' => 0,
            'due_now' => round($rA['rate'] * 2 * 0.30, 2),
            'expires_at' => $now + 1800,
            'pay_method' => 'xendit',
            'first' => 'Kevin',
            'last' => 'Tan',
            'email' => 'kevin.tan@demo.local',
            'city' => 'Davao City',
        ]);

        $seedBooking([
            'ref' => 'DEMO-PND1',
            'status' => 'pending',
            'source' => 'agency',
            'arrival' => Stay::addDays($today, 5),
            'departure' => Stay::addDays($today, 8),
            'room' => $rB,
            'unit' => $pickUnit($rB, 1),
            'adults' => 4,
            'children' => 1,
            'ages' => '7',
            'paid' => 0,
            'pay_method' => 'arrival',
            'first' => 'Sophia',
            'last' => 'Lim',
            'email' => 'sophia.lim@demo.local',
            'city' => 'Alabang',
            'comments' => 'Requesting connecting rooms / extra bed for child.',
        ]);

        // 5. Linked Mid-Stay Room Transfer Example (TR-DEMO)
        $trSeg1 = $seedBooking([
            'ref' => 'DEMO-TR01',
            'status' => 'confirmed',
            'source' => 'website',
            'arrival' => Stay::addDays($today, -1),
            'departure' => $today,
            'room' => $rA,
            'unit' => $pickUnit($rA, 2),
            'paid' => $rA['rate'],
            'pay_method' => 'xendit',
            'first' => 'Gabriel',
            'last' => 'Aquino',
            'email' => 'gabriel.aquino@demo.local',
            'city' => 'Ortigas Center',
            'notes' => '[Transfer] Shortened to ' . $today . ' (guest upgraded to ' . $rB['title'] . ').',
            'payments' => [[
                'method' => 'xendit',
                'amount' => $rA['rate'],
                'provider_ref' => 'xnd-demo-tr01',
                'tx_ref' => 'MAYA-DEMO-55219',
                'note' => '1st night paid via Xendit (Maya)',
                'date' => $now - 86400,
            ]],
        ]);
        $trSeg2 = $seedBooking([
            'ref' => 'DEMO-TR02',
            'status' => 'confirmed',
            'source' => 'website',
            'arrival' => $today,
            'departure' => Stay::addDays($today, 2),
            'room' => $rB,
            'unit' => $pickUnit($rB, 2),
            'paid' => 0,
            'pay_method' => 'xendit',
            'first' => 'Gabriel',
            'last' => 'Aquino',
            'email' => 'gabriel.aquino@demo.local',
            'city' => 'Ortigas Center',
            'notes' => '[Transfer] Transferred from DEMO-TR01 on ' . $today . '. Reason: Guest upgraded mid-stay.',
        ]);
        $trOr = $ops->ensureOrNumber($trSeg1);
        $existingTrGroup = $store->get('pms_transfer', 'TR-DEMO', null);
        if (!is_array($existingTrGroup)) {
            $trOps1 = $ops->getStayOps($trSeg1);
            $trOps1['transfer_group'] = 'TR-DEMO';
            $trOps1['or_number'] = $trOr;
            $trOps1['stage'] = PmsOperationsService::STAGE_CHECKED_OUT;
            $trOps1['checked_in_at'] = $now - 86400;
            $trOps1['checked_out_at'] = $now - 3600;
            $trOps1['checked_out_by'] = 'Reception Demo (room transfer)';
            $ops->saveStayOps($trSeg1, $trOps1);

            $trOps2 = $ops->getStayOps($trSeg2);
            $trOps2['transfer_group'] = 'TR-DEMO';
            $trOps2['or_number'] = $trOr;
            $trOps2['stage'] = PmsOperationsService::STAGE_CHECKED_IN;
            $trOps2['checked_in_at'] = $now - 3600;
            $trOps2['checked_in_by'] = 'Reception Demo (room transfer)';
            $ops->saveStayOps($trSeg2, $trOps2);

            $store->set('pms_transfer', 'TR-DEMO', [
                'group_id' => 'TR-DEMO',
                'or_number' => $trOr,
                'booking_ids' => [$trSeg1, $trSeg2],
                'history' => [[
                    'from_booking_id' => $trSeg1,
                    'from_reference' => 'DEMO-TR01',
                    'to_booking_id' => $trSeg2,
                    'to_reference' => 'DEMO-TR02',
                    'from_room' => $rA['title'],
                    'to_room' => $rB['title'],
                    'transfer_date' => $today,
                    'reason' => 'Guest upgraded mid-stay',
                    'old_total_cents' => (int) round($rA['rate'] * 3 * 100),
                    'seg1_total_cents' => (int) round($rA['rate'] * 100),
                    'seg2_total_cents' => (int) round($rB['rate'] * 2 * 100),
                    'combined_total_cents' => (int) round(($rA['rate'] + $rB['rate'] * 2) * 100),
                    'delta_cents' => (int) round((($rB['rate'] - $rA['rate']) * 2) * 100),
                    'by' => 'Reception Demo',
                    'at' => $now - 3600,
                ]],
            ]);
        } else {
            // Preserve any extra linked bookings (e.g. extended stays added during testing).
            $ids = array_values(array_unique(array_filter(array_map('intval', $existingTrGroup['booking_ids'] ?? []))));
            foreach ([$trSeg1, $trSeg2] as $tid) {
                if ($tid > 0 && !in_array($tid, $ids, true)) {
                    $ids[] = $tid;
                }
            }
            $existingTrGroup['booking_ids'] = $ids;
            if (empty($existingTrGroup['or_number'])) {
                $existingTrGroup['or_number'] = $trOr;
            }
            $store->set('pms_transfer', 'TR-DEMO', $existingTrGroup);
        }

        // 6. Recent Historical Bookings (Revenue Reports & Charts)
        $history = [
            ['ref' => 'DEMO-H01', 'off' => -14, 'nt' => 3, 'r' => $rA, 'm' => 'xendit', 'src' => 'website', 'fn' => 'Marco', 'ln' => 'Villanueva', 'st' => 'confirmed'],
            ['ref' => 'DEMO-H02', 'off' => -11, 'nt' => 2, 'r' => $rB, 'm' => 'xendit', 'src' => 'website', 'fn' => 'Elena', 'ln' => 'Torres', 'st' => 'confirmed'],
            ['ref' => 'DEMO-H03', 'off' => -9, 'nt' => 4, 'r' => $rA, 'm' => 'transfer', 'src' => 'agency', 'fn' => 'Rafael', 'ln' => 'Gomez', 'st' => 'confirmed'],
            ['ref' => 'DEMO-H04', 'off' => -7, 'nt' => 2, 'r' => $rC, 'm' => 'card', 'src' => 'phone', 'fn' => 'Bianca', 'ln' => 'Navarro', 'st' => 'confirmed'],
            ['ref' => 'DEMO-H05', 'off' => -5, 'nt' => 3, 'r' => $rB, 'm' => 'cash', 'src' => 'walk_in', 'fn' => 'Miguel', 'ln' => 'Soriano', 'st' => 'confirmed'],
            ['ref' => 'DEMO-H06', 'off' => -4, 'nt' => 2, 'r' => $rA, 'm' => 'xendit', 'src' => 'website', 'fn' => 'Trisha', 'ln' => 'Mercado', 'st' => 'cancelled'],
        ];
        foreach ($history as $h) {
            $tot = $h['r']['rate'] * $h['nt'];
            $hid = $seedBooking([
                'ref' => $h['ref'],
                'status' => $h['st'],
                'source' => $h['src'],
                'arrival' => Stay::addDays($today, $h['off']),
                'departure' => Stay::addDays($today, $h['off'] + $h['nt']),
                'room' => $h['r'],
                'unit' => 1,
                'paid' => $h['st'] === 'confirmed' ? $tot : 0,
                'pay_method' => $h['m'],
                'first' => $h['fn'],
                'last' => $h['ln'],
                'email' => strtolower($h['fn'] . '.' . $h['ln']) . '@demo.local',
                'cancel_date' => $h['st'] === 'cancelled' ? ($now - 86400 * 5) : null,
                'payments' => $h['st'] === 'confirmed' ? [[
                    'method' => $h['m'],
                    'amount' => $tot,
                    'provider_ref' => $h['m'] === 'xendit' ? ('xnd-' . strtolower($h['ref'])) : null,
                    'tx_ref' => $h['m'] === 'xendit' ? ('GCASH-' . $h['ref']) : null,
                    'note' => 'Historical demo collection (' . strtoupper($h['m']) . ')',
                    'date' => $now + ($h['off'] * 86400),
                ]] : [],
            ]);
            if ($h['st'] === 'confirmed') {
                $hOps = $ops->getStayOps($hid);
                $hOps['stage'] = PmsOperationsService::STAGE_CHECKED_OUT;
                $hOps['checked_out_at'] = $now + (($h['off'] + $h['nt']) * 86400);
                $ops->saveStayOps($hid, $hOps);
                $ops->ensureOrNumber($hid);
            }
        }

        // 7. Realistic Housekeeping Board Mix
        $ops->setHousekeeping($rA['id'], $pickUnit($rA, 1), PmsOperationsService::HK_INSPECTED, 'Maria S.', 'Supervisor verified — VIP ready', 'Reception Demo');
        $ops->setHousekeeping($rA['id'], $pickUnit($rA, 3), PmsOperationsService::HK_DIRTY, 'Ate Rosa', 'Auto-marked dirty on room transfer (DEMO-TR01 → DEMO-TR02)', 'Reception Demo');
        if ($rC['stock'] >= 2) {
            $ops->setHousekeeping($rC['id'], 2, PmsOperationsService::HK_OOO, 'Kuya Ben', 'AC filter deep-clean & maintenance', 'Reception Demo');
        } else {
            $ops->setHousekeeping($rB['id'], $pickUnit($rB, 1), PmsOperationsService::HK_CLEAN, 'Ate Rosa', 'Sanitized and ready for check-in', 'Reception Demo');
        }

        return [
            'ok' => true,
            'created' => $createdCount,
            'total' => self::count($db),
            'hotel' => (string) $hotel['title'],
            'currency' => $currency,
            'transferOr' => $trOr,
        ];
    }
}
