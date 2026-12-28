<?php

namespace DevCarl\Extensions\Multiresorts\Admin;

use DevCarl\Admin\Controllers\ModuleController;
use DevCarl\Common\Services\Csrf;
use DevCarl\Common\Services\OptionStore;
use DevCarl\Common\Services\RolePermissions;
use DevCarl\Extensions\Multiresorts\Admin\Rates\RatesAccess;
use DevCarl\Extensions\Multiresorts\Admin\Rates\RatesFormat;
use DevCarl\Extensions\Multiresorts\Booking\BookingMailer;
use DevCarl\Extensions\Multiresorts\Pricing\Stay;
use DevCarl\Extensions\Multiresorts\Repositories\BookingRepository;
use DevCarl\Extensions\Multiresorts\Services\PmsOperationsService;
use DevCarl\Extensions\Multiresorts\Services\RoomTransferService;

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

    public const REPORT_ROLES = ['administrator', 'manager', 'hotel'];

    private function role(): string
    {
        return (string) ($_SESSION['user']['type'] ?? '');
    }

    private function isHousekeeping(): bool
    {
        return !RolePermissions::allows($this->pms_db, 'booking.list') && RolePermissions::allows($this->pms_db, 'hk.board');
    }

    private function redirectHousekeeping(): void
    {
        $_SESSION['msg_notice'][] = 'Your role does not have permission to open that section.';
        header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=housekeeping');
        exit;
    }

    public function frontdesk($action = '', $display = ''): void
    {
        if (!RolePermissions::allows($this->pms_db, 'booking.frontdesk')) {
            if (RolePermissions::allows($this->pms_db, 'hk.board')) {
                $this->redirectHousekeeping();
            }
            \DevCarl\Admin\Models\AdminContext::denyAccess();
        }
        $ops = new PmsOperationsService($this->pms_db);
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST' && Csrf::verifyToken('post')) {
            $redirectDate = Stay::isDate((string) ($_POST['date'] ?? '')) ? '&date=' . rawurlencode((string) $_POST['date']) : '';
            if ((string) ($_POST['do'] ?? '') === 'scan_pass') {
                $rawPass = trim((string) ($_POST['pass'] ?? ''));
                $booking = $this->findBookingByPass($rawPass);
                if ($booking !== null && $this->adminContext->ownsItem($this->pms_db, 'pm_booking', (int) $booking['id'])) {
                    $bookingId = (int) $booking['id'];
                    $stayOps = $ops->getStayOps($bookingId);
                    $guestName = trim((string) ($booking['firstname'] ?? '') . ' ' . (string) ($booking['lastname'] ?? '')) ?: 'Guest';
                    $stageLabel = ucwords(str_replace('_', ' ', (string) ($stayOps['stage'] ?? PmsOperationsService::STAGE_EXPECTED)));
                    $notes = [];
                    if (!empty($stayOps['archived_at'])) {
                        $notes[] = 'Archived — restore if needed';
                    }
                    $pre = is_array($stayOps['precheckin'] ?? null) ? $stayOps['precheckin'] : null;
                    if ($pre !== null) {
                        $idCount = (!empty($pre['id_front_url']) ? 1 : 0) + (!empty($pre['id_back_url']) ? 1 : 0);
                        $notes[] = $idCount > 0 ? 'Pre-check-in complete (' . $idCount . ' ID photo' . ($idCount === 1 ? '' : 's') . ')' : 'Pre-check-in submitted';
                    }
                    $detail = $notes !== [] ? ' · ' . implode(' · ', $notes) : '';
                    $_SESSION['msg_success'][] = 'Pass verified: ' . $guestName . ' (' . $booking['reference'] . ') — ' . $stageLabel . $detail . '.';
                    header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=form&id=' . $bookingId);
                    exit;
                }
                $_SESSION['msg_error'][] = $rawPass === ''
                    ? 'Enter or scan a Digital Check-In Pass, booking reference, or OR number.'
                    : 'No booking found for "' . mb_substr($rawPass, 0, 80) . '".';
                header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=frontdesk' . $redirectDate);
                exit;
            }

            $bookingId = (int) ($_POST['booking_id'] ?? 0);
            $stage = (string) ($_POST['stage'] ?? '');
            if ($bookingId > 0 && $stage !== '' && $this->adminContext->can('booking', 'edit')) {
                $booking = (new BookingRepository($this->pms_db))->find($bookingId);
                if ($booking !== null && $this->adminContext->ownsItem($this->pms_db, 'pm_booking', $bookingId)) {
                    $ops->setStage($booking, $stage, $this->actor());
                    $_SESSION['msg_success'][] = 'Updated booking ' . $booking['reference'] . ' to ' . ucwords(str_replace('_', ' ', $stage)) . '.';
                }
            }
            header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=frontdesk' . $redirectDate);
            exit;
        }

        $date = trim((string) ($_GET['date'] ?? Stay::today()));
        $this->viewData = array_merge($this->viewData, [
            'fdSummary' => $ops->frontDeskSummary($this->hotelIds(), $date),
            'fdFormat' => new RatesFormat(),
            'csrf_token' => Csrf::generateToken(),
            'canEdit' => $this->adminContext->can('booking', 'edit') && RolePermissions::allows($this->pms_db, 'booking.checkin'),
            'canViewReports' => RolePermissions::allows($this->pms_db, 'finance.reports'),
        ]);
        $this->render('frontdesk', 'module', $this->module->name);
    }

    /**
     * Resolve a booking from a scanned Digital Check-In Pass payload
     * (PHH|<reference>|<OR-number>|<arrival>), a booking reference, or an OR number.
     */
    private function findBookingByPass(string $rawPass): ?array
    {
        $clean = strtoupper(trim($rawPass));
        if ($clean === '') {
            return null;
        }

        $refCandidate = '';
        $orCandidate = '';
        if (str_starts_with($clean, 'PHH|')) {
            $parts = explode('|', $clean);
            $refCandidate = trim((string) ($parts[1] ?? ''));
            $orCandidate = trim((string) ($parts[2] ?? ''));
        } elseif (str_starts_with($clean, 'OR-')) {
            $orCandidate = $clean;
        } else {
            $refCandidate = $clean;
        }

        $repo = new BookingRepository($this->pms_db);
        if ($refCandidate !== '') {
            $compact = preg_replace('/[^A-Z0-9]/', '', $refCandidate) ?? '';
            $dashed = strlen($compact) === 8 ? substr($compact, 0, 4) . '-' . substr($compact, 4) : $refCandidate;
            $stmt = $this->pms_db->prepare('SELECT id FROM pm_booking WHERE UPPER(reference) = :ref_exact OR UPPER(reference) = :ref_dashed LIMIT 1');
            if ($stmt !== false && $stmt->execute([':ref_exact' => $refCandidate, ':ref_dashed' => $dashed])) {
                $id = (int) $stmt->fetchColumn();
                if ($id > 0) {
                    return $repo->find($id);
                }
            }
        }

        if ($orCandidate !== '') {
            $allOps = (new OptionStore($this->pms_db))->all('pms_ops');
            foreach ($allOps as $key => $val) {
                if (!str_starts_with((string) $key, 'stay_') || !is_array($val)) {
                    continue;
                }
                if (strtoupper(trim((string) ($val['or_number'] ?? ''))) === $orCandidate) {
                    $id = (int) substr((string) $key, 5);
                    if ($id > 0) {
                        return $repo->find($id);
                    }
                }
            }
        }

        return null;
    }

    public function housekeeping($action = '', $display = ''): void
    {
        if (!RolePermissions::allows($this->pms_db, 'hk.board')) {
            \DevCarl\Admin\Models\AdminContext::denyAccess();
        }
        $ops = new PmsOperationsService($this->pms_db);
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST' && Csrf::verifyToken('post')) {
            if (!RolePermissions::allows($this->pms_db, 'hk.update') && !RolePermissions::allows($this->pms_db, 'hk.todos')) {
                $_SESSION['msg_error'][] = 'Your role has read-only access to the Housekeeping Board.';
                header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=housekeeping');
                exit;
            }
            $do = (string) ($_POST['do'] ?? 'save_unit');
            $roomId = (int) ($_POST['room_id'] ?? 0);
            $returnRoom = $roomId > 0 ? '&room=' . $roomId : '';

            if ($do === 'bulk_update') {
                $status = (string) ($_POST['bulk_status'] ?? PmsOperationsService::HK_CLEAN);
                $assignee = trim((string) ($_POST['bulk_assignee'] ?? ''));
                $selectedUnits = array_values(array_unique(array_filter(array_map('intval', is_array($_POST['units'] ?? null) ? $_POST['units'] : []), static fn(int $u): bool => $u > 0)));
                if ($roomId > 0 && $selectedUnits !== []) {
                    foreach ($selectedUnits as $unitNum) {
                        $existing = $ops->getHousekeeping($roomId, $unitNum);
                        $finalAssignee = $assignee !== '' ? $assignee : (string) $existing['assignee'];
                        $ops->setHousekeeping($roomId, $unitNum, $status, $finalAssignee, (string) $existing['note'], $this->actor(), $existing['tasks']);
                    }
                    $_SESSION['msg_success'][] = sprintf(
                        'Updated %d room unit%s to %s.',
                        count($selectedUnits),
                        count($selectedUnits) === 1 ? '' : 's',
                        PmsOperationsService::HK_LABELS[$status] ?? $status
                    );
                } else {
                    $_SESSION['msg_error'][] = 'Select at least one room unit to update.';
                }
            } else {
                $unit = (int) ($_POST['unit'] ?? 0);
                $status = (string) ($_POST['status'] ?? PmsOperationsService::HK_CLEAN);
                $assignee = (string) ($_POST['assignee'] ?? '');
                $note = (string) ($_POST['note'] ?? '');
                $tasks = isset($_POST['tasks_present'])
                    ? (is_array($_POST['tasks'] ?? null) ? array_map('strval', $_POST['tasks']) : [])
                    : null;
                if ($roomId > 0 && $unit > 0) {
                    $ops->setHousekeeping($roomId, $unit, $status, $assignee, $note, $this->actor(), $tasks);
                    $_SESSION['msg_success'][] = 'Unit #' . $unit . ' updated to ' . (PmsOperationsService::HK_LABELS[$status] ?? $status) . '.';
                }
            }

            header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=housekeeping' . $returnRoom);
            exit;
        }

        $isHk = !RolePermissions::allows($this->pms_db, 'hk.guest_names');
        $units = $ops->housekeepingUnits($this->hotelIds());
        // Strip guest PII (name, reference, booking link) and refs in notes from Housekeeping role.
        if ($isHk) {
            foreach ($units as &$unit) {
                if (is_array($unit['occupiedBy'] ?? null)) {
                    $unit['occupiedBy'] = [
                        'departure' => (int) ($unit['occupiedBy']['departure'] ?? 0),
                    ];
                }
                if (!empty($unit['note'])) {
                    $unit['note'] = trim((string) preg_replace('/\s*\((?:DEMO-|[A-Z0-9]{4}-)[A-Z0-9→\s-]+\)/u', '', (string) $unit['note']));
                }
            }
            unset($unit);
        }

        $this->viewData = array_merge($this->viewData, [
            'hkUnits' => $units,
            'isHousekeeping' => $isHk,
            'openRoomId' => (int) ($_GET['room'] ?? 0),
            'csrf_token' => Csrf::generateToken(),
        ]);
        $this->render('housekeeping', 'module', $this->module->name);
    }

    public function reports($action = '', $display = ''): void
    {
        if (!RolePermissions::allows($this->pms_db, 'finance.reports')) {
            if (RolePermissions::allows($this->pms_db, 'hk.board') && !RolePermissions::allows($this->pms_db, 'booking.frontdesk')) {
                $this->redirectHousekeeping();
            }
            $_SESSION['msg_notice'][] = 'Revenue reports are restricted by your role permissions.';
            header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=frontdesk');
            exit;
        }
        $ops = new PmsOperationsService($this->pms_db);
        $from = trim((string) ($_GET['from'] ?? Stay::addDays(Stay::today(), -29)));
        $to = trim((string) ($_GET['to'] ?? Stay::today()));
        $report = $ops->reports($this->hotelIds(), $from, $to);

        if (($_GET['format'] ?? '') === 'csv') {
            if (!RolePermissions::allows($this->pms_db, 'finance.export_csv')) {
                $_SESSION['msg_error'][] = 'Your role does not have permission to export CSV reports.';
                header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=reports');
                exit;
            }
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
        if (!RolePermissions::allows($this->pms_db, 'booking.folio')) {
            if (RolePermissions::allows($this->pms_db, 'hk.board')) {
                $this->redirectHousekeeping();
            }
            \DevCarl\Admin\Models\AdminContext::denyAccess();
        }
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
        $transferGroup = (new RoomTransferService($this->pms_db, RatesAccess::language()))->groupSummary($id);
        $hotel = (new BookingMailer($this->pms_db))->hotel($booking);

        $this->viewData = array_merge($this->viewData, [
            'booking' => $booking,
            'hotel' => $hotel,
            'stayOps' => $stayOps,
            'folio' => $folio,
            'transferGroup' => $transferGroup,
            'invoiceFormat' => new RatesFormat(),
        ]);
        $this->render('invoice', 'module', $this->module->name);
    }

    public function transferQuote($action = '', $display = ''): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $in = array_merge($_GET, $_POST);
        $id = (int) ($in['id'] ?? 0);
        if (!$this->adminContext->can('booking', 'edit') || $id <= 0 || !$this->adminContext->ownsItem($this->pms_db, 'pm_booking', $id)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Permission denied.']);
            return;
        }
        $booking = (new BookingRepository($this->pms_db))->find($id);
        if ($booking === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Booking not found.']);
            return;
        }
        $date = trim((string) ($in['date'] ?? ''));
        $roomId = (int) ($in['room'] ?? 0);
        $planId = (int) ($in['plan'] ?? 0);
        $overrideRaw = trim((string) ($in['override'] ?? ''));
        $override = $overrideRaw !== '' && is_numeric($overrideRaw) && (float) $overrideRaw > 0 ? (float) $overrideRaw : null;
        try {
            $quote = (new RoomTransferService($this->pms_db, RatesAccess::language()))->quote($booking, $date, $roomId, $planId, $override);
            $fmt = new RatesFormat();
            $quote['formatted'] = [
                'oldTotal' => $fmt->cents((int) $quote['oldTotalCents']),
                'seg1Total' => $fmt->cents((int) $quote['seg1TotalCents']),
                'seg2Total' => $quote['seg2TotalCents'] !== null ? $fmt->cents((int) $quote['seg2TotalCents']) : null,
                'combinedTotal' => $quote['combinedTotalCents'] !== null ? $fmt->cents((int) $quote['combinedTotalCents']) : null,
                'delta' => $quote['deltaCents'] !== null ? ($quote['deltaCents'] >= 0 ? '+' : '−') . $fmt->cents(abs((int) $quote['deltaCents'])) : null,
            ];
            echo json_encode(['ok' => true] + $quote);
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    public function extendQuote($action = '', $display = ''): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $in = array_merge($_GET, $_POST);
        $id = (int) ($in['id'] ?? 0);
        if (!$this->adminContext->can('booking', 'edit') || $id <= 0 || !$this->adminContext->ownsItem($this->pms_db, 'pm_booking', $id)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Permission denied.']);
            return;
        }
        $booking = (new BookingRepository($this->pms_db))->find($id);
        if ($booking === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Booking not found.']);
            return;
        }
        $newDep = trim((string) ($in['departure'] ?? ''));
        $switchRoom = !empty($in['switch']);
        $roomId = (int) ($in['room'] ?? 0);
        $planId = (int) ($in['plan'] ?? 0);
        $overrideRaw = trim((string) ($in['override'] ?? ''));
        $override = $overrideRaw !== '' && is_numeric($overrideRaw) && (float) $overrideRaw > 0 ? (float) $overrideRaw : null;
        try {
            $quote = (new RoomTransferService($this->pms_db, RatesAccess::language()))->quoteExtension($booking, $newDep, $switchRoom, $roomId, $planId, $override);
            $fmt = new RatesFormat();
            $quote['formatted'] = [
                'oldTotal' => $fmt->cents((int) $quote['oldTotalCents']),
                'newTotal' => $fmt->cents((int) $quote['newTotalCents']),
                'delta' => ($quote['deltaCents'] >= 0 ? '+' : '−') . $fmt->cents(abs((int) $quote['deltaCents'])),
            ];
            echo json_encode(['ok' => true] + $quote);
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    public function folioAction($action = '', $display = ''): void
    {
        $id = (int) ($_POST['booking_id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);
        $opsAction = (string) ($_POST['ops_action'] ?? '');
        if ($opsAction === 'extend_quote' || $opsAction === 'transfer_quote') {
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST' || !Csrf::verifyToken('post')) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token. Please refresh the page.']);
                exit;
            }
            if ($opsAction === 'extend_quote') {
                $this->extendQuote($action, $display);
            } else {
                $this->transferQuote($action, $display);
            }
            exit;
        }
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
            $chgTitle = trim((string) ($_POST['title'] ?? ''));
            $chgAmount = (float) ($_POST['amount'] ?? 0);
            if ($chgTitle === '' || $chgAmount <= 0) {
                $_SESSION['msg_error'][] = 'Enter a charge description and a positive amount.';
            } else {
                $ops->addFolioCharge(
                    $id,
                    $chgTitle,
                    (string) ($_POST['category'] ?? 'other'),
                    $chgAmount,
                    max(1, (int) ($_POST['qty'] ?? 1)),
                    $this->actor()
                );
                $_SESSION['msg_success'][] = 'Incidental folio charge added.';
            }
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
        } elseif ($opsAction === 'transfer_room') {
            $transferDate = trim((string) ($_POST['transfer_date'] ?? ''));
            $newRoomId = (int) ($_POST['new_room_id'] ?? 0);
            $newUnitRaw = (int) ($_POST['new_unit'] ?? 0);
            $newUnit = $newUnitRaw > 0 ? $newUnitRaw : null;
            $newPlanId = (int) ($_POST['new_rate_plan_id'] ?? 0);
            $overrideRaw = trim((string) ($_POST['override_amount'] ?? ''));
            $override = $overrideRaw !== '' && is_numeric($overrideRaw) && (float) $overrideRaw > 0 ? (float) $overrideRaw : null;
            $markOldDirty = !empty($_POST['mark_old_dirty']);
            $reason = (string) ($_POST['reason'] ?? '');
            try {
                $res = (new RoomTransferService($this->pms_db, RatesAccess::language()))->execute(
                    $booking,
                    $transferDate,
                    $newRoomId,
                    $newUnit,
                    $newPlanId,
                    $override,
                    $markOldDirty,
                    $reason,
                    $this->actor()
                );
                $fmt = new RatesFormat();
                $_SESSION['msg_success'][] = 'Room transferred to ' . $res['newRoomTitle'] . ' (' . $res['newUnitLabel'] . ') as booking ' . $res['toReference']
                    . '. Combined total: ' . $fmt->cents((int) $res['combinedTotalCents']) . ' (shared ' . $res['orNumber'] . ').'
                    . (!empty($res['markedDirty']) ? ' Vacated room marked Dirty for Housekeeping.' : '');
                header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=form&id=' . (int) $res['toBookingId']);
                exit;
            } catch (\Throwable $e) {
                $_SESSION['msg_error'][] = $e->getMessage();
            }
        } elseif ($opsAction === 'extend_stay') {
            $newDep = trim((string) ($_POST['new_departure'] ?? ''));
            $switchRoom = !empty($_POST['switch_room']);
            $newRoomId = (int) ($_POST['ext_room_id'] ?? 0);
            $newUnitRaw = (int) ($_POST['ext_unit'] ?? 0);
            $newUnit = $newUnitRaw > 0 ? $newUnitRaw : null;
            $newPlanId = (int) ($_POST['ext_rate_plan_id'] ?? 0);
            $overrideRaw = trim((string) ($_POST['ext_override_amount'] ?? ''));
            $override = $overrideRaw !== '' && is_numeric($overrideRaw) && (float) $overrideRaw > 0 ? (float) $overrideRaw : null;
            $reason = (string) ($_POST['ext_reason'] ?? '');
            try {
                $res = (new RoomTransferService($this->pms_db, RatesAccess::language()))->executeExtension(
                    $booking,
                    $newDep,
                    $switchRoom,
                    $newRoomId,
                    $newUnit,
                    $newPlanId,
                    $override,
                    $reason,
                    $this->actor()
                );
                $fmt = new RatesFormat();
                if ($res['mode'] === 'in_place') {
                    $_SESSION['msg_success'][] = 'Stay extended to ' . $res['newDeparture'] . ' (+' . $res['addedNights'] . ' nt). New total: ' . $fmt->cents((int) $res['newTotalCents']) . ' (+' . $fmt->cents(max(0, (int) $res['deltaCents'])) . ').';
                    header($back);
                    exit;
                }
                $_SESSION['msg_success'][] = 'Stay extended in ' . $res['newRoomTitle'] . ' (' . $res['newUnitLabel'] . ') as linked booking ' . $res['reference'] . '. Combined total: ' . $fmt->cents((int) $res['newTotalCents']) . ' (shared ' . $res['orNumber'] . ').';
                header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/module=booking&view=form&id=' . (int) $res['bookingId']);
                exit;
            } catch (\Throwable $e) {
                $_SESSION['msg_error'][] = $e->getMessage();
            }
        }
        header($back);
        exit;
    }
}
