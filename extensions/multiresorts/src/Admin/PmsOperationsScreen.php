<?php

namespace DevCarl\Extensions\Multiresorts\Admin;

use DevCarl\Admin\Controllers\ModuleController;
use DevCarl\Common\Services\Csrf;
use DevCarl\Extensions\Multiresorts\Admin\Rates\RatesAccess;
use DevCarl\Extensions\Multiresorts\Admin\Rates\RatesFormat;
use DevCarl\Extensions\Multiresorts\Pricing\Stay;
use DevCarl\Extensions\Multiresorts\Repositories\BookingRepository;
use DevCarl\Extensions\Multiresorts\Repositories\CatalogRepository;
use DevCarl\Extensions\Multiresorts\Services\PmsOperationsService;

/**
 * Admin screen controller for Front-Desk Board, Housekeeping Board,
 * Revenue/Occupancy Reports (+ CSV export), Printable Official Receipt / Folio,
 * and stay lifecycle / incidental folio actions.
 */
final class PmsOperationsScreen extends ModuleController
{
    public function __construct($db, $modulePath = null)
    {
        parent::__construct($db, $modulePath);
    }

    private function actor(): string
    {
        $u = $_SESSION['user'] ?? [];
        $name = trim((string) ($u['firstname'] ?? '') . ' ' . (string) ($u['lastname'] ?? ''));
        return $name !== '' ? $name : (string) ($u['login'] ?? 'staff');
    }

    private function hotelIds(): array
    {
        $hotels = (new RatesAccess($this->pms_db, RatesAccess::language()))->hotels();
        return array_keys($hotels);
    }

    public function frontdesk($action = '', $display = ''): void
    {
        $ops = new PmsOperationsService($this->pms_db);
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST' && Csrf::verifyToken('post')) {
            $bookingId = (int) ($_POST['booking_id'] ?? 0);
            $stage = (string) ($_POST['stage'] ?? '');
            if ($bookingId > 0 && $stage !== '' && $this->adminContext->can('booking', 'edit')) {
                $booking = (new BookingRepository($this->pms_db))->find($bookingId);
                if ($booking !== null && $this->adminContext->ownsItem($this->pms_db, 'pm_booking', $bookingId)) {
                    $ops->setStage($booking, $stage, $this->actor());
                    $_SESSION['msg_success'][] = 'Updated booking ' . $booking['reference'] . ' to ' . ucwords(str_replace('_', ' ', $stage)) . '.';
                }
            }
            $redirectDate = Stay::isDate((string) ($_POST['date'] ?? '')) ? '&date=' . rawurlencode((string) $_POST['date']) : '';
            header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=frontdesk' . $redirectDate);
            exit;
        }

