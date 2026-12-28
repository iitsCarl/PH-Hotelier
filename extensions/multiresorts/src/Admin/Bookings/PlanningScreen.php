<?php

namespace DevCarl\Extensions\Multiresorts\Admin\Bookings;

use DevCarl\Admin\Controllers\ModuleController;
use DevCarl\Common\Services\Csrf;
use DevCarl\Common\Utils\UrlUtils;
use DevCarl\Extensions\Multiresorts\Admin\Rates\RatesAccess;
use DevCarl\Extensions\Multiresorts\Admin\Rates\RatesFormat;
use DevCarl\Extensions\Multiresorts\Pricing\Stay;
use DevCarl\Extensions\Multiresorts\Repositories\PlanningRepository;
use DevCarl\Extensions\Multiresorts\Services\RoomBlockService;

/**
 * Booking planning of a hotel (module=booking&view=planning): its rooms one
 * by one over two weeks to two months, each booking as a coloured bar, the
 * rooms left and the occupancy of each day, and today's arrivals and
 * departures with the amount to collect. A booking is moved to another room
 * of its type by dragging its bar.
 */
final class PlanningScreen extends ModuleController
{
    public function __construct($db, $modulePath = null)
    {
        parent::__construct($db, $modulePath);
        $this->assets['assets_css'][] = UrlUtils::extensionAsset('multiresorts', 'css/admin-planning.css');
        $this->assets['assets_css'][] = UrlUtils::extensionAsset('multiresorts', 'css/admin-platforms.css');
        $this->assets['assets_js'][] = UrlUtils::extensionAsset('multiresorts', 'js/admin-planning.js');
    }

