<?php

namespace DevCarl\Extensions\Multiresorts\Services;

use DevCarl\Common\Services\OptionStore;
use DevCarl\Extensions\Multiresorts\Booking\BookingEditService;
use DevCarl\Extensions\Multiresorts\Booking\BookingEditor;
use DevCarl\Extensions\Multiresorts\Booking\BookingStatus;
use DevCarl\Extensions\Multiresorts\Booking\RoomUnits;
use DevCarl\Extensions\Multiresorts\Booking\SearchService;
use DevCarl\Extensions\Multiresorts\Payments\PaymentMethod;
use DevCarl\Extensions\Multiresorts\Pricing\Stay;
use DevCarl\Extensions\Multiresorts\Repositories\BookingRepository;
use DevCarl\Extensions\Multiresorts\Repositories\PlanningRepository;

/**
 * Mid-stay (split-stay) room transfer engine (zero database migrations).
 *
 * Splits an existing multi-night reservation on a chosen transfer date into
 * two linked bookings sharing one transfer_group and Official Receipt number
 * (OR-YYYY-NNNNN):
 *  - Segment 1 (original booking): shortened to arrival -> transferDate (keeps existing payments).
 *  - Segment 2 (new linked booking): transferDate -> originalDeparture in the new room/rate.
 *
 * Because both segments are real bookings, the 60-day Planning Grid, availability
 * checks, iCal exports, Revenue Reports, and Housekeeping Board all stay exact
 * with zero double-booking or duplicate payment counts.
 */
final class RoomTransferService
{
    private const GROUP_SCOPE = 'pms_transfer';

    /** @var \PDO */
    private $db;
    /** @var int */
    private $lang;
    /** @var OptionStore */
    private $store;
    /** @var PmsOperationsService */
    private $ops;
    /** @var BookingRepository */
    private $bookings;

    public function __construct($db, ?int $lang = null)
    {
        $this->db = $db;
        $this->lang = $lang ?? (defined('PMS_DEFAULT_LANG') ? (int) PMS_DEFAULT_LANG : 2);
        $this->store = new OptionStore($db);
        $this->ops = new PmsOperationsService($db);
        $this->bookings = new BookingRepository($db);
    }

    /**
     * Valid mid-stay transfer dates strictly between check-in and check-out.
     *
     * @return string[]
     */
    public function validDates(array $booking): array
    {
        if (
            ($booking['status'] ?? '') === BookingStatus::CANCELLED
            || ($booking['id_calendar'] ?? null) !== null
            || empty($booking['rooms'])
        ) {
            return [];
        }
        $arrival = gmdate('Y-m-d', (int) ($booking['arrival'] ?? 0));
        $departure = gmdate('Y-m-d', (int) ($booking['departure'] ?? 0));
        if (!Stay::isDate($arrival) || !Stay::isDate($departure) || Stay::daysBetween($arrival, $departure) < 2) {
            return [];
        }
        $dates = [];
        $cursor = Stay::addDays($arrival, 1);
        while ($cursor < $departure) {
            $dates[] = $cursor;
            $cursor = Stay::addDays($cursor, 1);
        }
        return $dates;
    }

    /**
     * Picks the most helpful default transfer date (tomorrow if guest stay is active).
     */
    public function defaultTransferDate(array $booking, ?string $today = null): ?string
    {
        $dates = $this->validDates($booking);
        if ($dates === []) {
            return null;
        }
        $today = $today ?? Stay::today();
        $tomorrow = Stay::addDays($today, 1);
        if (in_array($tomorrow, $dates, true)) {
            return $tomorrow;
        }
        if (in_array($today, $dates, true)) {
            return $today;
        }
        return $dates[0];
    }