        $date = trim((string) ($_GET['date'] ?? Stay::today()));
        $this->viewData = array_merge($this->viewData, [
            'fdSummary' => $ops->frontDeskSummary($this->hotelIds(), $date),
            'fdFormat' => new RatesFormat(),
            'csrf_token' => Csrf::generateToken(),
            'canEdit' => $this->adminContext->can('booking', 'edit'),
        ]);
        $this->render('frontdesk', 'module', $this->module->name);
    }

    public function housekeeping($action = '', $display = ''): void
    {
        $ops = new PmsOperationsService($this->pms_db);
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST' && Csrf::verifyToken('post')) {
            $roomId = (int) ($_POST['room_id'] ?? 0);
            $unit = (int) ($_POST['unit'] ?? 0);
            $status = (string) ($_POST['status'] ?? PmsOperationsService::HK_CLEAN);
            $assignee = (string) ($_POST['assignee'] ?? '');
            $note = (string) ($_POST['note'] ?? '');
            if ($roomId > 0 && $unit > 0) {
                $ops->setHousekeeping($roomId, $unit, $status, $assignee, $note, $this->actor());
                $_SESSION['msg_success'][] = 'Room unit updated to ' . (PmsOperationsService::HK_LABELS[$status] ?? $status) . '.';
            }
            header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=housekeeping');
            exit;
        }

        $this->viewData = array_merge($this->viewData, [
            'hkUnits' => $ops->housekeepingUnits($this->hotelIds()),
            'csrf_token' => Csrf::generateToken(),
        ]);
        $this->render('housekeeping', 'module', $this->module->name);
    }

    public function reports($action = '', $display = ''): void
    {
        $ops = new PmsOperationsService($this->pms_db);
        $from = trim((string) ($_GET['from'] ?? Stay::addDays(Stay::today(), -29)));
        $to = trim((string) ($_GET['to'] ?? Stay::today()));
        $report = $ops->reports($this->hotelIds(), $from, $to);

        if (($_GET['format'] ?? '') === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="ph-hotelier-report-' . $report['from'] . '-to-' . $report['to'] . '.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Metric', 'Value']);
            fputcsv($out, ['Period From', $report['from']]);
            fputcsv($out, ['Period To', $report['to']]);
            fputcsv($out, ['Days', $report['days']]);
            fputcsv($out, ['Total Rooms', $report['roomCount']]);
            fputcsv($out, ['Available Room Nights', $report['availableRoomNights']]);
            fputcsv($out, ['Room Nights Sold', $report['roomNightsSold']]);
            fputcsv($out, ['Occupancy %', $report['occupancyPct']]);
            fputcsv($out, ['ADR', number_format($report['adr'], 2, '.', '')]);
            fputcsv($out, ['RevPAR', number_format($report['revpar'], 2, '.', '')]);
            fputcsv($out, ['Gross Revenue', number_format($report['revenue'], 2, '.', '')]);
            fputcsv($out, ['Collected Payments', number_format($report['collected'], 2, '.', '')]);
            fputcsv($out, ['Outstanding Balance', number_format($report['outstanding'], 2, '.', '')]);
            fputcsv($out, ['Active Bookings', $report['activeBookings']]);
            fputcsv($out, ['Cancelled Bookings', $report['cancelledBookings']]);
            fputcsv($out, ['Cancellation Rate %', $report['cancellationRate']]);
            fputcsv($out, []);
            fputcsv($out, ['Payment Method', 'Transactions', 'Total Collected']);
            foreach ($report['paymentsByMethod'] as $pm) {
                fputcsv($out, [$pm['method'], $pm['cnt'], number_format((float) $pm['total'], 2, '.', '')]);
            }
            fclose($out);
            exit;
        }

        $this->viewData = array_merge($this->viewData, [
            'report' => $report,
            'reportFormat' => new RatesFormat(),
        ]);
        $this->render('reports', 'module', $this->module->name);
    }

    public function invoice($action = '', $display = ''): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $booking = $id > 0 && $this->adminContext->ownsItem($this->pms_db, 'pm_booking', $id)
            ? (new BookingRepository($this->pms_db))->find($id)
            : null;
        if ($booking === null) {
            $_SESSION['msg_error'][] = 'Booking not found.';
            header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=list');
            exit;
        }
        $ops = new PmsOperationsService($this->pms_db);
        $ops->ensureOrNumber($id);
        $stayOps = $ops->getStayOps($id);
        $folio = $ops->computeFolio($booking, $stayOps);
        $hotel = (new CatalogRepository($this->pms_db, RatesAccess::language()))->findHotelById((int) $booking['id_hotel']);

        $this->viewData = array_merge($this->viewData, [
            'booking' => $booking,
            'hotel' => $hotel,
            'stayOps' => $stayOps,
            'folio' => $folio,
            'invoiceFormat' => new RatesFormat(),
        ]);
        $this->render('invoice', 'module', $this->module->name);
    }

    public function folioAction($action = '', $display = ''): void
    {
        $id = (int) ($_POST['booking_id'] ?? $_GET['id'] ?? 0);
        $back = 'Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=form&id=' . $id;
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST' || !Csrf::verifyToken('post') || $id <= 0) {
            header($back);
            exit;
        }
        if (!$this->adminContext->can('booking', 'edit') || !$this->adminContext->ownsItem($this->pms_db, 'pm_booking', $id)) {
            $_SESSION['msg_error'][] = 'You do not have permission to update this booking.';
            header($back);
            exit;
        }
        $booking = (new BookingRepository($this->pms_db))->find($id);
        if ($booking === null) {
            header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=list');
            exit;
        }
        $ops = new PmsOperationsService($this->pms_db);
        $opsAction = (string) ($_POST['ops_action'] ?? '');
        if ($opsAction === 'stage') {
            $ops->setStage($booking, (string) ($_POST['stage'] ?? ''), $this->actor());
            $_SESSION['msg_success'][] = 'Stay status updated to ' . ucwords(str_replace('_', ' ', (string) ($_POST['stage'] ?? ''))) . '.';
        } elseif ($opsAction === 'add_charge') {
            $ops->addFolioCharge(
                $id,
                (string) ($_POST['title'] ?? ''),
                (string) ($_POST['category'] ?? 'other'),
                (float) ($_POST['amount'] ?? 0),
                (int) ($_POST['qty'] ?? 1),
                $this->actor()
            );
            $_SESSION['msg_success'][] = 'Incidental folio charge added.';
        } elseif ($opsAction === 'remove_charge') {
            $ops->removeFolioCharge($id, (string) ($_POST['charge_id'] ?? ''));
            $_SESSION['msg_success'][] = 'Incidental folio charge removed.';
        } elseif ($opsAction === 'sc_pwd') {
            $enabled = !empty($_POST['enabled']);
            $ops->saveScPwd(
                $id,
                $enabled,
                (string) ($_POST['type'] ?? 'senior'),
                (string) ($_POST['id_number'] ?? ''),
                (string) ($_POST['guest_name'] ?? '')
            );
            $_SESSION['msg_success'][] = $enabled ? 'Senior Citizen / PWD 20% discount applied.' : 'Senior Citizen / PWD discount removed.';
        } elseif ($opsAction === 'precheckin') {
            $ops->savePreCheckIn($id, $_POST);
            $_SESSION['msg_success'][] = 'Guest registration card saved.';
        }
        header($back);
        exit;
    }
}
