<?php

namespace DevCarl\Extensions\Venues\Controllers;

use PDO;
use DevCarl\Common\Services\Csrf;
use DevCarl\Common\Utils\FileUtils;
use DevCarl\Controllers\PageController;

/**
 * Public Venues & Events page controller (GET listing + POST event booking).
 */
final class VenuesController extends PageController
{
    public const TIME_SLOTS = [
        'full_day' => 'Full Day (8:00 AM – 10:00 PM)',
        'morning' => 'Morning (8:00 AM – 1:00 PM)',
        'afternoon' => 'Afternoon (2:00 PM – 7:00 PM)',
        'evening' => 'Evening (6:00 PM – 11:00 PM)',
    ];

    public const EVENT_TYPES = [
        'Wedding',
        'Conference',
        'Corporate Seminar',
        'Banquet / Gala',
        'Birthday / Anniversary',
        'Private Dinner',
        'Other Event',
    ];

    public const SETUP_STYLES = [
        'Banquet Rounds',
        'Theater',
        'Classroom',
        'U-Shape',
        'Cocktail Standing',
        'Boardroom',
    ];

    public function index($myPage)
    {
        parent::view($myPage, false);

        $category = trim((string) ($_GET['category'] ?? ''));
        $minGuests = max(0, (int) ($_GET['guests'] ?? 0));
        $checkDate = trim((string) ($_GET['date'] ?? ''));
        $checkSlot = trim((string) ($_GET['slot'] ?? 'full_day'));
        if (!isset(self::TIME_SLOTS[$checkSlot])) {
            $checkSlot = 'full_day';
        }
        if ($checkDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkDate)) {
            $checkDate = '';
        }

        $allVenues = $this->loadVenues();
        $categories = [];
        foreach ($allVenues as $v) {
            $cat = (string) ($v['category'] ?? '');
            if ($cat !== '') {
                $categories[$cat] = true;
            }
        }
        $bookedMap = $checkDate !== '' ? $this->bookedVenueIds($checkDate, $checkSlot) : [];

        $filtered = [];
        foreach ($allVenues as $v) {
            $v['is_booked'] = isset($bookedMap[(int) $v['id']]);
            if ($category !== '' && strcasecmp((string) $v['category'], $category) !== 0) {
                continue;
            }
            if ($minGuests > 0 && max((int) $v['capacity_seated'], (int) $v['capacity_standing']) < $minGuests) {
                continue;
            }
            $filtered[] = $v;
        }

        $this->viewData['venues'] = $filtered;
        $this->viewData['venueCategories'] = array_keys($categories);
        $this->viewData['filterCategory'] = $category;
        $this->viewData['filterGuests'] = $minGuests;
        $this->viewData['filterDate'] = $checkDate;
        $this->viewData['filterSlot'] = $checkSlot;
        $this->viewData['timeSlots'] = self::TIME_SLOTS;
        $this->viewData['eventTypes'] = self::EVENT_TYPES;
        $this->viewData['setupStyles'] = self::SETUP_STYLES;
        $this->viewData['currencySign'] = defined('PMS_DEFAULT_CURRENCY_SIGN') && PMS_DEFAULT_CURRENCY_SIGN !== ''
            ? (string) PMS_DEFAULT_CURRENCY_SIGN
            : '₱';
        $this->viewData['csrf_token'] = Csrf::generateToken();
        $this->viewData['venueFlash'] = $_SESSION['venue_flash'] ?? null;
        unset($_SESSION['venue_flash']);
        $this->viewData['venueFormOld'] = $_SESSION['venue_form_old'] ?? [];
        unset($_SESSION['venue_form_old']);

