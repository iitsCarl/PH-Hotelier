<?php

namespace DevCarl\Extensions\Multiresorts\Admin\Bookings;

use DevCarl\Admin\Controllers\ModuleController;
use DevCarl\Common\Services\Csrf;
use DevCarl\Extensions\Multiresorts\Admin\Rates\RatesAccess;
use DevCarl\Extensions\Multiresorts\Admin\Rates\RatesFormat;
use DevCarl\Extensions\Multiresorts\Booking\BookingStatus;
use DevCarl\Extensions\Multiresorts\Booking\RoomUnits;
use DevCarl\Extensions\Multiresorts\Edition;
use DevCarl\Extensions\Multiresorts\Payments\PaymentService;
use DevCarl\Extensions\Multiresorts\Pricing\Stay;
use DevCarl\Extensions\Multiresorts\Repositories\BookingRepository;
use DevCarl\Extensions\Multiresorts\Repositories\PlanningRepository;
use DevCarl\Extensions\Multiresorts\Services\PmsOperationsService;

/**
 * Redesigned Bookings list screen (module=booking&view=list):
 * quick status/lifecycle tabs, compact single-row search & filters,
 * full guest names, room unit summary, payment due badges, transfer badges,
 * and 1-click Open / Receipt / Edit actions.
 */
class BookingListScreen extends ModuleController
{
    public function list($action = '', $display = '')
    {
        if (!\DevCarl\Common\Services\RolePermissions::allows($this->pms_db, 'booking.list')) {
            if (\DevCarl\Common\Services\RolePermissions::allows($this->pms_db, 'hk.board')) {
                header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=housekeeping');
                exit;
            }
            \DevCarl\Admin\Models\AdminContext::denyAccess();
        }
        $canEdit = $this->adminContext->can('booking', 'edit');
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
            $this->handlePost($canEdit);
            $redirect = 'module=booking&view=list';
            if (is_string($_GET['tab'] ?? null) && $_GET['tab'] !== '') {
                $redirect .= '&tab=' . rawurlencode($_GET['tab']);
            }
            header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/' . $redirect);
            exit;
        }

        $lang = RatesAccess::language();
        $hotels = (new RatesAccess($this->pms_db, $lang))->hotels();
        $hotelIds = array_keys($hotels);
        $today = Stay::today();
        $tab = trim((string) ($_GET['tab'] ?? 'all'));
        $allowedTabs = ['all', 'arrivals', 'inhouse', 'departures', 'pending', 'awaiting', 'confirmed', 'cancelled', 'archived'];
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'all';
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        $sourceFilter = trim((string) ($_GET['source'] ?? ''));
        $hotelFilter = (int) ($_GET['hotel'] ?? 0);
        if ($hotelFilter > 0 && !isset($hotels[$hotelFilter])) {
            $hotelFilter = 0;
        }
        $limit = (int) ($_GET['limit'] ?? 50);
        if (!in_array($limit, [25, 50, 100, 200], true)) {
            $limit = 50;
        }

        $rows = [];
        $counts = [
            'all' => 0,
            'active' => 0,
            'arrivals' => 0,
            'inhouse' => 0,
            'departures' => 0,
            'pending' => 0,
            'awaiting' => 0,
            'confirmed' => 0,
            'cancelled' => 0,
            'archived' => 0,
            'needsAction' => 0,
        ];
        $sources = [];