    /**
     * Live room transfer quote preview: shortened Segment 1 total, available
     * rooms & units for Segment 2, quoted Segment 2 amounts, and combined delta.
     *
     * @return array<string,mixed>
     */
    public function quote(array $booking, string $transferDate, int $selectedRoomId = 0, int $selectedPlanId = 0, ?float $overrideAmount = null): array
    {
        $validDates = $this->validDates($booking);
        if (!in_array($transferDate, $validDates, true)) {
            throw new \InvalidArgumentException('Choose a valid transfer date strictly between check-in and check-out.');
        }

        $hotelId = (int) $booking['id_hotel'];
        $arrival = gmdate('Y-m-d', (int) $booking['arrival']);
        $departure = gmdate('Y-m-d', (int) $booking['departure']);
        $seg1Nights = Stay::daysBetween($arrival, $transferDate);
        $seg2Nights = Stay::daysBetween($transferDate, $departure);

        $editService = new BookingEditService($this->db, $this->lang);
        $standardTitle = $editService->standardTitle((int) ($booking['lang'] ?: $this->lang));
        $hotelData = $editService->hotel($hotelId);

        // Compute shortened Segment 1 preview (using exact BookingEditor math).
        $seg1Draft = $this->draftFromBooking($booking, $arrival, $transferDate, null);
        $seg1Eval = $editService->evaluate($hotelId, $seg1Draft, (int) $booking['id'], $standardTitle);
        $seg1TotalCents = (int) ($seg1Eval['priced']['total'] ?? 0);
        $oldTotalCents = (int) round(((float) ($booking['total'] ?? 0)) * 100);

        // Available rooms & physical units for Segment 2.
        $seg2StartTs = self::utcTimestamp($transferDate);
        $seg2EndTs = self::utcTimestamp($departure);
        $roomIds = array_keys($hotelData['rooms']);
        $occupied = $this->bookings->occupiedUnits($roomIds, $seg2StartTs, $seg2EndTs, 0);

        $primaryRoom = $booking['rooms'][0] ?? [];
        $adults = max(1, (int) ($primaryRoom['adults'] ?? ($booking['adults'] ?? 1)));
        $agesRaw = trim((string) ($primaryRoom['children_ages'] ?? ''));
        $ages = $agesRaw === '' ? [] : array_values(array_filter(array_map('intval', explode(',', $agesRaw)), static fn($a) => $a >= 0 && $a <= Stay::MAX_CHILD_AGE));

        $search = new SearchService($this->db, $this->lang);
        $context = $search->context($hotelId, $transferDate, $departure);
        $stay = Stay::create($transferDate, $departure, $adults, $ages, $transferDate);

        $roomsOut = [];
        foreach ($hotelData['rooms'] as $rId => $room) {
            $unitMap = $room['units'] ?? RoomUnits::names((int) $room['stock'], (string) ($room['unit_names'] ?? ''));
            $takenUnits = $occupied[$rId] ?? [];
            $freeUnits = [];
            foreach ($unitMap as $unitNum => $unitName) {
                if (!in_array((int) $unitNum, $takenUnits, true)) {
                    $freeUnits[] = ['unit' => (int) $unitNum, 'name' => (string) $unitName];
                }
            }
            $quote = $search->quoteRoom($context, $stay, (int) $rId, $standardTitle);
            $plans = [];
            foreach ($quote !== null ? $quote->offers : [] as $offer) {
                $plans[] = [
                    'id' => (int) $offer->plan->id,
                    'title' => (string) $offer->plan->title,
                    'totalCents' => (int) $offer->total,
                    'roomAmountCents' => (int) $offer->roomAmount,
                ];
            }
            if ($plans === []) {
                $plans[] = [
                    'id' => 0,
                    'title' => $standardTitle,
                    'totalCents' => 0,
                    'roomAmountCents' => 0,
                ];
            }
            $roomsOut[] = [
                'id' => (int) $rId,
                'title' => (string) $room['title'],
                'stock' => (int) $room['stock'],
                'freeCount' => count($freeUnits),
                'freeUnits' => $freeUnits,
                'plans' => $plans,
            ];
        }

        // Calculate selected Segment 2 preview if a room is chosen.
        $seg2TotalCents = null;
        if ($selectedRoomId > 0 && isset($hotelData['rooms'][$selectedRoomId])) {
            $seg2Draft = $this->buildSegment2Draft(
                $booking,
                $transferDate,
                $departure,
                $selectedRoomId,
                null,
                $selectedPlanId,
                $overrideAmount,
                ''
            );
            $seg2Eval = $editService->evaluate($hotelId, $seg2Draft, 0, $standardTitle);
            $seg2TotalCents = (int) ($seg2Eval['priced']['total'] ?? 0);
        }

        $combinedCents = $seg2TotalCents !== null ? ($seg1TotalCents + $seg2TotalCents) : null;
        $deltaCents = $combinedCents !== null ? ($combinedCents - $oldTotalCents) : null;

        return [
            'transferDate' => $transferDate,
            'arrival' => $arrival,
            'departure' => $departure,
            'seg1Nights' => $seg1Nights,
            'seg2Nights' => $seg2Nights,
            'oldTotalCents' => $oldTotalCents,
            'seg1TotalCents' => $seg1TotalCents,
            'seg2TotalCents' => $seg2TotalCents,
            'combinedTotalCents' => $combinedCents,
            'deltaCents' => $deltaCents,
            'rooms' => $roomsOut,
        ];
    }