        $this->render($myPage->getPageTemplate());
    }

    public function submit($myPage)
    {
        $redirectPath = (string) ($myPage->path ?? '/venues');

        if (!Csrf::verifyToken('post')) {
            $_SESSION['venue_flash'] = [
                'type' => 'error',
                'message' => 'Your session expired. Please refresh the page and try again.',
            ];
            header('Location: ' . $redirectPath);
            exit;
        }

        $venueId = (int) ($_POST['id_venue'] ?? 0);
        $eventType = trim((string) ($_POST['event_type'] ?? ''));
        $eventDate = trim((string) ($_POST['event_date'] ?? ''));
        $timeSlot = trim((string) ($_POST['time_slot'] ?? 'full_day'));
        $guests = max(1, (int) ($_POST['guests'] ?? 0));
        $setupStyle = trim((string) ($_POST['setup_style'] ?? 'Banquet Rounds'));
        $clientName = trim((string) ($_POST['client_name'] ?? ''));
        $clientEmail = trim((string) ($_POST['client_email'] ?? ''));
        $clientPhone = trim((string) ($_POST['client_phone'] ?? ''));
        $company = trim((string) ($_POST['company'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));

        $old = [
            'id_venue' => $venueId,
            'event_type' => $eventType,
            'event_date' => $eventDate,
            'time_slot' => $timeSlot,
            'guests' => $guests,
            'setup_style' => $setupStyle,
            'client_name' => $clientName,
            'client_email' => $clientEmail,
            'client_phone' => $clientPhone,
            'company' => $company,
            'notes' => $notes,
        ];

        $errors = [];
        $venue = $this->findVenueById($venueId);
        if ($venue === null) {
            $errors[] = 'Please select a valid venue.';
        }
        if (!in_array($eventType, self::EVENT_TYPES, true)) {
            $eventType = 'Other Event';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate) || $eventDate < date('Y-m-d')) {
            $errors[] = 'Please choose a valid upcoming event date.';
        }
        if (!isset(self::TIME_SLOTS[$timeSlot])) {
            $errors[] = 'Please select a valid time slot.';
        }
        if ($venue !== null) {
            $maxCap = max((int) $venue['capacity_seated'], (int) $venue['capacity_standing']);
            if ($maxCap > 0 && $guests > $maxCap) {
                $errors[] = 'Guest count exceeds the venue capacity of ' . $maxCap . ' guests.';
            }
        }
        if ($clientName === '') {
            $errors[] = 'Please enter your full name.';
        }
        if (!filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($clientPhone === '') {
            $errors[] = 'Please enter your contact phone number.';
        }
        if ($errors === [] && $this->hasConflict($venueId, $eventDate, $timeSlot)) {
            $errors[] = 'Sorry, this venue is already reserved for the selected date and time slot. Please choose another date or slot.';
        }

        if ($errors !== []) {
            $_SESSION['venue_flash'] = ['type' => 'error', 'message' => implode(' ', $errors)];
            $_SESSION['venue_form_old'] = $old;
            header('Location: ' . $redirectPath . '#venue-book');
            exit;
        }

        $estimatedTotal = $this->computeRate($venue, $timeSlot);
        $reference = $this->generateReference();
        $now = time();

        $ins = $this->pms_db->prepare(
            'INSERT INTO pm_venue_booking (reference, id_venue, event_type, event_date, time_slot, guests, setup_style, client_name, client_email, client_phone, company, estimated_total, status, notes, add_date, edit_date)'
            . ' VALUES (:ref, :id_venue, :event_type, :event_date, :time_slot, :guests, :setup_style, :client_name, :client_email, :client_phone, :company, :total, :status, :notes, :add_date, :edit_date)'
        );
        $ok = $ins && $ins->execute([
            ':ref' => $reference,
            ':id_venue' => $venueId,
            ':event_type' => $eventType,
            ':event_date' => $eventDate,
            ':time_slot' => $timeSlot,
            ':guests' => $guests,
            ':setup_style' => in_array($setupStyle, self::SETUP_STYLES, true) ? $setupStyle : 'Banquet Rounds',
            ':client_name' => $clientName,
            ':client_email' => $clientEmail,
            ':client_phone' => $clientPhone,
            ':company' => $company,
            ':total' => $estimatedTotal,
            ':status' => 'pending',
            ':notes' => $notes,
            ':add_date' => $now,
            ':edit_date' => $now,
        ]);

        if ($ok) {
            $cur = defined('PMS_DEFAULT_CURRENCY_SIGN') && PMS_DEFAULT_CURRENCY_SIGN !== '' ? (string) PMS_DEFAULT_CURRENCY_SIGN : '₱';
            $_SESSION['venue_flash'] = [
                'type' => 'success',
                'reference' => $reference,
                'message' => 'Thank you, ' . $clientName . '! Your reservation request for ' . $venue['title']
                    . ' on ' . date('F j, Y', strtotime($eventDate)) . ' (' . self::TIME_SLOTS[$timeSlot] . ') has been received.'
                    . ' Estimated rate: ' . $cur . number_format($estimatedTotal, 2) . '. Our events team will contact you shortly to confirm.',
            ];
        } else {
            $_SESSION['venue_flash'] = [
                'type' => 'error',
                'message' => 'Could not save your booking request right now. Please try again.',
            ];
            $_SESSION['venue_form_old'] = $old;
        }

        header('Location: ' . $redirectPath);
        exit;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function loadVenues(): array
    {
        if (!$this->pms_db instanceof PDO) {
            return [];
        }
        $stmt = $this->pms_db->query('SELECT * FROM pm_venue WHERE checked = 1 ORDER BY `rank` ASC, id ASC');
        $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        if ($rows === []) {
            return [];
        }

        $ids = array_map(static fn($r) => (int) $r['id'], $rows);
        $inIds = implode(',', $ids);
        $imagesByVenue = [];
        $fStmt = $this->pms_db->query("SELECT id, id_item, file FROM pm_venue_file WHERE checked = 1 AND type = 'image' AND id_item IN ({$inIds}) ORDER BY `rank` ASC, id ASC");
        foreach ($fStmt ? ($fStmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $f) {
            $vid = (int) $f['id_item'];
            if (isset($imagesByVenue[$vid])) {
                continue;
            }
            $file = basename((string) $f['file']);
            $abs = SYSBASE . 'public/medias/venue/big/' . (int) $f['id'] . '/' . $file;
            if (is_file($abs)) {
                $imagesByVenue[$vid] = FileUtils::publicFileUrl($abs);
            }
        }

        foreach ($rows as &$row) {
            $vid = (int) $row['id'];
            $row['photo'] = $imagesByVenue[$vid] ?? trim((string) ($row['image_url'] ?? ''));
            $row['amenity_list'] = array_values(array_filter(array_map('trim', explode(',', (string) ($row['amenities'] ?? '')))));
        }
        unset($row);

        return $rows;
    }

    private function findVenueById(int $id): ?array
    {
        if ($id <= 0 || !$this->pms_db instanceof PDO) {
            return null;
        }
        $stmt = $this->pms_db->prepare('SELECT * FROM pm_venue WHERE id = :id AND checked = 1 LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int,bool>
     */
    private function bookedVenueIds(string $date, string $slot): array
    {
        $stmt = $this->pms_db->prepare(
            "SELECT id_venue, time_slot FROM pm_venue_booking WHERE event_date = :d AND status IN ('pending', 'confirmed')"
        );
        $stmt->execute([':d' => $date]);
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            if ($this->slotsOverlap($slot, (string) $r['time_slot'])) {
                $map[(int) $r['id_venue']] = true;
            }
        }
        return $map;
    }

    private function hasConflict(int $venueId, string $date, string $slot): bool
    {
        $stmt = $this->pms_db->prepare(
            "SELECT time_slot FROM pm_venue_booking WHERE id_venue = :vid AND event_date = :d AND status IN ('pending', 'confirmed')"
        );
        $stmt->execute([':vid' => $venueId, ':d' => $date]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) ?: [] as $existingSlot) {
            if ($this->slotsOverlap($slot, (string) $existingSlot)) {
                return true;
            }
        }
        return false;
    }

    private function slotsOverlap(string $a, string $b): bool
    {
        if ($a === 'full_day' || $b === 'full_day') {
            return true;
        }
        if ($a === $b) {
            return true;
        }
        // Afternoon (2 PM–7 PM) overlaps Evening (6 PM–11 PM)
        return ($a === 'afternoon' && $b === 'evening') || ($a === 'evening' && $b === 'afternoon');
    }

    private function computeRate(array $venue, string $slot): float
    {
        $full = (float) ($venue['price_full_day'] ?? 0);
        $half = (float) ($venue['price_half_day'] ?? 0);
        if ($slot === 'full_day') {
            return $full;
        }
        return $half > 0 ? $half : round($full * 0.65, 2);
    }

    private function generateReference(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return 'VEN-' . $code;
    }
}
