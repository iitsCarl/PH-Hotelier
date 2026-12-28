<?php

namespace DevCarl\Extensions\Multiresorts\Admin;

use DevCarl\Common\Services\RolePermissions;
use DevCarl\Extensions\Multiresorts\Admin\Rates\RatesAccess;
use DevCarl\Extensions\Multiresorts\Booking\BookingStatus;
use DevCarl\Extensions\Multiresorts\Booking\RoomUnits;
use DevCarl\Extensions\Multiresorts\Pricing\Stay;
use DevCarl\Extensions\Multiresorts\Repositories\PlanningRepository;
use DevCarl\Extensions\Multiresorts\Services\PmsOperationsService;

/**
 * Read-only executive hotel dashboard snapshot feeding admin/views/dashboard.php.
 *
 * Strictly honors hotel scoping (RatesAccess) and customizable staff permissions
 * (RolePermissions), so non-finance roles never see restricted revenue totals and
 * roles without booking access still see an appropriate overview.
 */
final class HotelDashboardData
{
    private $db;
    private $adminContext;

    public function __construct($db, $adminContext)
    {
        $this->db = $db;
        $this->adminContext = $adminContext;
    }

    /**
     * Build the full hotel dashboard payload, or null when the current user
     * has no hotel operational visibility at all.
     */
    public function build(int $requestedYear = 0): ?array
    {
        if ($this->db === false || !$this->db) {
            return null;
        }

        $canBookings = RolePermissions::allows($this->db, 'booking.list');
        $canFrontDesk = RolePermissions::allows($this->db, 'booking.frontdesk');
        $canPlanning = RolePermissions::allows($this->db, 'booking.planning');
        $canHousekeeping = RolePermissions::allows($this->db, 'hk.board');
        $canReports = RolePermissions::allows($this->db, 'finance.reports');

        if (!$canBookings && !$canFrontDesk && !$canHousekeeping && !$canReports) {
            return null;
        }

        $lang = RatesAccess::language();
        $hotels = (new RatesAccess($this->db, $lang))->hotels();
        $hotelIds = array_map('intval', array_keys($hotels));
        if ($hotelIds === []) {
            return null;
        }

        $today = Stay::today();
        $currentYear = (int) gmdate('Y', strtotime($today . ' 00:00:00 UTC'));
        $year = ($requestedYear >= 2020 && $requestedYear <= $currentYear + 2) ? $requestedYear : $currentYear;
        $years = [$currentYear + 1, $currentYear, $currentYear - 1, $currentYear - 2];

        $currency = defined('PMS_DEFAULT_CURRENCY_SIGN') && PMS_DEFAULT_CURRENCY_SIGN !== ''
            ? (string) PMS_DEFAULT_CURRENCY_SIGN
            : '₱';

        $ops = new PmsOperationsService($this->db);
        $inHotels = implode(',', $hotelIds);

        // Total active room units across accessible properties.
        $stockSql = "SELECT COALESCE(SUM(stock), 0) FROM pm_room WHERE lang = {$lang} AND checked = 1 AND id_hotel IN ({$inHotels})";
        $totalUnits = (int) ($this->db->query($stockSql)?->fetchColumn() ?: 0);

        // Housekeeping live status breakdown (safe for all operational roles).
        $hkCounts = ['clean' => 0, 'dirty' => 0, 'inspected' => 0, 'out_of_order' => 0, 'total' => 0];
        $hkUnits = [];
        try {
            $hkUnits = $ops->housekeepingUnits($hotelIds);
            foreach ($hkUnits as $u) {
                $st = (string) ($u['status'] ?? 'clean');
                if (!isset($hkCounts[$st])) {
                    $st = 'clean';
                }
                $hkCounts[$st]++;
                $hkCounts['total']++;
            }
        } catch (\Throwable $e) {
            error_log('HotelDashboardData housekeeping failed: ' . $e->getMessage());
        }
        $readyUnits = $hkCounts['clean'] + $hkCounts['inspected'];
        $readyPct = $hkCounts['total'] > 0 ? round(($readyUnits / $hkCounts['total']) * 100) : 0;

        // Fetch bookings across accessible hotels for analytics, table, and today's operations.
        $allBookings = [];
        $roomsByBooking = [];
        $unitNames = [];
        $availableYears = array_fill_keys($years, true);

        if ($canBookings || $canFrontDesk || $canReports) {
            $sql = "SELECT b.id, b.id_hotel, b.reference, b.firstname, b.lastname, b.email, b.phone,
                           b.arrival, b.departure, b.nights, b.adults, b.children,
                           b.total, b.paid, b.status, b.source, b.add_date,
                           h.title AS hotel_title
                    FROM pm_booking b
                    LEFT JOIN pm_hotel h ON h.id = b.id_hotel AND h.lang = {$lang}
                    WHERE b.id_hotel IN ({$inHotels})
                    ORDER BY b.add_date DESC, b.id DESC
                    LIMIT 1200";
            $rawRows = $this->db->query($sql)?->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            $ids = array_map(static fn($r) => (int) $r['id'], $rawRows);
            if ($ids !== []) {
                foreach (array_chunk($ids, 250) as $chunk) {
                    $inIds = implode(',', $chunk);
                    $rmRows = $this->db->query("SELECT id_booking, id_room, unit, room_title, amount FROM pm_booking_room WHERE id_booking IN ({$inIds}) ORDER BY id ASC")?->fetchAll(\PDO::FETCH_ASSOC) ?: [];
                    foreach ($rmRows as $rm) {
                        $roomsByBooking[(int) $rm['id_booking']][] = $rm;
                    }
                }
            }

            try {
                $planningRepo = new PlanningRepository($this->db);
                foreach ($hotelIds as $hId) {
                    $unitNames[$hId] = [];
                    foreach ($planningRepo->rooms($hId, $lang) as $rm) {
                        $unitNames[$hId][(int) $rm['id']] = RoomUnits::names((int) $rm['stock'], (string) ($rm['unit_names'] ?? ''));
                    }
                }
            } catch (\Throwable $e) {
                // fallback to numeric unit labels
            }

            foreach ($rawRows as $row) {
                $id = (int) $row['id'];
                $stayOps = $ops->getStayOps($id);
                if ($ops->isArchived($id, $stayOps)) {
                    continue;
                }
                $row['ops'] = $stayOps;
                $row['stage'] = (string) ($stayOps['stage'] ?? PmsOperationsService::STAGE_EXPECTED);
                $row['is_transfer'] = !empty($stayOps['transfer_group']);
                $row['arr_date'] = gmdate('Y-m-d', (int) $row['arrival']);
                $row['dep_date'] = gmdate('Y-m-d', (int) $row['departure']);
                $row['guest_name'] = trim(((string) ($row['firstname'] ?? '')) . ' ' . ((string) ($row['lastname'] ?? ''))) ?: 'Guest';
                $row['source_key'] = strtolower(trim((string) ($row['source'] ?: 'website')));
                $row['room_label'] = $this->formatRoomLabel($row, $roomsByBooking[$id] ?? [], $unitNames);
                $allBookings[] = $row;

                $addY = (int) gmdate('Y', max(0, (int) ($row['add_date'] ?: $row['arrival'])));
                if ($addY >= 2020 && $addY <= $currentYear + 2) {
                    $availableYears[$addY] = true;
                }
            }
        }

        $yearList = array_keys($availableYears);
        rsort($yearList);

        // Date windows for 30-day KPIs and 8-bucket sparklines.
        $todayTs = strtotime($today . ' 00:00:00 UTC');
        $curStart = $todayTs - (29 * 86400);
        $curEnd = $todayTs + 86399;
        $prevStart = $curStart - (30 * 86400);
        $prevEnd = $curStart - 1;

        $curRevenue = 0.0;
        $prevRevenue = 0.0;
        $curBookings = 0;
        $prevBookings = 0;
        $curPaid = 0.0;
        $curBilled = 0.0;
        $curNightsSold = 0;
        $prevNightsSold = 0;
        $pendingCount = 0;
        $awaitingCount = 0;
        $occupiedToday = 0;
        $checkedInToday = 0;

        $revSpark = array_fill(0, 8, 0.0);
        $bkSpark = array_fill(0, 8, 0);
        $occSpark = array_fill(0, 8, 0);

        $sources = [];
        $roomStats = [];

        $monthly = [
            'confirmed' => array_fill(1, 12, 0),
            'pending' => array_fill(1, 12, 0),
            'cancelled' => array_fill(1, 12, 0),
        ];

        $arrivals = [];
        $inHouse = [];
        $departures = [];

        foreach ($allBookings as $b) {
            $status = (string) ($b['status'] ?? '');
            $stage = (string) $b['stage'];
            $arrDate = (string) $b['arr_date'];
            $depDate = (string) $b['dep_date'];
            $arrTs = (int) $b['arrival'];
            $depTs = (int) $b['departure'];
            $createdTs = (int) ($b['add_date'] ?: $arrTs);
            $total = (float) ($b['total'] ?? 0);
            $paid = (float) ($b['paid'] ?? 0);
            $nights = max(1, (int) ($b['nights'] ?? 1));

            // Monthly stacked bar chart for selected year (by arrival date).
            $arrYear = (int) gmdate('Y', $arrTs);
            $arrMonth = (int) gmdate('n', $arrTs);
            if ($arrYear === $year && $arrMonth >= 1 && $arrMonth <= 12) {
                if ($status === BookingStatus::CANCELLED) {
                    $monthly['cancelled'][$arrMonth]++;
                } elseif (in_array($status, [BookingStatus::PENDING, BookingStatus::AWAITING_PAYMENT], true)) {
                    $monthly['pending'][$arrMonth]++;
                } else {
                    $monthly['confirmed'][$arrMonth]++;
                }
            }

            if ($status === BookingStatus::PENDING) {
                $pendingCount++;
            } elseif ($status === BookingStatus::AWAITING_PAYMENT) {
                $awaitingCount++;
            }

            if ($status !== BookingStatus::CANCELLED) {
                // Today's operational lists.
                $isArrival = $arrDate === $today && $stage !== PmsOperationsService::STAGE_CHECKED_OUT;
                $isDeparture = $depDate === $today && $stage !== PmsOperationsService::STAGE_CHECKED_OUT && $stage !== PmsOperationsService::STAGE_NO_SHOW;
                $isInHouse = $stage === PmsOperationsService::STAGE_CHECKED_IN
                    || ($arrDate < $today && $depDate > $today && $stage === PmsOperationsService::STAGE_EXPECTED);

                if ($isArrival) {
                    $arrivals[] = $b;
                    if ($stage === PmsOperationsService::STAGE_CHECKED_IN) {
                        $checkedInToday++;
                    }
                }
                if ($isInHouse) {
                    $inHouse[] = $b;
                    $occupiedToday += max(1, count($roomsByBooking[(int) $b['id']] ?? []));
                }
                if ($isDeparture) {
                    $departures[] = $b;
                }

                // Channel breakdown across non-cancelled bookings.
                $src = $this->normalizeSource($b['source_key']);
                $sources[$src] = ($sources[$src] ?? 0) + 1;

                // Top room types.
                $bRooms = $roomsByBooking[(int) $b['id']] ?? [];
                if ($bRooms !== []) {
                    foreach ($bRooms as $br) {
                        $rName = trim((string) ($br['room_title'] ?? 'Room')) ?: 'Room';
                        if (!isset($roomStats[$rName])) {
                            $roomStats[$rName] = ['title' => $rName, 'bookings' => 0, 'nights' => 0, 'revenue' => 0.0];
                        }
                        $roomStats[$rName]['bookings']++;
                        $roomStats[$rName]['nights'] += $nights;
                        $roomStats[$rName]['revenue'] += (float) ($br['amount'] ?? 0);
                    }
                }

                // Current 30-day metrics (stay overlaps or created within window).
                if ($createdTs >= $curStart && $createdTs <= $curEnd) {
                    $curBookings++;
                    $curRevenue += $total;
                    $curPaid += min($total, $paid);
                    $curBilled += $total;
                } elseif ($createdTs >= $prevStart && $createdTs <= $prevEnd) {
                    $prevBookings++;
                    $prevRevenue += $total;
                }

                // Occupancy overlap nights (current 30d vs previous 30d).
                $ovCurStart = max($curStart, $arrTs);
                $ovCurEnd = min($curEnd + 1, $depTs);
                if ($ovCurEnd > $ovCurStart) {
                    $curNightsSold += (int) round(($ovCurEnd - $ovCurStart) / 86400);
                }
                $ovPrevStart = max($prevStart, $arrTs);
                $ovPrevEnd = min($prevEnd + 1, $depTs);
                if ($ovPrevEnd > $ovPrevStart) {
                    $prevNightsSold += (int) round(($ovPrevEnd - $ovPrevStart) / 86400);
                }

                // 8-bucket sparkline over last 24 days (3 days per bar).
                $sparkStart = $todayTs - (23 * 86400);
                if ($createdTs >= $sparkStart && $createdTs <= $curEnd) {
                    $bucket = (int) floor(($createdTs - $sparkStart) / (3 * 86400));
                    if ($bucket >= 0 && $bucket < 8) {
                        $bkSpark[$bucket]++;
                        $revSpark[$bucket] += $total;
                    }
                }
                for ($i = 0; $i < 8; $i++) {
                    $bStart = $sparkStart + ($i * 3 * 86400);
                    $bEnd = $bStart + (3 * 86400);
                    if ($depTs > $bStart && $arrTs < $bEnd) {
                        $occSpark[$i]++;
                    }
                }
            }
        }

        // Collection rate across active 30d bookings (fallback to all-time active if 30d is zero).
        $collectionPct = 0;
        $totalCollected = $curPaid;
        if ($curBilled > 0) {
            $collectionPct = (int) min(100, round(($curPaid / $curBilled) * 100));
        } else {
            $allPaid = 0.0;
            $allBilled = 0.0;
            foreach ($allBookings as $b) {
                if ($b['status'] === BookingStatus::CANCELLED) {
                    continue;
                }
                $allBilled += (float) ($b['total'] ?? 0);
                $allPaid += min((float) ($b['total'] ?? 0), (float) ($b['paid'] ?? 0));
            }
            $collectionPct = $allBilled > 0 ? (int) min(100, round(($allPaid / $allBilled) * 100)) : 0;
            $totalCollected = $allPaid;
        }

        $availRoomNights30 = max(1, $totalUnits * 30);
        $occ30Pct = $totalUnits > 0 ? round(min(100, ($curNightsSold / $availRoomNights30) * 100), 1) : 0.0;
        $prevOcc30Pct = $totalUnits > 0 ? round(min(100, ($prevNightsSold / $availRoomNights30) * 100), 1) : 0.0;
        $occTodayPct = $totalUnits > 0 ? (int) min(100, round(($occupiedToday / $totalUnits) * 100)) : 0;

        $revDelta = $this->pctDelta($curRevenue, $prevRevenue);
        $bkDelta = $this->pctDelta((float) $curBookings, (float) $prevBookings);
        $occDelta = round($occ30Pct - $prevOcc30Pct, 1);

        // Channels donut data.
        arsort($sources);
        $channelTotal = array_sum($sources);
        $channelPalette = [
            'Website' => '#00a76f',
            'Mobile App' => '#00b8d9',
            'Walk-in' => '#ffab00',
            'Booking.com' => '#1d4ed8',
            'Airbnb' => '#ff5630',
            'Expedia' => '#7c3aed',
            'Agoda' => '#0f766e',
            'Other' => '#64748b',
        ];
        $channels = [];
        foreach ($sources as $label => $cnt) {
            $channels[] = [
                'label' => $label,
                'count' => $cnt,
                'color' => $channelPalette[$label] ?? '#00a76f',
                'pct' => $channelTotal > 0 ? round(($cnt / $channelTotal) * 100, 1) : 0.0,
            ];
        }

        // Top room types sorted by bookings count.
        usort($roomStats, static function (array $a, array $b): int {
            if ($b['bookings'] !== $a['bookings']) {
                return $b['bookings'] <=> $a['bookings'];
            }
            return $b['nights'] <=> $a['nights'];
        });
        $topRooms = array_slice($roomStats, 0, 5);

        // Recent bookings table (latest 6 active non-archived bookings).
        $recentBookings = array_slice($allBookings, 0, 6);

        // Featured highlight slides (live hotel insights).
        $slides = [];
        $needsAction = $pendingCount + $awaitingCount;
        $slides[] = [
            'eyebrow' => 'TODAY AT A GLANCE',
            'title' => count($arrivals) . ' arrivals · ' . count($departures) . ' departures scheduled',
            'body' => count($inHouse) . ' stays currently in-house across ' . $totalUnits . ' total room units.',
            'href' => 'module=booking&view=frontdesk',
            'cta' => 'Open Front Desk',
        ];
        $slides[] = [
            'eyebrow' => 'ACTION NEEDED',
            'title' => $needsAction > 0
                ? $needsAction . ' reservation' . ($needsAction > 1 ? 's' : '') . ' awaiting review'
                : 'All reservations are up to date',
            'body' => $needsAction > 0
                ? $pendingCount . ' pending confirmation and ' . $awaitingCount . ' awaiting payment.'
                : 'Zero unconfirmed requests or unpaid pre-bookings waiting right now.',
            'href' => 'module=booking&view=list&tab=pending',
            'cta' => 'Review Bookings',
        ];
        $slides[] = [
            'eyebrow' => 'HOUSEKEEPING',
            'title' => $hkCounts['dirty'] > 0
                ? $hkCounts['dirty'] . ' room unit' . ($hkCounts['dirty'] > 1 ? 's' : '') . ' need cleaning'
                : 'All guest rooms are ready',
            'body' => $readyUnits . ' of ' . $hkCounts['total'] . ' units marked Clean or Inspected'
                . ($hkCounts['out_of_order'] > 0 ? ' · ' . $hkCounts['out_of_order'] . ' out of order.' : '.'),
            'href' => 'module=booking&view=housekeeping',
            'cta' => 'Open Housekeeping',
        ];

        return [
            'year' => $year,
            'years' => $yearList,
            'today' => $today,
            'currency' => $currency,
            'hotelCount' => count($hotelIds),
            'totalUnits' => $totalUnits,
            'canBookings' => $canBookings,
            'canFrontDesk' => $canFrontDesk,
            'canPlanning' => $canPlanning,
            'canHousekeeping' => $canHousekeeping,
            'canReports' => $canReports,
            'slides' => $slides,
            'kpis' => [
                'curRevenue' => $curRevenue,
                'revDelta' => $revDelta,
                'revSpark' => $revSpark,
                'curBookings' => $curBookings,
                'bkDelta' => $bkDelta,
                'bkSpark' => $bkSpark,
                'occ30Pct' => $occ30Pct,
                'occDelta' => $occDelta,
                'occSpark' => $occSpark,
                'occTodayPct' => $occTodayPct,
                'occupiedToday' => $occupiedToday,
                'checkedInToday' => $checkedInToday,
                'arrivalsCount' => count($arrivals),
                'inHouseCount' => count($inHouse),
                'departuresCount' => count($departures),
                'pendingCount' => $pendingCount,
                'awaitingCount' => $awaitingCount,
                'totalCollected' => $totalCollected,
                'collectionPct' => $collectionPct,
                'readyUnits' => $readyUnits,
                'readyPct' => $readyPct,
            ],
            'channels' => $channels,
            'channelTotal' => $channelTotal,
            'monthly' => $monthly,
            'monthlyTotals' => [
                'confirmed' => array_sum($monthly['confirmed']),
                'pending' => array_sum($monthly['pending']),
                'cancelled' => array_sum($monthly['cancelled']),
            ],
            'recentBookings' => $recentBookings,
            'opsLists' => [
                'arrivals' => array_slice($arrivals, 0, 5),
                'inhouse' => array_slice($inHouse, 0, 5),
                'departures' => array_slice($departures, 0, 5),
            ],
            'topRooms' => $topRooms,
            'hkCounts' => $hkCounts,
        ];
    }