    /**
     * Executes a mid-stay room transfer: shortens Booking #1, creates linked
     * Booking #2 in the new room/rate, shares OR number & transfer group,
     * transitions Front Desk stage if checked in, and marks vacated units Dirty.
     *
     * @return array<string,mixed>
     */
    public function execute(
        array $booking,
        string $transferDate,
        int $newRoomId,
        ?int $newUnit,
        int $newRatePlanId,
        ?float $overrideAmount,
        bool $markOldDirty,
        string $reason,
        string $actor
    ): array {
        $validDates = $this->validDates($booking);
        if (!in_array($transferDate, $validDates, true)) {
            throw new \RuntimeException('Invalid transfer date. Choose a date between check-in and check-out.');
        }

        $bookingId = (int) $booking['id'];
        $hotelId = (int) $booking['id_hotel'];
        $arrival = gmdate('Y-m-d', (int) $booking['arrival']);
        $departure = gmdate('Y-m-d', (int) $booking['departure']);
        $oldTotalCents = (int) round(((float) ($booking['total'] ?? 0)) * 100);
        $oldRoomTitle = trim((string) ($booking['rooms'][0]['room_title'] ?? 'Room'));
        $oldUnitsSnapshot = [];
        foreach ($booking['rooms'] ?? [] as $r) {
            $oldUnitsSnapshot[] = [
                'id_room' => (int) ($r['id_room'] ?? 0),
                'unit' => isset($r['unit']) ? (int) $r['unit'] : 0,
                'title' => (string) ($r['room_title'] ?? ''),
            ];
        }

        $editService = new BookingEditService($this->db, $this->lang);
        $standardTitle = $editService->standardTitle((int) ($booking['lang'] ?: $this->lang));
        $hotelData = $editService->hotel($hotelId);
        if (!isset($hotelData['rooms'][$newRoomId])) {
            throw new \RuntimeException('Selected room type does not belong to this property.');
        }

        // 1. Validate Segment 2 first so we fail cleanly before mutating Booking #1.
        $seg2Draft = $this->buildSegment2Draft(
            $booking,
            $transferDate,
            $departure,
            $newRoomId,
            $newUnit,
            $newRatePlanId,
            $overrideAmount,
            $reason
        );
        $seg2Eval = $editService->evaluate($hotelId, $seg2Draft, 0, $standardTitle);
        if (!empty($seg2Eval['errors'])) {
            $firstErr = reset($seg2Eval['errors']);
            throw new \RuntimeException('Cannot transfer into selected room/unit: ' . $this->friendlyError((string) $firstErr));
        }

        // 2. Validate Segment 1 (shortened original booking).
        $noteSuffix = "\n[Transfer] Shortened to " . $transferDate . ' (guest transferred to ' . ($hotelData['rooms'][$newRoomId]['title'] ?? 'new room') . ').'
            . ($reason !== '' ? ' Reason: ' . $reason : '');
        $seg1Draft = $this->draftFromBooking($booking, $arrival, $transferDate, $noteSuffix);
        $seg1Eval = $editService->evaluate($hotelId, $seg1Draft, $bookingId, $standardTitle);
        if (!empty($seg1Eval['errors'])) {
            $firstErr = reset($seg1Eval['errors']);
            throw new \RuntimeException('Cannot shorten original stay: ' . $this->friendlyError((string) $firstErr));
        }

        // 3. Persist Segment 1 (shortened) and Segment 2 (new linked booking).
        $editService->save($hotelId, $seg1Draft, $seg1Eval, $booking, $standardTitle);
        $created = $editService->save($hotelId, $seg2Draft, $seg2Eval, null, $standardTitle);
        $newBookingId = (int) $created['id'];
        $newReference = (string) $created['reference'];

        $seg1TotalCents = (int) ($seg1Eval['priced']['total'] ?? 0);
        $seg2TotalCents = (int) ($seg2Eval['priced']['total'] ?? 0);
        $newCombinedCents = $seg1TotalCents + $seg2TotalCents;
        $deltaCents = $newCombinedCents - $oldTotalCents;

        // 4. Link both bookings in a shared transfer group with one OR number.
        $orNumber = $this->ops->ensureOrNumber($bookingId);
        $ops1 = $this->ops->getStayOps($bookingId);
        $groupId = !empty($ops1['transfer_group']) ? (string) $ops1['transfer_group'] : ('TR-' . $bookingId);
        $ops1['transfer_group'] = $groupId;
        $ops1['or_number'] = $orNumber;

        $ops2 = $this->ops->getStayOps($newBookingId);
        $ops2['transfer_group'] = $groupId;
        $ops2['or_number'] = $orNumber;
        if (!empty($ops1['precheckin'])) {
            $ops2['precheckin'] = $ops1['precheckin'];
        }

        // If guest is already checked in on Segment 1, move active status to Segment 2.
        $now = time();
        if (($ops1['stage'] ?? '') === PmsOperationsService::STAGE_CHECKED_IN) {
            $ops1['stage'] = PmsOperationsService::STAGE_CHECKED_OUT;
            $ops1['checked_out_at'] = $now;
            $ops1['checked_out_by'] = $actor . ' (room transfer)';
            $ops2['stage'] = PmsOperationsService::STAGE_CHECKED_IN;
            $ops2['checked_in_at'] = $now;
            $ops2['checked_in_by'] = $actor . ' (room transfer)';
        }

        $this->ops->saveStayOps($bookingId, $ops1);
        $this->ops->saveStayOps($newBookingId, $ops2);

        $groupData = $this->store->get(self::GROUP_SCOPE, $groupId, null);
        if (!is_array($groupData)) {
            $groupData = [
                'group_id' => $groupId,
                'or_number' => $orNumber,
                'booking_ids' => [$bookingId],
                'history' => [],
            ];
        }
        if (!in_array($bookingId, $groupData['booking_ids'], true)) {
            $groupData['booking_ids'][] = $bookingId;
        }
        if (!in_array($newBookingId, $groupData['booking_ids'], true)) {
            $groupData['booking_ids'][] = $newBookingId;
        }
        $groupData['or_number'] = $orNumber;

        $newRoomTitle = (string) ($hotelData['rooms'][$newRoomId]['title'] ?? 'Room');
        $assignedUnit = $seg2Eval['units'][0] ?? null;
        $newUnitLabel = $assignedUnit !== null
            ? (string) ($hotelData['rooms'][$newRoomId]['units'][$assignedUnit] ?? ('#' . $assignedUnit))
            : 'To place';

        $groupData['history'][] = [
            'from_booking_id' => $bookingId,
            'from_reference' => (string) $booking['reference'],
            'to_booking_id' => $newBookingId,
            'to_reference' => $newReference,
            'from_room' => $oldRoomTitle,
            'to_room' => $newRoomTitle . ($newUnitLabel !== '' ? ' · ' . $newUnitLabel : ''),
            'transfer_date' => $transferDate,
            'reason' => mb_substr(trim($reason), 0, 250),
            'old_total_cents' => $oldTotalCents,
            'seg1_total_cents' => $seg1TotalCents,
            'seg2_total_cents' => $seg2TotalCents,
            'combined_total_cents' => $newCombinedCents,
            'delta_cents' => $deltaCents,
            'by' => $actor,
            'at' => $now,
        ];
        $this->store->set(self::GROUP_SCOPE, $groupId, $groupData);

        // 5. Mark vacated room unit(s) as Dirty on the Housekeeping Board.
        $markedDirty = [];
        if ($markOldDirty) {
            foreach ($oldUnitsSnapshot as $u) {
                if ($u['id_room'] > 0 && $u['unit'] > 0) {
                    $this->ops->setHousekeeping(
                        $u['id_room'],
                        $u['unit'],
                        PmsOperationsService::HK_DIRTY,
                        '',
                        'Auto-marked dirty on room transfer (' . $booking['reference'] . ' → ' . $newReference . ')',
                        $actor
                    );
                    $markedDirty[] = $u['title'] . ' #' . $u['unit'];
                }
            }
        }

        return [
            'groupId' => $groupId,
            'fromBookingId' => $bookingId,
            'fromReference' => (string) $booking['reference'],
            'toBookingId' => $newBookingId,
            'toReference' => $newReference,
            'transferDate' => $transferDate,
            'newRoomTitle' => $newRoomTitle,
            'newUnitLabel' => $newUnitLabel,
            'oldTotalCents' => $oldTotalCents,
            'seg1TotalCents' => $seg1TotalCents,
            'seg2TotalCents' => $seg2TotalCents,
            'combinedTotalCents' => $newCombinedCents,
            'deltaCents' => $deltaCents,
            'orNumber' => $orNumber,
            'markedDirty' => $markedDirty,
        ];
    }