    public function show($action = '', $display = '')
    {
        if (!\DevCarl\Common\Services\RolePermissions::allows($this->pms_db, 'booking.planning')) {
            if (\DevCarl\Common\Services\RolePermissions::allows($this->pms_db, 'hk.board')) {
                header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=housekeeping');
                exit;
            }
            \DevCarl\Admin\Models\AdminContext::denyAccess();
        }
        $canBlock = RoomBlockService::canManage($this->pms_db);
        $postAction = (string) ($_POST['action'] ?? '');

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST' && in_array($postAction, ['block_save', 'block_delete'], true)) {
            $returnUrl = 'Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=planning';
            $qHotel = (int) ($_POST['hotel'] ?? 0);
            $qFrom = (string) ($_POST['from'] ?? '');
            $qDays = (int) ($_POST['days'] ?? 60);
            $qParts = [];
            if ($qHotel > 0) $qParts['hotel'] = $qHotel;
            if (Stay::isDate($qFrom)) $qParts['from'] = $qFrom;
            if ($qDays > 0) $qParts['days'] = $qDays;
            if ($qParts !== []) $returnUrl .= '&' . http_build_query($qParts);

            if (!Csrf::verifyToken('post')) {
                $_SESSION['msg_error'][] = 'Invalid security token. Please refresh the page.';
                header($returnUrl);
                exit;
            }
            if (!$canBlock) {
                http_response_code(403);
                $_SESSION['msg_error'][] = 'Only Managers and Administrators can block or unblock room dates.';
                header($returnUrl);
                exit;
            }
            $allowedHotels = (new RatesAccess($this->pms_db, RatesAccess::language()))->hotels();
            if (!isset($allowedHotels[$qHotel])) {
                $_SESSION['msg_error'][] = 'Access denied for this property.';
                header($returnUrl);
                exit;
            }
            $u = $_SESSION['user'] ?? [];
            $actor = trim((string) ($u['firstname'] ?? '') . ' ' . (string) ($u['lastname'] ?? '')) ?: (string) ($u['login'] ?? 'staff');
            $blockSvc = new RoomBlockService($this->pms_db);

            if ($postAction === 'block_delete') {
                $closingId = (int) ($_POST['closing_id'] ?? 0);
                $revertHk = (string) ($_POST['revert_hk'] ?? '');
                $res = $blockSvc->remove($qHotel, $closingId, $revertHk, $actor);
                if ($res['ok']) {
                    $_SESSION['msg_success'][] = 'Room block removed. Dates are open for booking again.';
                } else {
                    $_SESSION['msg_error'][] = (string) ($res['error'] ?? 'Could not remove room block.');
                }
            } else {
                $closingId = (int) ($_POST['closing_id'] ?? 0);
                $roomId = (int) ($_POST['room_id'] ?? 0);
                $scopeUnit = (string) ($_POST['unit'] ?? '');
                $unit = ($scopeUnit !== '' && $scopeUnit !== 'all' && (int) $scopeUnit > 0) ? (int) $scopeUnit : null;
                $start = trim((string) ($_POST['start'] ?? ''));
                $end = trim((string) ($_POST['end'] ?? ''));
                $reason = trim((string) ($_POST['reason'] ?? 'maintenance'));
                $note = trim((string) ($_POST['note'] ?? ''));
                $syncHk = !empty($_POST['sync_housekeeping']);

                if ($closingId > 0) {
                    $res = $blockSvc->update($qHotel, $closingId, $start, $end, $reason, $note, $syncHk, $actor);
                    if ($res['ok']) {
                        $_SESSION['msg_success'][] = 'Room block updated.';
                    } else {
                        $_SESSION['msg_error'][] = (string) ($res['error'] ?? 'Could not update room block.');
                    }
                } else {
                    $res = $blockSvc->create($qHotel, $roomId, $unit, $start, $end, $reason, $note, $syncHk, $actor);
                    if ($res['ok']) {
                        $_SESSION['msg_success'][] = 'Dates blocked successfully.' . ($syncHk ? ' Housekeeping status synced.' : '');
                    } else {
                        $_SESSION['msg_error'][] = (string) ($res['error'] ?? 'Could not block dates.');
                    }
                }
            }
            header($returnUrl);
            exit;
        }

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST' && (string) ($_POST['action'] ?? '') === 'move') {
            header('Content-Type: application/json; charset=utf-8');
            if (!Csrf::verifyToken('post')) {
                http_response_code(403);
                echo json_encode(['error' => ['message' => 'Invalid CSRF token. Please refresh the page.']]);
                exit;
            }
            if (!$this->adminContext->can('booking', 'edit')) {
                http_response_code(403);
                echo json_encode(['error' => ['message' => 'Access denied.']]);
                exit;
            }
            $repo = new PlanningRepository($this->pms_db);
            $line = $repo->line((int) ($_POST['line'] ?? 0));
            $allowedHotels = (new RatesAccess($this->pms_db, RatesAccess::language()))->hotels();
            if ($line === null || !isset($allowedHotels[(int) $line['id_hotel']])) {
                http_response_code(403);
                echo json_encode(['error' => ['message' => 'Access denied.']]);
                exit;
            }
            if ($line['id_calendar'] !== null) {
                http_response_code(409);
                echo json_encode(['error' => ['message' => 'A stay imported from a platform stays on its calendar room.']]);
                exit;
            }
            $unit = (int) ($_POST['unit'] ?? 0);
            $rooms = $repo->rooms((int) $line['id_hotel'], RatesAccess::language());
            $stock = $rooms[(int) $line['id_room']]['stock'] ?? 0;
            if ($unit < 1 || $unit > $stock) {
                http_response_code(422);
                echo json_encode(['error' => ['message' => 'A booking can only move to another unit of the same room type.']]);
                exit;
            }
            if ($repo->unitTaken((int) $line['id_room'], $unit, (int) $line['arrival'], (int) $line['departure'], (int) $line['line'])) {
                http_response_code(409);
                echo json_encode(['error' => ['message' => 'This room unit is already booked over these dates.']]);
                exit;
            }
            try {
                $repo->moveLine((int) $line['line'], $unit);
                echo json_encode(['success' => true, 'message' => (string) ($this->adminContext->texts['MR_ROOM_MOVED'] ?? 'The booking has been moved.')]);
            } catch (\Throwable $e) {
                http_response_code(500);
                echo json_encode(['error' => ['message' => 'The changes could not be saved.']]);
            }
            exit;
        }

        $lang = RatesAccess::language();
        $hotels = (new RatesAccess($this->pms_db, $lang))->hotels();
        $hotelId = (int) ($_GET['hotel'] ?? 0);
        if (!isset($hotels[$hotelId])) {
            $hotelId = (int) (array_key_first($hotels) ?? 0);
        }
        $today = Stay::today();
        $length = (int) ($_GET['days'] ?? 0);
        $length = in_array($length, Planning::LENGTHS, true) ? $length : 60;
        $first = is_string($_GET['from'] ?? null) && Stay::isDate($_GET['from']) ? $_GET['from'] : Stay::addDays($today, -2);

        $planning = new Planning($first, $length, $today);
        $data = ['days' => [], 'months' => [], 'rooms' => []];
        $desk = ['arrivals' => [], 'departures' => [], 'inhouse' => 0];
        $blocks = [];
        if ($hotelId > 0) {
            $repository = new PlanningRepository($this->pms_db);
            $rooms = $repository->rooms($hotelId, $lang);
            $last = $planning->last();
            $stays = $repository->stays($hotelId, $first, $last);
            $data = $planning->build($rooms, $stays, $repository->closings($hotelId, $first, $last));
            $desk = $planning->frontDesk($rooms, $today >= $first && $today <= $last ? $stays : $repository->stays($hotelId, $today, $today));
            $blocks = (new RoomBlockService($this->pms_db))->forRange($hotelId, $first, $last);
        }

        $this->viewData = array_merge($this->viewData, [
            'planningHotels' => $hotels,
            'planningHotelId' => $hotelId,
            'planningFirst' => $first,
            'planningLength' => $length,
            'planningToday' => $today,
            'planning' => $data,
            'planningDesk' => $desk,
            'planningBlocks' => $blocks,
            'planningCanBlock' => $canBlock,
            'planningBlockReasons' => RoomBlockService::REASONS,
            'planningFormat' => new RatesFormat(),
            'planningCanMove' => $this->adminContext->can('booking', 'edit'),
            'planningXhr' => DOCBASE . PMS_ADMIN_FOLDER . '/xhr/' . PlanningXhr::NAME,
            'csrf_token' => Csrf::generateToken()
        ]);
        $this->render('planning', 'module', $this->module->name);
    }
}