        if ($hotelIds !== []) {
            $inHotels = implode(',', array_map('intval', $hotelIds));
            $sql = "SELECT b.*, h.title AS hotel_title
                    FROM pm_booking b
                    LEFT JOIN pm_hotel h ON h.id = b.id_hotel AND h.lang = {$lang}
                    WHERE b.id_hotel IN ({$inHotels})
                    ORDER BY b.add_date DESC, b.id DESC
                    LIMIT 500";
            $all = $this->pms_db->query($sql)?->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            // Preload room lines and unit names in batch.
            $ids = array_map(static fn($r) => (int) $r['id'], $all);
            $roomsByBooking = [];
            if ($ids !== []) {
                $inIds = implode(',', $ids);
                $rmRows = $this->pms_db->query("SELECT id_booking, id_room, unit, room_title FROM pm_booking_room WHERE id_booking IN ({$inIds}) ORDER BY id ASC")?->fetchAll(\PDO::FETCH_ASSOC) ?: [];
                foreach ($rmRows as $rm) {
                    $roomsByBooking[(int) $rm['id_booking']][] = $rm;
                }
            }
            $unitNames = [];
            $planningRepo = new PlanningRepository($this->pms_db);
            foreach ($hotelIds as $hId) {
                $unitNames[$hId] = [];
                foreach ($planningRepo->rooms($hId, $lang) as $rm) {
                    $unitNames[$hId][(int) $rm['id']] = RoomUnits::names((int) $rm['stock'], (string) ($rm['unit_names'] ?? ''));
                }
            }

            $ops = new PmsOperationsService($this->pms_db);
            $qLower = mb_strtolower($q);

            foreach ($all as $row) {
                $id = (int) $row['id'];
                $hId = (int) $row['id_hotel'];
                $arr = gmdate('Y-m-d', (int) $row['arrival']);
                $dep = gmdate('Y-m-d', (int) $row['departure']);
                $status = (string) ($row['status'] ?? '');
                $source = (string) ($row['source'] ?: 'website');
                $sources[$source] = true;

                $stayOps = $ops->getStayOps($id);
                $isArchived = $ops->isArchived($id, $stayOps);
                if ($isArchived) {
                    $counts['archived']++;
                    if ($tab !== 'archived') {
                        continue;
                    }
                } elseif ($tab === 'archived') {
                    continue;
                }

                $stage = (string) ($stayOps['stage'] ?? PmsOperationsService::STAGE_EXPECTED);
                $isArrivalToday = !$isArchived && $status !== BookingStatus::CANCELLED && $arr === $today && $stage !== PmsOperationsService::STAGE_CHECKED_OUT;
                $isDepartureToday = !$isArchived && $status !== BookingStatus::CANCELLED && $dep === $today && $stage !== PmsOperationsService::STAGE_CHECKED_OUT && $stage !== PmsOperationsService::STAGE_NO_SHOW;
                $isInHouse = !$isArchived && $status !== BookingStatus::CANCELLED && (
                    $stage === PmsOperationsService::STAGE_CHECKED_IN
                    || ($arr < $today && $dep > $today && $stage === PmsOperationsService::STAGE_EXPECTED)
                );

                if (!$isArchived) {
                    // Totals for active tabs/KPIs.
                    $counts['all']++;
                    if ($status !== BookingStatus::CANCELLED) {
                        $counts['active']++;
                    }
                    if ($isArrivalToday) {
                        $counts['arrivals']++;
                    }
                    if ($isInHouse) {
                        $counts['inhouse']++;
                    }
                    if ($isDepartureToday) {
                        $counts['departures']++;
                    }
                    if ($status === BookingStatus::PENDING) {
                        $counts['pending']++;
                        $counts['needsAction']++;
                    } elseif ($status === BookingStatus::AWAITING_PAYMENT) {
                        $counts['awaiting']++;
                        $counts['needsAction']++;
                    } elseif ($status === BookingStatus::CONFIRMED) {
                        $counts['confirmed']++;
                    } elseif ($status === BookingStatus::CANCELLED) {
                        $counts['cancelled']++;
                    }
                }

                // Apply hotel, source, tab, and search filters.
                if ($hotelFilter > 0 && $hId !== $hotelFilter) {
                    continue;
                }
                if ($sourceFilter !== '' && $source !== $sourceFilter) {
                    continue;
                }
                if ($tab === 'arrivals' && !$isArrivalToday) {
                    continue;
                } elseif ($tab === 'inhouse' && !$isInHouse) {
                    continue;
                } elseif ($tab === 'departures' && !$isDepartureToday) {
                    continue;
                } elseif ($tab === 'pending' && $status !== BookingStatus::PENDING) {
                    continue;
                } elseif ($tab === 'awaiting' && $status !== BookingStatus::AWAITING_PAYMENT) {
                    continue;
                } elseif ($tab === 'confirmed' && $status !== BookingStatus::CONFIRMED) {
                    continue;
                } elseif ($tab === 'cancelled' && $status !== BookingStatus::CANCELLED) {
                    continue;
                }

                $roomLabels = [];
                foreach ($roomsByBooking[$id] ?? [] as $rm) {
                    $rId = (int) $rm['id_room'];
                    $uNum = isset($rm['unit']) ? (int) $rm['unit'] : 0;
                    $uLabel = ($uNum > 0 && isset($unitNames[$hId][$rId][$uNum])) ? ' · ' . $unitNames[$hId][$rId][$uNum] : '';
                    $roomLabels[] = (string) ($rm['room_title'] ?: 'Room') . $uLabel;
                }

                $guestName = trim((string) ($row['firstname'] ?? '') . ' ' . (string) ($row['lastname'] ?? ''));
                if ($guestName === '') {
                    $guestName = trim((string) ($row['company'] ?? '')) ?: 'Guest';
                }

                if ($qLower !== '') {
                    $haystack = mb_strtolower(implode(' ', [
                        $row['reference'] ?? '',
                        $guestName,
                        $row['email'] ?? '',
                        $row['phone'] ?? '',
                        implode(' ', $roomLabels),
                        $stayOps['or_number'] ?? '',
                        $stayOps['transfer_group'] ?? '',
                    ]));
                    if (strpos($haystack, $qLower) === false) {
                        continue;
                    }
                }

                $totalCents = (int) round(((float) ($row['total'] ?? 0)) * 100);
                $paidCents = (int) round(((float) ($row['paid'] ?? 0)) * 100);
                $row['_meta'] = [
                    'arrival' => $arr,
                    'departure' => $dep,
                    'guestName' => $guestName,
                    'roomLabels' => $roomLabels,
                    'source' => $source,
                    'stage' => $stage,
                    'orNumber' => (string) ($stayOps['or_number'] ?? ''),
                    'transferGroup' => (string) ($stayOps['transfer_group'] ?? ''),
                    'hasPrecheckin' => !empty($stayOps['precheckin']),
                    'hasScPwd' => !empty($stayOps['sc_pwd']['enabled']),
                    'isArchived' => $isArchived,
                    'archivedAt' => $stayOps['archived_at'] ?? null,
                    'isArrivalToday' => $isArrivalToday,
                    'isDepartureToday' => $isDepartureToday,
                    'isInHouse' => $isInHouse,
                    'totalCents' => $totalCents,
                    'paidCents' => $paidCents,
                    'balanceCents' => max(0, $totalCents - $paidCents),
                ];
                $rows[] = $row;
                if (count($rows) >= $limit) {
                    break;
                }
            }
        }