    /**
     * Loads the combined linked-stay summary for a transferred booking, or null
     * if the booking is a standalone (non-transferred) reservation.
     *
     * @return array<string,mixed>|null
     */
    public function groupSummary(int $bookingId): ?array
    {
        $ops = $this->ops->getStayOps($bookingId);
        $groupId = (string) ($ops['transfer_group'] ?? '');
        if ($groupId === '') {
            return null;
        }
        $groupData = $this->store->get(self::GROUP_SCOPE, $groupId, null);
        $segIds = is_array($groupData) ? array_values(array_unique(array_filter(array_map('intval', $groupData['booking_ids'] ?? [])))) : [];

        // Self-heal if any linked booking (e.g. an extension) carries this transfer_group
        // in pms_ops but is missing from pms_transfer.<group>.booking_ids.
        $healed = false;
        if (!in_array($bookingId, $segIds, true)) {
            $segIds[] = $bookingId;
            $healed = true;
        }
        $allOps = $this->store->all('pms_ops');
        foreach ($allOps as $key => $val) {
            if (!str_starts_with((string) $key, 'stay_') || !is_array($val)) {
                continue;
            }
            if ((string) ($val['transfer_group'] ?? '') !== $groupId || !empty($val['archived_at'])) {
                continue;
            }
            $linkedId = (int) substr((string) $key, 5);
            if ($linkedId > 0 && !in_array($linkedId, $segIds, true)) {
                $segIds[] = $linkedId;
                $healed = true;
            }
        }
        if (count($segIds) < 2) {
            return null;
        }
        if ($healed && is_array($groupData)) {
            $groupData['booking_ids'] = $segIds;
            $this->store->set(self::GROUP_SCOPE, $groupId, $groupData);
        }

        $segments = [];
        $allCharges = [];
        $baseTotalCents = 0;
        $folioCents = 0;
        $paidCents = 0;
        $totalNights = 0;
        $scPwd = null;
        $orNumber = (string) ($groupData['or_number'] ?? ($ops['or_number'] ?? ''));

        $unitNamesCache = [];
        $planningRepo = new PlanningRepository($this->db);

        foreach ($segIds as $segId) {
            $row = $this->bookings->find($segId);
            if ($row === null) {
                continue;
            }
            $segOps = $this->ops->getStayOps($segId);
            if ($orNumber === '' && !empty($segOps['or_number'])) {
                $orNumber = (string) $segOps['or_number'];
            }
            if ($scPwd === null && is_array($segOps['sc_pwd'] ?? null) && !empty($segOps['sc_pwd']['enabled'])) {
                $scPwd = $segOps['sc_pwd'];
            }
            $segBaseCents = (int) round(((float) ($row['total'] ?? 0)) * 100);
            $segPaidCents = (int) round(((float) ($row['paid'] ?? 0)) * 100);
            $segFolioCents = 0;
            foreach ($segOps['folio'] ?? [] as $chg) {
                $chgCopy = $chg;
                $chgCopy['booking_ref'] = (string) $row['reference'];
                $allCharges[] = $chgCopy;
                $segFolioCents += (int) ($chg['amount_cents'] ?? 0);
            }

            $baseTotalCents += $segBaseCents;
            $folioCents += $segFolioCents;
            $paidCents += $segPaidCents;
            $totalNights += (int) ($row['nights'] ?? 0);

            $hId = (int) ($row['id_hotel'] ?? 0);
            if (!isset($unitNamesCache[$hId])) {
                $unitNamesCache[$hId] = [];
                foreach ($planningRepo->rooms($hId, $this->lang) as $rm) {
                    $unitNamesCache[$hId][(int) $rm['id']] = RoomUnits::names((int) $rm['stock'], (string) ($rm['unit_names'] ?? ''));
                }
            }
            $roomLabels = [];
            foreach ($row['rooms'] ?? [] as $rm) {
                $rId = (int) ($rm['id_room'] ?? 0);
                $uNum = isset($rm['unit']) ? (int) $rm['unit'] : 0;
                $uLabel = ($uNum > 0 && isset($unitNamesCache[$hId][$rId][$uNum]))
                    ? ' · ' . $unitNamesCache[$hId][$rId][$uNum]
                    : '';
                $roomLabels[] = (string) ($rm['room_title'] ?? 'Room') . $uLabel;
            }

            $segments[] = [
                'id' => $segId,
                'reference' => (string) $row['reference'],
                'arrival' => gmdate('Y-m-d', (int) $row['arrival']),
                'departure' => gmdate('Y-m-d', (int) $row['departure']),
                'nights' => (int) ($row['nights'] ?? 0),
                'status' => (string) ($row['status'] ?? ''),
                'stage' => (string) ($segOps['stage'] ?? PmsOperationsService::STAGE_EXPECTED),
                'rooms' => $row['rooms'] ?? [],
                'services' => $row['services'] ?? [],
                'activities' => $row['activities'] ?? [],
                'roomLabels' => $roomLabels,
                'totalCents' => $segBaseCents,
                'paidCents' => $segPaidCents,
                'folioCents' => $segFolioCents,
                'isCurrent' => $segId === $bookingId,
            ];
        }

        usort($segments, static fn($a, $b) => [$a['arrival'], $a['id']] <=> [$b['arrival'], $b['id']]);
        if (count($segments) < 2) {
            return null;
        }

        // Combined PH VAT / RA 9994 / RA 10754 SC/PWD calculation.
        $grossCents = $baseTotalCents + $folioCents;
        $vatExemptCents = 0;
        $scPwdDiscountCents = 0;
        $vatableSalesCents = (int) round($grossCents / 1.12);
        $vatAmountCents = $grossCents - $vatableSalesCents;

        if (is_array($scPwd) && !empty($scPwd['enabled'])) {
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
            'groupId' => $groupId,
            'orNumber' => $orNumber,
            'firstArrival' => $segments[0]['arrival'],
            'lastDeparture' => $segments[count($segments) - 1]['departure'],
            'totalNights' => $totalNights,
            'segments' => $segments,
            'charges' => $allCharges,
            'scPwd' => $scPwd,
            'baseTotalCents' => $baseTotalCents,
            'folioCents' => $folioCents,
            'grossCents' => $grossCents,
            'vatableSalesCents' => $vatableSalesCents,
            'vatAmountCents' => $vatAmountCents,
            'vatExemptCents' => $vatExemptCents,
            'scPwdDiscountCents' => $scPwdDiscountCents,
            'finalTotalCents' => $finalTotalCents,
            'paidCents' => $paidCents,
            'balanceCents' => max(0, $finalTotalCents - $paidCents),
            'history' => $groupData['history'] ?? [],
        ];
    }