    private function formatRoomLabel(array $row, array $roomLines, array $unitNames): string
    {
        if ($roomLines === []) {
            return (string) ($row['hotel_title'] ?? 'Stay');
        }
        $first = $roomLines[0];
        $title = trim((string) ($first['room_title'] ?? 'Room'));
        $hId = (int) ($row['id_hotel'] ?? 0);
        $rId = (int) ($first['id_room'] ?? 0);
        $unit = isset($first['unit']) ? (int) $first['unit'] : 0;
        if ($unit > 0) {
            $uLabel = $unitNames[$hId][$rId][$unit] ?? ('#' . $unit);
            $title .= ' · ' . $uLabel;
        }
        if (count($roomLines) > 1) {
            $title .= ' +' . (count($roomLines) - 1);
        }
        return $title;
    }

    private function normalizeSource(string $source): string
    {
        $s = strtolower(trim($source));
        if ($s === '' || $s === 'website' || $s === 'direct' || $s === 'web') {
            return 'Website';
        }
        if (strpos($s, 'mobile') !== false || strpos($s, 'app') !== false) {
            return 'Mobile App';
        }
        if (strpos($s, 'walk') !== false || strpos($s, 'desk') !== false || strpos($s, 'manual') !== false) {
            return 'Walk-in';
        }
        if (strpos($s, 'booking') !== false) {
            return 'Booking.com';
        }
        if (strpos($s, 'airbnb') !== false) {
            return 'Airbnb';
        }
        if (strpos($s, 'expedia') !== false) {
            return 'Expedia';
        }
        if (strpos($s, 'agoda') !== false) {
            return 'Agoda';
        }
        return 'Other';
    }

    private function pctDelta(float $current, float $previous): float
    {
        if ($previous <= 0.0) {
            return $current > 0.0 ? 100.0 : 0.0;
        }
        return round((($current - $previous) / $previous) * 100, 1);
    }
}