        $sourceList = array_keys($sources);
        sort($sourceList);

        $this->viewData = array_merge($this->viewData, [
            'bkRows' => $rows,
            'bkCounts' => $counts,
            'bkTab' => $tab,
            'bkQuery' => $q,
            'bkSource' => $sourceFilter,
            'bkSources' => $sourceList,
            'bkHotels' => $hotels,
            'bkHotelFilter' => $hotelFilter,
            'bkShowHotel' => !Edition::isResort() && count($hotels) > 1,
            'bkLimit' => $limit,
            'bkFormat' => new RatesFormat(),
            'bkCanEdit' => $canEdit,
            'csrf_token' => Csrf::generateToken(),
        ]);
        $this->render('bookings_list', 'module', $this->module->name);
    }

    private function handlePost(bool $canEdit): void
    {
        if (!Csrf::verifyToken('post')) {
            $_SESSION['msg_error'][] = 'The form has expired, please try again.';
            return;
        }
        if (defined('PMS_DEMO') && PMS_DEMO == 1) {
            $_SESSION['msg_error'][] = 'Changes are disabled in the demo.';
            return;
        }
        if (!$canEdit) {
            $_SESSION['msg_error'][] = 'You do not have permission to modify bookings.';
            return;
        }

        $do = is_string($_POST['do'] ?? null) ? $_POST['do'] : '';
        $ids = [];
        if (in_array($do, ['archive_one', 'unarchive_one'], true)) {
            $one = (int) ($_POST['id'] ?? 0);
            if ($one > 0) $ids[] = $one;
        } elseif (in_array($do, ['archive_bulk', 'unarchive_bulk'], true)) {
            foreach (is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [] as $raw) {
                $v = (int) $raw;
                if ($v > 0) $ids[] = $v;
            }
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            $_SESSION['msg_error'][] = 'Select at least one booking.';
            return;
        }

        $ops = new PmsOperationsService($this->pms_db);
        $repo = new BookingRepository($this->pms_db);
        $paymentService = new PaymentService($this->pms_db);
        $actor = trim((string) ($_SESSION['user']['login'] ?? $_SESSION['user']['email'] ?? 'admin'));

        if ($do === 'unarchive_one' || $do === 'unarchive_bulk') {
            $restored = 0;
            foreach ($ids as $id) {
                if (!$this->adminContext->ownsItem($this->pms_db, 'pm_booking', $id)) continue;
                if ($ops->unarchiveBooking($id)) $restored++;
            }
            if ($restored > 0) {
                $_SESSION['msg_success'][] = sprintf($restored === 1 ? '1 booking restored.' : '%d bookings restored.', $restored);
            }
            return;
        }

        $archived = 0;
        $skippedPaid = 0;
        foreach ($ids as $id) {
            if (!$this->adminContext->ownsItem($this->pms_db, 'pm_booking', $id)) continue;
            $booking = $repo->find($id);
            if ($booking === null || $ops->isArchived($id)) continue;
            $status = (string) ($booking['status'] ?? '');
            if (($booking['id_calendar'] ?? null) === null && $status !== BookingStatus::CANCELLED) {
                if (PaymentService::cents($booking['paid'] ?? 0) > 0) {
                    $skippedPaid++;
                    continue;
                }
                if (!$repo->changeStatus($id, $status, BookingStatus::CANCELLED)) {
                    continue;
                }
                $repo->markCancelledBy($id, 'hotel');
                if ($status === BookingStatus::AWAITING_PAYMENT) {
                    $paymentService->voidPendingInvoices($booking, 'Booking archived');
                }
            }
            if ($ops->archiveBooking($id, $actor, 'Archived from Bookings list')) {
                $archived++;
            }
        }
        if ($archived > 0) {
            $_SESSION['msg_success'][] = sprintf($archived === 1 ? '1 booking archived.' : '%d bookings archived.', $archived);
        }
        if ($skippedPaid > 0) {
            $_SESSION['msg_error'][] = sprintf($skippedPaid === 1 ? '1 booking with recorded payments was skipped (cancel and refund first).' : '%d bookings with recorded payments were skipped (cancel and refund first).', $skippedPaid);
        }
    }
}