    /**
     * Builds a BookingEditor draft from an existing booking, updating check-out date.
     */
    private function draftFromBooking(array $booking, string $arrival, string $departure, ?string $appendNote): array
    {
        $rooms = [];
        foreach ($booking['rooms'] ?? [] as $line) {
            $rooms[] = [
                'line' => (int) ($line['id'] ?? 0),
                'id_room' => (int) ($line['id_room'] ?? 0),
                'unit' => isset($line['unit']) && (int) $line['unit'] > 0 ? (int) $line['unit'] : BookingEditor::UNIT_NONE,
                'id_rate_plan' => (int) ($line['id_rate_plan'] ?? 0),
                'adults' => max(1, (int) ($line['adults'] ?? 1)),
                'ages' => trim((string) ($line['children_ages'] ?? '')),
                'amount' => '', // Re-price cleanly at the booking's rate plan for the shortened nights.
            ];
        }
        $services = [];
        foreach ($booking['services'] ?? [] as $svc) {
            $services[] = [
                'id_service' => (int) ($svc['id_service'] ?? 0),
                'quantity' => max(1, (int) ($svc['quantity'] ?? 1)),
                'title' => (string) ($svc['title'] ?? ''),
                'amount' => (string) ($svc['amount'] ?? ''),
            ];
        }
        $input = [
            'arrival' => $arrival,
            'departure' => $departure,
            'source' => (string) ($booking['source'] ?? 'website'),
            'status' => (string) ($booking['status'] ?? BookingStatus::CONFIRMED),
            'payment_method' => (string) ($booking['payment_method'] ?? PaymentMethod::ARRIVAL),
            'discount' => (string) ($booking['discount_amount'] ?? '0'),
            'due_now' => '',
            'lang' => (int) ($booking['lang'] ?? $this->lang),
            'comments' => (string) ($booking['comments'] ?? ''),
            'notes' => trim((string) ($booking['notes'] ?? '') . ($appendNote ?? '')),
            'rooms' => $rooms,
            'services' => $services,
        ];
        foreach (BookingEditor::GUEST_FIELDS as $field => $limit) {
            $input[$field] = (string) ($booking[$field] ?? '');
        }
        [$draft] = BookingEditor::read($input, $booking['activities'] ?? []);
        return $draft;
    }

    /**
     * Builds the draft for the new linked Segment 2 booking in the transferred room.
     */
    private function buildSegment2Draft(
        array $booking,
        string $transferDate,
        string $departure,
        int $newRoomId,
        ?int $newUnit,
        int $newRatePlanId,
        ?float $overrideAmount,
        string $reason
    ): array {
        $primaryRoom = $booking['rooms'][0] ?? [];
        $adults = max(1, (int) ($primaryRoom['adults'] ?? ($booking['adults'] ?? 1)));
        $ages = trim((string) ($primaryRoom['children_ages'] ?? ''));

        $input = [
            'arrival' => $transferDate,
            'departure' => $departure,
            'source' => (string) ($booking['source'] ?? 'walk_in'),
            'status' => BookingStatus::CONFIRMED,
            'payment_method' => (string) ($booking['payment_method'] ?? PaymentMethod::ARRIVAL),
            'discount' => '0',
            'due_now' => '0',
            'lang' => (int) ($booking['lang'] ?? $this->lang),
            'comments' => (string) ($booking['comments'] ?? ''),
            'notes' => '[Transfer] Transferred from ' . ($booking['reference'] ?? '') . ' on ' . $transferDate . '.'
                . ($reason !== '' ? ' Reason: ' . trim($reason) : ''),
            'rooms' => [[
                'line' => 0,
                'id_room' => $newRoomId,
                'unit' => ($newUnit !== null && $newUnit > 0) ? (string) $newUnit : BookingEditor::UNIT_AUTO,
                'id_rate_plan' => max(0, $newRatePlanId),
                'adults' => $adults,
                'ages' => $ages,
                'amount' => ($overrideAmount !== null && $overrideAmount > 0) ? number_format($overrideAmount, 2, '.', '') : '',
            ]],
            'services' => [],
        ];
        foreach (BookingEditor::GUEST_FIELDS as $field => $limit) {
            $input[$field] = (string) ($booking[$field] ?? '');
        }
        if ($input['lastname'] === '' && $input['company'] === '') {
            $input['lastname'] = $input['firstname'] !== '' ? $input['firstname'] : 'Guest';
        }
        [$draft] = BookingEditor::read($input, []);
        return $draft;
    }

    private function friendlyError(string $key): string
    {
        $map = [
            'MR_ERROR_ROOM_TAKEN' => 'That room unit is already booked over the remaining nights.',
            'MR_ERROR_ROOM_TYPE' => 'Invalid room type selected.',
            'MR_ERROR_RATE_PLAN' => 'Invalid rate plan selected.',
            'MR_ERROR_NO_RATE' => 'No rate configured for those dates — enter a custom transfer amount.',
            'MR_ERROR_NIGHTS' => 'Check-out must follow check-in.',
        ];
        return $map[$key] ?? $key;
    }

    /**
     * Checks whether a booking is eligible for stay extension.
     */
    public function canExtend(array $booking): bool
    {
        if (
            ($booking['status'] ?? '') === BookingStatus::CANCELLED
            || ($booking['id_calendar'] ?? null) !== null
            || empty($booking['rooms'])
        ) {
            return false;
        }
        $arrival = gmdate('Y-m-d', (int) ($booking['arrival'] ?? 0));
        $departure = gmdate('Y-m-d', (int) ($booking['departure'] ?? 0));
        return Stay::isDate($arrival) && Stay::isDate($departure)
            && Stay::daysBetween($arrival, $departure) < Stay::MAX_NIGHTS;
    }

    /**
     * Live quote for extending a booking to a later check-out date:
     * checks if the current room unit(s) remain free for the extra night(s),
     * computes the in-place extended total, and returns available alternative
     * rooms/units in case the current unit is already booked (or staff wants
     * to switch rooms for the extension nights).
     *
     * @return array<string,mixed>
     */
    public function quoteExtension(
        array $booking,
        string $newDeparture,
        bool $switchRoom = false,
        int $newRoomId = 0,
        int $newPlanId = 0,
        ?float $overrideAmount = null
    ): array {
        if (!$this->canExtend($booking)) {
            throw new \InvalidArgumentException('This booking cannot be extended.');
        }
        $arrival = gmdate('Y-m-d', (int) $booking['arrival']);
        $oldDeparture = gmdate('Y-m-d', (int) $booking['departure']);
        if (!Stay::isDate($newDeparture) || $newDeparture <= $oldDeparture) {
            throw new \InvalidArgumentException('New check-out date must be after ' . $oldDeparture . '.');
        }
        $totalNights = Stay::daysBetween($arrival, $newDeparture);
        if ($totalNights > Stay::MAX_NIGHTS) {
            throw new \InvalidArgumentException('Maximum stay length is ' . Stay::MAX_NIGHTS . ' nights.');
        }
        $addedNights = Stay::daysBetween($oldDeparture, $newDeparture);
        $bookingId = (int) $booking['id'];
        $hotelId = (int) $booking['id_hotel'];
        $oldTotalCents = (int) round(((float) ($booking['total'] ?? 0)) * 100);

        $editService = new BookingEditService($this->db, $this->lang);
        $standardTitle = $editService->standardTitle((int) ($booking['lang'] ?: $this->lang));
        $hotelData = $editService->hotel($hotelId);

        // Check if current physical unit(s) are free over [oldDeparture, newDeparture).
        $extStartTs = self::utcTimestamp($oldDeparture);
        $extEndTs = self::utcTimestamp($newDeparture);
        $roomIds = array_keys($hotelData['rooms']);
        $occupied = $this->bookings->occupiedUnits($roomIds, $extStartTs, $extEndTs, $bookingId);

        $sameUnitFree = true;
        foreach ($booking['rooms'] ?? [] as $rm) {
            $rId = (int) ($rm['id_room'] ?? 0);
            $unit = isset($rm['unit']) ? (int) $rm['unit'] : 0;
            if ($unit > 0 && in_array($unit, $occupied[$rId] ?? [], true)) {
                $sameUnitFree = false;
                break;
            }
        }

        // Compute in-place extended total (when extending same booking).
        $inPlaceDraft = $this->draftFromBooking($booking, $arrival, $newDeparture, null);
        if ($overrideAmount !== null && $overrideAmount > 0 && !empty($inPlaceDraft['rooms'])) {
            $oldRoomAmt = (float) ($booking['rooms'][0]['amount'] ?? 0);
            $inPlaceDraft['rooms'][0]['amount'] = (int) round(($oldRoomAmt + $overrideAmount) * 100);
        }
        $inPlaceEval = $editService->evaluate($hotelId, $inPlaceDraft, $bookingId, $standardTitle);
        $inPlaceTotalCents = (int) ($inPlaceEval['priced']['total'] ?? $oldTotalCents);
        $inPlaceDeltaCents = $inPlaceTotalCents - $oldTotalCents;

        // Build available rooms/units for the extension window [oldDeparture, newDeparture).
        $primaryRoom = $booking['rooms'][0] ?? [];
        $adults = max(1, (int) ($primaryRoom['adults'] ?? ($booking['adults'] ?? 1)));
        $agesRaw = trim((string) ($primaryRoom['children_ages'] ?? ''));
        $ages = $agesRaw === '' ? [] : array_values(array_filter(array_map('intval', explode(',', $agesRaw)), static fn($a) => $a >= 0 && $a <= Stay::MAX_CHILD_AGE));

        $search = new SearchService($this->db, $this->lang);
        $context = $search->context($hotelId, $oldDeparture, $newDeparture);
        $stay = Stay::create($oldDeparture, $newDeparture, $adults, $ages, $oldDeparture);

        $roomsOut = [];
        foreach ($hotelData['rooms'] as $rId => $room) {
            $unitMap = $room['units'] ?? RoomUnits::names((int) $room['stock'], (string) ($room['unit_names'] ?? ''));
            $takenUnits = $occupied[$rId] ?? [];
            $freeUnits = [];
            foreach ($unitMap as $unitNum => $unitName) {
                if (!in_array((int) $unitNum, $takenUnits, true)) {
                    $freeUnits[] = ['unit' => (int) $unitNum, 'name' => (string) $unitName];
                }
            }
            $quote = $search->quoteRoom($context, $stay, (int) $rId, $standardTitle);
            $plans = [];
            foreach ($quote !== null ? $quote->offers : [] as $offer) {
                $plans[] = [
                    'id' => (int) $offer->plan->id,
                    'title' => (string) $offer->plan->title,
                    'totalCents' => (int) $offer->total,
                ];
            }
            if ($plans === []) {
                $plans[] = ['id' => 0, 'title' => $standardTitle, 'totalCents' => 0];
            }
            $roomsOut[] = [
                'id' => (int) $rId,
                'title' => (string) $room['title'],
                'freeCount' => count($freeUnits),
                'freeUnits' => $freeUnits,
                'plans' => $plans,
            ];
        }

        // If switching rooms (either forced by conflict or chosen by staff), compute linked Segment 2 quote.
        $effectiveSwitch = $switchRoom || !$sameUnitFree;
        $newTotalCents = $inPlaceTotalCents;
        $deltaCents = $inPlaceDeltaCents;
        if ($effectiveSwitch && $newRoomId > 0 && isset($hotelData['rooms'][$newRoomId])) {
            $seg2Draft = $this->buildSegment2Draft(
                $booking,
                $oldDeparture,
                $newDeparture,
                $newRoomId,
                null,
                $newPlanId,
                $overrideAmount,
                'Stay extension'
            );
            $seg2Eval = $editService->evaluate($hotelId, $seg2Draft, 0, $standardTitle);
            $extCents = (int) ($seg2Eval['priced']['total'] ?? 0);
            $newTotalCents = $oldTotalCents + $extCents;
            $deltaCents = $extCents;
        }

        return [
            'arrival' => $arrival,
            'oldDeparture' => $oldDeparture,
            'newDeparture' => $newDeparture,
            'addedNights' => $addedNights,
            'totalNights' => $totalNights,
            'sameUnitFree' => $sameUnitFree,
            'switchMode' => $effectiveSwitch,
            'oldTotalCents' => $oldTotalCents,
            'newTotalCents' => $newTotalCents,
            'deltaCents' => $deltaCents,
            'rooms' => $roomsOut,
        ];
    }

    /**
     * Extends a booking to a later check-out date:
     *  - In-place mode: updates the existing booking's departure date & reprices.
     *  - Linked-room mode: creates a linked extension booking [oldDeparture -> newDeparture]
     *    under the same transfer_group and Official Receipt (OR-YYYY-NNNNN).
     *
     * @return array<string,mixed>
     */
    public function executeExtension(
        array $booking,
        string $newDeparture,
        bool $switchRoom,
        int $newRoomId,
        ?int $newUnit,
        int $newPlanId,
        ?float $overrideAmount,
        string $reason,
        string $actor
    ): array {
        if (!$this->canExtend($booking)) {
            throw new \RuntimeException('This booking cannot be extended.');
        }
        $bookingId = (int) $booking['id'];
        $hotelId = (int) $booking['id_hotel'];
        $arrival = gmdate('Y-m-d', (int) $booking['arrival']);
        $oldDeparture = gmdate('Y-m-d', (int) $booking['departure']);
        if (!Stay::isDate($newDeparture) || $newDeparture <= $oldDeparture) {
            throw new \RuntimeException('New check-out date must be after ' . $oldDeparture . '.');
        }
        $addedNights = Stay::daysBetween($oldDeparture, $newDeparture);
        $totalNights = Stay::daysBetween($arrival, $newDeparture);
        if ($totalNights > Stay::MAX_NIGHTS) {
            throw new \RuntimeException('Maximum stay length is ' . Stay::MAX_NIGHTS . ' nights.');
        }

        $oldTotalCents = (int) round(((float) ($booking['total'] ?? 0)) * 100);
        $editService = new BookingEditService($this->db, $this->lang);
        $standardTitle = $editService->standardTitle((int) ($booking['lang'] ?: $this->lang));
        $hotelData = $editService->hotel($hotelId);

        // Mode A: In-place extension on the same room unit(s).
        if (!$switchRoom) {
            $noteSuffix = "\n[Extension] Extended check-out from " . $oldDeparture . ' to ' . $newDeparture
                . ' (+' . $addedNights . ' nt) by ' . $actor . ($reason !== '' ? '. Note: ' . trim($reason) : '');
            $draft = $this->draftFromBooking($booking, $arrival, $newDeparture, $noteSuffix);
            if ($overrideAmount !== null && $overrideAmount > 0 && !empty($draft['rooms'])) {
                $oldRoomAmt = (float) ($booking['rooms'][0]['amount'] ?? 0);
                $draft['rooms'][0]['amount'] = (int) round(($oldRoomAmt + $overrideAmount) * 100);
            }
            $eval = $editService->evaluate($hotelId, $draft, $bookingId, $standardTitle);
            if (!empty($eval['errors'])) {
                $firstErr = reset($eval['errors']);
                throw new \RuntimeException('Cannot extend in place: ' . $this->friendlyError((string) $firstErr) . ' Enable "Switch room for extra night(s)" instead.');
            }
            $editService->save($hotelId, $draft, $eval, $booking, $standardTitle);
            $newTotalCents = (int) ($eval['priced']['total'] ?? $oldTotalCents);
            $orNumber = $this->ops->ensureOrNumber($bookingId);

            // Log extension audit entry inside pms_ops.
            $ops = $this->ops->getStayOps($bookingId);
            $ops['extensions'][] = [
                'old_departure' => $oldDeparture,
                'new_departure' => $newDeparture,
                'added_nights' => $addedNights,
                'old_total_cents' => $oldTotalCents,
                'new_total_cents' => $newTotalCents,
                'delta_cents' => $newTotalCents - $oldTotalCents,
                'reason' => mb_substr(trim($reason), 0, 250),
                'by' => $actor,
                'at' => time(),
            ];
            $this->ops->saveStayOps($bookingId, $ops);

            return [
                'mode' => 'in_place',
                'bookingId' => $bookingId,
                'reference' => (string) $booking['reference'],
                'oldDeparture' => $oldDeparture,
                'newDeparture' => $newDeparture,
                'addedNights' => $addedNights,
                'oldTotalCents' => $oldTotalCents,
                'newTotalCents' => $newTotalCents,
                'deltaCents' => $newTotalCents - $oldTotalCents,
                'orNumber' => $orNumber,
            ];
        }

        // Mode B: Linked room extension starting on original check-out date.
        if (!isset($hotelData['rooms'][$newRoomId])) {
            throw new \RuntimeException('Selected room type does not belong to this property.');
        }
        $seg2Draft = $this->buildSegment2Draft(
            $booking,
            $oldDeparture,
            $newDeparture,
            $newRoomId,
            $newUnit,
            $newPlanId,
            $overrideAmount,
            'Stay extension (+' . $addedNights . ' nt)' . ($reason !== '' ? ' — ' . trim($reason) : '')
        );
        $seg2Eval = $editService->evaluate($hotelId, $seg2Draft, 0, $standardTitle);
        if (!empty($seg2Eval['errors'])) {
            $firstErr = reset($seg2Eval['errors']);
            throw new \RuntimeException('Cannot create extension stay: ' . $this->friendlyError((string) $firstErr));
        }

        $created = $editService->save($hotelId, $seg2Draft, $seg2Eval, null, $standardTitle);
        $newBookingId = (int) $created['id'];
        $newReference = (string) $created['reference'];
        $seg2TotalCents = (int) ($seg2Eval['priced']['total'] ?? 0);
        $combinedCents = $oldTotalCents + $seg2TotalCents;

        $orNumber = $this->ops->ensureOrNumber($bookingId);
        $ops1 = $this->ops->getStayOps($bookingId);
        $groupId = !empty($ops1['transfer_group']) ? (string) $ops1['transfer_group'] : ('TR-' . $bookingId);
        $ops1['transfer_group'] = $groupId;
        $ops1['or_number'] = $orNumber;
        $this->ops->saveStayOps($bookingId, $ops1);

        $ops2 = $this->ops->getStayOps($newBookingId);
        $ops2['transfer_group'] = $groupId;
        $ops2['or_number'] = $orNumber;
        if (!empty($ops1['precheckin'])) {
            $ops2['precheckin'] = $ops1['precheckin'];
        }
        $this->ops->saveStayOps($newBookingId, $ops2);

        $groupData = $this->store->get(self::GROUP_SCOPE, $groupId, null);
        if (!is_array($groupData)) {
            $groupData = [
                'group_id' => $groupId,
                'or_number' => $orNumber,
                'booking_ids' => [$bookingId],
                'history' => [],
            ];
        }
        if (!in_array($bookingId, $groupData['booking_ids'], true)) {
            $groupData['booking_ids'][] = $bookingId;
        }
        if (!in_array($newBookingId, $groupData['booking_ids'], true)) {
            $groupData['booking_ids'][] = $newBookingId;
        }
        $groupData['or_number'] = $orNumber;

        $newRoomTitle = (string) ($hotelData['rooms'][$newRoomId]['title'] ?? 'Room');
        $assignedUnit = $seg2Eval['units'][0] ?? null;
        $newUnitLabel = $assignedUnit !== null
            ? (string) ($hotelData['rooms'][$newRoomId]['units'][$assignedUnit] ?? ('#' . $assignedUnit))
            : 'To place';

        $groupData['history'][] = [
            'from_booking_id' => $bookingId,
            'from_reference' => (string) $booking['reference'],
            'to_booking_id' => $newBookingId,
            'to_reference' => $newReference,
            'from_room' => trim((string) ($booking['rooms'][0]['room_title'] ?? 'Room')),
            'to_room' => $newRoomTitle . ($newUnitLabel !== '' ? ' · ' . $newUnitLabel : ''),
            'transfer_date' => $oldDeparture,
            'reason' => mb_substr(trim('Stay extension (+' . $addedNights . ' nt)' . ($reason !== '' ? ': ' . $reason : '')), 0, 250),
            'old_total_cents' => $oldTotalCents,
            'seg1_total_cents' => $oldTotalCents,
            'seg2_total_cents' => $seg2TotalCents,
            'combined_total_cents' => $combinedCents,
            'delta_cents' => $seg2TotalCents,
            'by' => $actor,
            'at' => time(),
        ];
        $this->store->set(self::GROUP_SCOPE, $groupId, $groupData);

        return [
            'mode' => 'linked',
            'bookingId' => $newBookingId,
            'reference' => $newReference,
            'oldDeparture' => $oldDeparture,
            'newDeparture' => $newDeparture,
            'addedNights' => $addedNights,
            'newRoomTitle' => $newRoomTitle,
            'newUnitLabel' => $newUnitLabel,
            'oldTotalCents' => $oldTotalCents,
            'newTotalCents' => $combinedCents,
            'deltaCents' => $seg2TotalCents,
            'orNumber' => $orNumber,
        ];
    }

    private static function utcTimestamp(string $date): int
    {
        return gmmktime(0, 0, 0, (int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
    }
}
