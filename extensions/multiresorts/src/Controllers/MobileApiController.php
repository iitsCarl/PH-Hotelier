<?php

namespace DevCarl\Extensions\Multiresorts\Controllers;

use DevCarl\Common\Services\OptionStore;
use DevCarl\Common\Utils\AuthUtils;
use DevCarl\Common\Utils\HtmlUtils;
use DevCarl\Extensions\Multiresorts\Booking\BookingMailer;
use DevCarl\Extensions\Multiresorts\Booking\BookingService;
use DevCarl\Extensions\Multiresorts\Booking\BookingStatus;
use DevCarl\Extensions\Multiresorts\Booking\Cart;
use DevCarl\Extensions\Multiresorts\Booking\CustomerDetails;
use DevCarl\Extensions\Multiresorts\Booking\GuestCancellation;
use DevCarl\Extensions\Multiresorts\Booking\SearchService;
use DevCarl\Extensions\Multiresorts\Edition;
use DevCarl\Extensions\Multiresorts\Payments\PaymentMethod;
use DevCarl\Extensions\Multiresorts\Payments\PaymentService;
use DevCarl\Extensions\Multiresorts\Pricing\Stay;
use DevCarl\Extensions\Multiresorts\Repositories\AccountRepository;
use DevCarl\Extensions\Multiresorts\Repositories\ActivityRepository;
use DevCarl\Extensions\Multiresorts\Repositories\BookingRepository;
use DevCarl\Extensions\Multiresorts\Repositories\CatalogRepository;
use DevCarl\Extensions\Multiresorts\Repositories\PaymentRepository;
use DevCarl\Extensions\Multiresorts\Repositories\PricingRepository;
use DevCarl\Extensions\Multiresorts\Repositories\ReviewRepository;
use DevCarl\Extensions\Multiresorts\Services\PmsOperationsService;
use DevCarl\Extensions\Multiresorts\Services\RoomBlockService;
use DevCarl\Extensions\Multiresorts\Services\RoomTransferService;
use DevCarl\Extensions\Multiresorts\Services\SeasonalCalendarService;
use DevCarl\Extensions\Multiresorts\Settings;
use DevCarl\Extensions\Multiresorts\ViewHelper;

/**
 * REST JSON API for the PH Hotelier Flutter mobile app.
 * Reuses all existing repositories, pricing engine, booking service,
 * cancellation rules, reviews, accounts, and Xendit payment integration.
 */
final class MobileApiController
{
    public const PREFIX = 'multiresorts/api/v1/';
    private const TOKEN_SCOPE = 'mobile_api';
    private const TOKEN_TTL = 60 * 60 * 24 * 30; // 30 days

    private $db;
    private $lang;

    public function __construct($db)
    {
        $this->db = $db;
        $langId = defined('PMS_DEFAULT_LANG') ? (int) PMS_DEFAULT_LANG : 2;
        if (!defined('PMS_LANG_ID') || !defined('PMS_LANG_TAG') || !defined('PMS_LANG_ALIAS')) {
            $stmt = $db->prepare('SELECT id, tag FROM pm_lang WHERE id = :id LIMIT 1');
            $langRow = ($stmt && $stmt->execute([':id' => $langId])) ? $stmt->fetch(\PDO::FETCH_ASSOC) : null;
            if (!$langRow) {
                $stmt2 = $db->query('SELECT id, tag FROM pm_lang WHERE checked = 1 ORDER BY is_default DESC, id ASC LIMIT 1');
                $langRow = $stmt2 ? $stmt2->fetch(\PDO::FETCH_ASSOC) : null;
            }
            $langId = $langRow ? (int) $langRow['id'] : $langId;
            $langTag = $langRow ? (string) $langRow['tag'] : 'en';
            if (!defined('PMS_LANG_ID')) define('PMS_LANG_ID', $langId);
            if (!defined('PMS_LANG_TAG')) define('PMS_LANG_TAG', $langTag);
            if (!defined('PMS_LANG_ALIAS')) define('PMS_LANG_ALIAS', '');
            if (!defined('PMS_DEFAULT_LANG')) define('PMS_DEFAULT_LANG', $langId);
        }
        $this->lang = (int) PMS_LANG_ID;
        \DevCarl\Services\SiteContext::get($db);
    }

    public function bootstrap(): void
    {
        $this->preflight();
        $catalog = new CatalogRepository($this->db, $this->lang);
        $activitiesRepo = new ActivityRepository($this->db, $this->lang);
        $reviewsRepo = new ReviewRepository($this->db);

        $hotels = Edition::isResort()
            ? array_values(array_filter([$catalog->firstHotel()]))
            : $catalog->listHotels();
        $hotelIds = array_map(static fn($h) => (int) $h->id, $hotels);
        $summaries = $hotelIds !== [] ? $reviewsRepo->summaries($hotelIds) : [];
        $rooms = Edition::isResort() && $hotels !== []
            ? $hotels[0]->rooms
            : $catalog->listRooms();
        $activities = $activitiesRepo->listActivities(Edition::isResort() && $hotels !== [] ? (int) $hotels[0]->id : null);
        $firstHotel = $hotels[0] ?? null;

        $paymentConfig = $firstHotel !== null
            ? Settings::payment($this->db, (int) $firstHotel->id)
            : Settings::payment($this->db, 0);

        $this->json([
            'ok' => true,
            'app' => [
                'name' => defined('PMS_SITE_TITLE') ? (string) PMS_SITE_TITLE : 'PH Hotelier',
                'mode' => Edition::current(),
                'isResort' => Edition::isResort(),
                'currency' => [
                    'code' => defined('PMS_CURRENCY_CODE') ? (string) PMS_CURRENCY_CODE : 'PHP',
                    'symbol' => defined('PMS_CURRENCY_SIGN') ? (string) PMS_CURRENCY_SIGN : '₱',
                ],
                'timezone' => defined('PMS_TIME_ZONE') ? (string) PMS_TIME_ZONE : 'Asia/Manila',
                'limits' => $catalog->searchLimits(),
                'paymentMethods' => $this->paymentMethods($paymentConfig),
            ],
            'hotels' => array_values(array_map(fn($h) => $this->serializeHotel($h, $summaries[(int) $h->id] ?? null, false), $hotels)),
            'rooms' => array_values(array_map(fn($r) => $this->serializeRoom($r), $rooms)),
            'activities' => array_values(array_map(fn($a) => $this->serializeActivity($a), $activities)),
            'discountDays' => $hotels !== [] ? SeasonalCalendarService::discountDays($this->db, (int) $hotels[0]->id, Stay::today(), Stay::addDays(Stay::today(), 180)) : new \stdClass(),
            'countries' => ViewHelper::countries(),
        ]);
    }

    public function locations(): void
    {
        $this->preflight();
        $countries = ViewHelper::countries();
        $phIdx = array_search('Philippines', $countries, true);
        if ($phIdx !== false && $phIdx > 0) {
            unset($countries[$phIdx]);
            array_unshift($countries, 'Philippines');
            $countries = array_values($countries);
        } elseif ($phIdx === false) {
            array_unshift($countries, 'Philippines');
        }

        $locations = [];
        $file = dirname(__DIR__, 2) . '/public/data/locations.json';
        if (is_file($file)) {
            $decoded = json_decode((string) file_get_contents($file), true);
            if (is_array($decoded)) {
                $locations = $decoded;
            }
        }

        $this->json([
            'ok' => true,
            'countries' => $countries,
            'locations' => $locations,
        ]);
    }

    public function hotels(): void
    {
        $this->preflight();
        $catalog = new CatalogRepository($this->db, $this->lang);
        $reviewsRepo = new ReviewRepository($this->db);
        $hotels = Edition::isResort()
            ? array_values(array_filter([$catalog->firstHotel()]))
            : $catalog->listHotels();
        $hotelIds = array_map(static fn($h) => (int) $h->id, $hotels);
        $summaries = $hotelIds !== [] ? $reviewsRepo->summaries($hotelIds) : [];

        $this->json([
            'ok' => true,
            'hotels' => array_values(array_map(fn($h) => $this->serializeHotel($h, $summaries[(int) $h->id] ?? null, false), $hotels)),
        ]);
    }

    public function hotelDetail(): void
    {
        $this->preflight();
        $catalog = new CatalogRepository($this->db, $this->lang);
        $hotelId = (int) ($_GET['id'] ?? 0);
        $hotel = $hotelId > 0 ? $catalog->findHotelById($hotelId) : $catalog->firstHotel();
        if ($hotel === null) {
            $this->json(['ok' => false, 'error' => 'Hotel not found.'], 404);
            return;
        }
        $reviewsRepo = new ReviewRepository($this->db);
        $pricing = new PricingRepository($this->db, $this->lang);
        $summaries = $reviewsRepo->summaries([(int) $hotel->id]);
        $reviews = $reviewsRepo->published((int) $hotel->id, 20, 0);
        $services = $pricing->services((int) $hotel->id);
        $paymentConfig = Settings::payment($this->db, (int) $hotel->id);

        $this->json([
            'ok' => true,
            'hotel' => $this->serializeHotel($hotel, $summaries[(int) $hotel->id] ?? null, true),
            'services' => array_values(array_map(fn($s) => $this->serializeService($s), $services)),
            'reviews' => array_values(array_map(fn($rv) => $this->serializeReview($rv), $reviews)),
            'paymentMethods' => $this->paymentMethods($paymentConfig),
        ]);
    }

    public function rooms(): void
    {
        $this->preflight();
        $catalog = new CatalogRepository($this->db, $this->lang);
        $hotelId = (int) ($_GET['hotel'] ?? 0);
        if ($hotelId > 0) {
            $hotel = $catalog->findHotelById($hotelId);
            $rooms = $hotel !== null ? $hotel->rooms : [];
        } else {
            $rooms = $catalog->listRooms();
        }
        $this->json([
            'ok' => true,
            'rooms' => array_values(array_map(fn($r) => $this->serializeRoom($r), $rooms)),
        ]);
    }

    public function availability(): void
    {
        $this->preflight();
        $catalog = new CatalogRepository($this->db, $this->lang);
        $hotelId = (int) ($_GET['hotel'] ?? 0);
        $hotel = $hotelId > 0 ? $catalog->findHotelById($hotelId) : $catalog->firstHotel();
        if ($hotel === null) {
            $this->json(['ok' => false, 'error' => 'Hotel not found.'], 404);
            return;
        }
        $arrival = trim((string) ($_GET['arrival'] ?? Stay::addDays(Stay::today(), 1)));
        $departure = trim((string) ($_GET['departure'] ?? Stay::addDays($arrival, 1)));
        if (!Stay::isDate($arrival) || !Stay::isDate($departure) || $departure <= $arrival) {
            $this->json(['ok' => false, 'error' => 'Please select valid check-in and check-out dates.'], 422);
            return;
        }
        $adults = max(1, min(30, (int) ($_GET['adults'] ?? 2)));
        $agesRaw = trim((string) ($_GET['ages'] ?? ''));
        $ages = [];
        if ($agesRaw !== '') {
            foreach (explode(',', $agesRaw) as $age) {
                $a = (int) trim($age);
                if ($a >= 0 && $a <= 17) {
                    $ages[] = $a;
                }
            }
        }
        $stay = Stay::create($arrival, $departure, $adults, $ages);
        $search = new SearchService($this->db, $this->lang);
        $rows = $search->quoteHotel($stay, (int) $hotel->id, 'Flexible rate');

        $roomMap = [];
        foreach ($hotel->rooms as $r) {
            $roomMap[(int) $r->id] = $r;
        }

        $results = [];
        foreach ($rows as $roomId => $quote) {
            $roomObj = $roomMap[(int) $roomId] ?? null;
            if ($roomObj === null) {
                continue;
            }
            $offers = [];
            foreach ($quote->offers as $offer) {
                if (!$offer->available) {
                    continue;
                }
                $offers[] = [
                    'planId' => (int) $offer->plan->id,
                    'title' => (string) $offer->plan->title,
                    'description' => (string) $offer->plan->description,
                    'mealPlan' => (string) $offer->plan->mealPlan,
                    'refundable' => (bool) $offer->plan->refundable,
                    'freeCancellationDays' => $offer->plan->freeCancellationDays,
                    'roomAmountCents' => (int) $offer->roomAmount,
                    'vatCents' => (int) $offer->vatAmount,
                    'totalCents' => (int) $offer->total,
                    'perNightCents' => (int) round($offer->total / max(1, count($offer->nights))),
                    'nights' => $offer->nights,
                ];
            }
            usort($offers, static fn($a, $b) => $a['totalCents'] <=> $b['totalCents']);

            $unavailableLabel = null;
            if (!$quote->isAvailable()) {
                $unavailableLabel = RoomBlockService::guestLabelForRange($this->db, (int) $roomObj->id, $arrival, $departure);
            }
            $results[] = [
                'room' => $this->serializeRoom($roomObj),
                'available' => $quote->isAvailable(),
                'availableUnits' => (int) $quote->availableUnits,
                'hostsAll' => $quote->isAvailable() && $adults <= max(1, (int) $roomObj->maxAdults) && ($adults + count($ages)) <= max(1, (int) $roomObj->maxPeople),
                'reasons' => $quote->reasons,
                'unavailableLabel' => $unavailableLabel,
                'minStay' => $quote->minStay,
                'maxStay' => $quote->maxStay,
                'offers' => $offers,
            ];
        }

        $pricing = new PricingRepository($this->db, $this->lang);
        $this->json([
            'ok' => true,
            'hotelId' => (int) $hotel->id,
            'arrival' => $arrival,
            'departure' => $departure,
            'nights' => $stay->nightCount(),
            'adults' => $adults,
            'ages' => $ages,
            'results' => $results,
            'services' => array_values(array_map(fn($s) => $this->serializeService($s), $pricing->services((int) $hotel->id))),
        ]);
    }

    public function services(): void
    {
        $this->preflight();
        $catalog = new CatalogRepository($this->db, $this->lang);
        $hotelId = (int) ($_GET['hotel'] ?? 0);
        $hotel = $hotelId > 0 ? $catalog->findHotelById($hotelId) : $catalog->firstHotel();
        if ($hotel === null) {
            $this->json(['ok' => false, 'error' => 'Hotel not found.'], 404);
            return;
        }
        $pricing = new PricingRepository($this->db, $this->lang);
        $this->json([
            'ok' => true,
            'services' => array_values(array_map(fn($s) => $this->serializeService($s), $pricing->services((int) $hotel->id))),
        ]);
    }

    public function activities(): void
    {
        $this->preflight();
        $repo = new ActivityRepository($this->db, $this->lang);
        $hotelId = (int) ($_GET['hotel'] ?? 0);
        $list = $repo->listActivities($hotelId > 0 ? $hotelId : null);
        $this->json([
            'ok' => true,
            'activities' => array_values(array_map(fn($a) => $this->serializeActivity($a), $list)),
        ]);
    }

    public function quote(): void
    {
        $this->preflight();
        $body = $this->readJson();
        $built = $this->buildCart($body);
        if (!$built['ok']) {
            $this->json(['ok' => false, 'error' => $built['error']], 422);
            return;
        }
        /** @var Cart $cart */
        $cart = $built['cart'];
        $hotel = $built['hotel'];
        $service = new BookingService($this->db, $this->lang);
        $quote = $service->quote($cart, Stay::today(), 'Flexible rate');
        $payment = Settings::payment($this->db, (int) $hotel->id);

        $methods = [];
        foreach ($this->paymentMethods($payment) as $m) {
            $dueNow = $payment->amountDue($m['code'], $quote->total, $quote->firstNight());
            $m['dueNowCents'] = (int) $dueNow;
            $methods[] = $m;
        }

        $this->json([
            'ok' => true,
            'bookable' => $quote->isBookable(),
            'nights' => $cart->isActivityOnly() ? 0 : Stay::daysBetween($cart->arrival(), $cart->departure()),
            'roomsAmountCents' => (int) $quote->roomAmount,
            'extrasAmountCents' => (int) $quote->extrasAmount,
            'activitiesAmountCents' => (int) $quote->activitiesAmount,
            'discountAmountCents' => (int) $quote->discount,
            'couponCode' => $quote->coupon !== null ? (string) $quote->coupon->code : '',
            'couponError' => (string) ($quote->couponError ?? ''),
            'taxes' => array_values(array_map(static fn($t) => [
                'name' => (string) $t['tax']->name,
                'included' => (bool) $t['tax']->isIncluded(),
                'amountCents' => (int) $t['amount'],
            ], $quote->taxes)),
            'totalCents' => (int) $quote->total,
            'firstNightCents' => (int) $quote->firstNight(),
            'services' => array_values(array_map(static fn($s) => [
                'id' => (int) $s['service']->id,
                'title' => (string) $s['service']->title,
                'quantity' => (int) $s['quantity'],
                'mandatory' => (bool) $s['service']->mandatory,
                'amountCents' => (int) $s['amount'],
            ], $quote->extras)),
            'paymentMethods' => $methods,
        ]);
    }

    public function createBooking(): void
    {
        $this->preflight();
        $body = $this->readJson();
        $built = $this->buildCart($body);
        if (!$built['ok']) {
            $this->json(['ok' => false, 'error' => $built['error']], 422);
            return;
        }
        /** @var Cart $cart */
        $cart = $built['cart'];
        $hotel = $built['hotel'];

        $customerData = is_array($body['customer'] ?? null) ? $body['customer'] : [];
        $customerData['consent'] = '1';
        $customer = CustomerDetails::fromPost($customerData);
        if (!$customer->validate(true)) {
            $this->json(['ok' => false, 'error' => 'Please complete all required guest details.', 'fields' => $customer->errors], 422);
            return;
        }

        $method = trim((string) ($body['paymentMethod'] ?? PaymentMethod::ARRIVAL));
        $paymentConfig = Settings::payment($this->db, (int) $hotel->id);
        if (!$paymentConfig->offers($method)) {
            $offered = $this->paymentMethods($paymentConfig);
            $method = $offered[0]['code'] ?? PaymentMethod::ARRIVAL;
        }

        $roomTitles = [];
        foreach ($hotel->rooms as $room) {
            $roomTitles[(int) $room->id] = (string) $room->title;
        }

        $user = $this->authUser();
        $service = new BookingService($this->db, $this->lang);
        $preview = $service->quote($cart, Stay::today(), 'Flexible rate');
        if (!$preview->isBookable()) {
            $this->json(['ok' => false, 'error' => 'One or more selected rooms are no longer available for these dates.'], 409);
            return;
        }

        $expectedTotal = isset($body['expectedTotalCents']) ? (int) $body['expectedTotalCents'] : (int) $preview->total;
        $result = $service->place(
            $cart,
            $customer,
            $hotel,
            $roomTitles,
            $expectedTotal,
            $method,
            $paymentConfig,
            $user !== null ? (int) $user['id'] : null,
            Stay::today(),
            'Flexible rate'
        );

        if (!$result->isPlaced()) {
            $this->json(['ok' => false, 'error' => $this->friendlyError((string) $result->error)], 409);
            return;
        }

        $booking = (new BookingRepository($this->db))->find((int) $result->id);
        if ($booking === null) {
            $this->json(['ok' => false, 'error' => 'Booking was created, please check My Bookings.'], 500);
            return;
        }

        $paymentUrl = null;
        if (PaymentMethod::isOnline($method) && (string) $booking['status'] === BookingStatus::AWAITING_PAYMENT) {
            try {
                $mailer = new BookingMailer($this->db);
                $bookingLink = $mailer->guestLink($booking);
                if ($bookingLink === '') {
                    $token = (string) ($booking['token'] ?? $result->key);
                    $bookingLink = $this->absoluteUrl('/booking?ref=' . rawurlencode((string) $booking['reference']) . '&key=' . rawurlencode($token));
                }
                $started = (new PaymentService($this->db))->start($booking, $method, $bookingLink, (string) $hotel->title, 'en');
                $paymentUrl = $started['url'] ?? null;
            } catch (\Throwable $e) {
                error_log('Mobile API payment start failed for ' . $booking['reference'] . ': ' . $e->getMessage());
            }
        }

        $this->json([
            'ok' => true,
            'booking' => $this->serializeBooking($booking, $hotel),
            'paymentUrl' => $paymentUrl,
        ], 201);
    }

    public function lookupBooking(): void
    {
        $this->preflight();
        $reference = strtoupper(trim((string) ($_GET['reference'] ?? '')));
        $email = strtolower(trim((string) ($_GET['email'] ?? '')));
        if ($reference === '' || $email === '') {
            $this->json(['ok' => false, 'error' => 'Booking reference and email are required.'], 422);
            return;
        }
        $repo = new BookingRepository($this->db);
        $stmt = $this->db->prepare('SELECT id FROM pm_booking WHERE UPPER(reference) = :ref AND LOWER(email) = :email LIMIT 1');
        $stmt->execute([':ref' => $reference, ':email' => $email]);
        $id = (int) $stmt->fetchColumn();
        $booking = $id > 0 ? $repo->find($id) : null;
        if ($booking === null || (new PmsOperationsService($this->db))->isArchived((int) $booking['id'])) {
            $this->json(['ok' => false, 'error' => 'No booking matched that reference and email.'], 404);
            return;
        }
        $hotel = (new CatalogRepository($this->db, $this->lang))->findHotelById((int) $booking['id_hotel']);
        $this->json([
            'ok' => true,
            'booking' => $this->serializeBooking($booking, $hotel),
        ]);
    }

    public function cancelBooking(): void
    {
        $this->preflight();
        $body = $this->readJson();
        $reference = strtoupper(trim((string) ($body['reference'] ?? '')));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $user = $this->authUser();

        $repo = new BookingRepository($this->db);
        if ($reference === '') {
            $this->json(['ok' => false, 'error' => 'Booking reference is required.'], 422);
            return;
        }
        $stmt = $this->db->prepare('SELECT id FROM pm_booking WHERE UPPER(reference) = :ref LIMIT 1');
        $stmt->execute([':ref' => $reference]);
        $id = (int) $stmt->fetchColumn();
        $booking = $id > 0 ? $repo->find($id) : null;
        if ($booking === null) {
            $this->json(['ok' => false, 'error' => 'Booking not found.'], 404);
            return;
        }

        $ownerMatch = $user !== null && ((int) ($booking['id_user'] ?? 0) === (int) $user['id'] || strcasecmp((string) $booking['email'], (string) $user['email']) === 0);
        $emailMatch = $email !== '' && strcasecmp((string) $booking['email'], $email) === 0;
        if (!$ownerMatch && !$emailMatch) {
            $this->json(['ok' => false, 'error' => 'Not authorized to cancel this booking.'], 403);
            return;
        }

        $hotel = (new CatalogRepository($this->db, $this->lang))->findHotelById((int) $booking['id_hotel']);
        $allowed = GuestCancellation::allowedBy($hotel !== null ? $hotel->onlineCancellation : null, true);
        $eval = GuestCancellation::evaluate($booking, $allowed, Stay::today());
        if (empty($eval['possible'])) {
            $this->json(['ok' => false, 'error' => 'This booking can no longer be cancelled online. Please contact the hotel.'], 409);
            return;
        }

        if (!$repo->changeStatus((int) $booking['id'], (string) $booking['status'], BookingStatus::CANCELLED)) {
            $this->json(['ok' => false, 'error' => 'This booking cannot be cancelled in its current state.'], 409);
            return;
        }
        $repo->markCancelledBy((int) $booking['id'], 'guest');
        try {
            (new PaymentService($this->db))->refundForCancellation($booking);
        } catch (\Throwable $e) {
            error_log('Mobile API refund check: ' . $e->getMessage());
        }
        $updated = $repo->find((int) $booking['id']) ?? $booking;
        $this->json(['ok' => true, 'booking' => $this->serializeBooking($updated, $hotel)]);
    }

    public function login(): void
    {
        $this->preflight();
        $body = $this->readJson();
        $identifier = trim((string) ($body['email'] ?? $body['login'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        if ($identifier === '' || $password === '') {
            $this->json(['ok' => false, 'error' => 'Email and password are required.'], 422);
            return;
        }
        $stmt = $this->db->prepare('SELECT id, firstname, lastname, email, login, pass, type, checked FROM pm_user WHERE (LOWER(email) = LOWER(:email) OR LOWER(login) = LOWER(:login)) LIMIT 1');
        $stmt->execute([':email' => $identifier, ':login' => $identifier]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$user || (int) $user['checked'] !== 1 || !AuthUtils::verifyPassword($password, (string) $user['pass'])) {
            $this->json(['ok' => false, 'error' => 'Invalid email or password.'], 401);
            return;
        }
        $token = $this->issueToken((int) $user['id']);
        $customer = (new AccountRepository($this->db))->customer((int) $user['id']);
        $this->json([
            'ok' => true,
            'token' => $token,
            'user' => $this->serializeUser($user, $customer),
        ]);
    }

    public function register(): void
    {
        $this->preflight();
        $body = $this->readJson();
        $firstname = trim((string) ($body['firstname'] ?? ''));
        $lastname = trim((string) ($body['lastname'] ?? ''));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');
        $phone = trim((string) ($body['phone'] ?? ''));

        if ($firstname === '' || $lastname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            $this->json(['ok' => false, 'error' => 'Enter your name, a valid email, and a password (at least 6 characters).'], 422);
            return;
        }

        $check = $this->db->prepare('SELECT id FROM pm_user WHERE LOWER(email) = :email OR LOWER(login) = :login LIMIT 1');
        $check->execute([':email' => $email, ':login' => $email]);
        if ($check->fetchColumn()) {
            $this->json(['ok' => false, 'error' => 'An account with this email already exists.'], 409);
            return;
        }

        $now = time();
        $ins = $this->db->prepare('INSERT INTO pm_user (firstname, lastname, email, login, pass, type, add_date, edit_date, checked) VALUES (:fn, :ln, :email, :login, :pass, :type, :add_date, :edit_date, 1)');
        $ins->execute([
            ':fn' => mb_substr($firstname, 0, 100),
            ':ln' => mb_substr($lastname, 0, 100),
            ':email' => $email,
            ':login' => $email,
            ':pass' => password_hash($password, PASSWORD_DEFAULT),
            ':type' => 'registered',
            ':add_date' => $now,
            ':edit_date' => $now,
        ]);
        $userId = (int) $this->db->lastInsertId();
        $accountRepo = new AccountRepository($this->db);
        $accountRepo->saveCustomer($userId, [
            'firstname' => $firstname,
            'lastname' => $lastname,
            'phone' => $phone,
            'company' => '',
            'address' => '',
            'postcode' => '',
            'city' => '',
            'country' => 'Philippines',
        ]);
        $token = $this->issueToken($userId);
        $this->json([
            'ok' => true,
            'token' => $token,
            'user' => [
                'id' => $userId,
                'firstname' => $firstname,
                'lastname' => $lastname,
                'email' => $email,
                'phone' => $phone,
                'company' => '',
                'address' => '',
                'postcode' => '',
                'city' => '',
                'country' => 'Philippines',
                'role' => 'registered',
            ],
        ], 201);
    }

    public function account(): void
    {
        $this->preflight();
        $user = $this->authUser();
        if ($user === null) {
            $this->json(['ok' => false, 'error' => 'Please sign in first.'], 401);
            return;
        }
        $accountRepo = new AccountRepository($this->db);
        $bookingRepo = new BookingRepository($this->db);
        $catalog = new CatalogRepository($this->db, $this->lang);
        $customer = $accountRepo->customer((int) $user['id']);
        $rows = $accountRepo->bookings((int) $user['id'], (string) $user['email'], 50);

        $opsService = new PmsOperationsService($this->db);
        $hotelsCache = [];
        $bookings = [];
        foreach ($rows as $row) {
            if ($opsService->isArchived((int) $row['id'])) {
                continue;
            }
            $full = $bookingRepo->find((int) $row['id']) ?? $row;
            $hId = (int) ($full['id_hotel'] ?? 0);
            if ($hId > 0 && !array_key_exists($hId, $hotelsCache)) {
                $hotelsCache[$hId] = $catalog->findHotelById($hId);
            }
            $bookings[] = $this->serializeBooking($full, $hotelsCache[$hId] ?? null);
        }

        $this->json([
            'ok' => true,
            'user' => $this->serializeUser($user, $customer),
            'bookings' => $bookings,
        ]);
    }

    public function updateProfile(): void
    {
        $this->preflight();
        $user = $this->authUser();
        if ($user === null) {
            $this->json(['ok' => false, 'error' => 'Please sign in first.'], 401);
            return;
        }
        $body = $this->readJson();
        $details = CustomerDetails::fromPost($body);
        if (!$details->validateAccount()) {
            $this->json(['ok' => false, 'error' => 'First name and last name are required.', 'fields' => $details->errors], 422);
            return;
        }
        $accountRepo = new AccountRepository($this->db);
        $values = [];
        foreach (CustomerDetails::ACCOUNT_FIELDS as $field) {
            $values[$field] = $details->values[$field] ?? '';
        }
        $accountRepo->saveCustomer((int) $user['id'], $values);
        $upd = $this->db->prepare('UPDATE pm_user SET firstname = :fn, lastname = :ln, edit_date = :now WHERE id = :id');
        $upd->execute([':fn' => $values['firstname'], ':ln' => $values['lastname'], ':now' => time(), ':id' => (int) $user['id']]);
        $user['firstname'] = $values['firstname'];
        $user['lastname'] = $values['lastname'];
        $this->json([
            'ok' => true,
            'user' => $this->serializeUser($user, $accountRepo->customer((int) $user['id'])),
        ]);
    }

    public function uploadAvatar(): void
    {
        $this->preflight();
        $user = $this->authUser();
        if ($user === null) {
            $this->json(['ok' => false, 'error' => 'Please sign in first.'], 401);
            return;
        }
        $userId = (int) $user['id'];
        $body = $this->readJson();
        $store = new OptionStore($this->db);
        $accountRepo = new AccountRepository($this->db);
        $dir = SYSBASE . 'public/medias/uploads/avatars';

        if (!empty($body['remove'])) {
            $prev = $store->get('mobile_avatar', 'user_' . $userId, '');
            if (is_string($prev) && strpos($prev, '/medias/uploads/avatars/') === 0) {
                $oldFile = SYSBASE . 'public' . $prev;
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }
            $store->delete('mobile_avatar', 'user_' . $userId);
            $this->json([
                'ok' => true,
                'avatarUrl' => '',
                'user' => $this->serializeUser($user, $accountRepo->customer($userId)),
            ]);
            return;
        }

        $raw = (string) ($body['avatar'] ?? '');
        if ($raw === '') {
            $this->json(['ok' => false, 'error' => 'Please select an image to upload.'], 422);
            return;
        }
        if (preg_match('/^data:image\/[a-z0-9.+-]+;base64,(.+)$/is', $raw, $m)) {
            $raw = $m[1];
        }
        $bytes = base64_decode($raw, true);
        if ($bytes === false || $bytes === '') {
            $this->json(['ok' => false, 'error' => 'Invalid image data.'], 422);
            return;
        }
        if (strlen($bytes) > 2 * 1024 * 1024) {
            $this->json(['ok' => false, 'error' => 'Avatar image must be 2 MB or smaller.'], 422);
            return;
        }
        $info = @getimagesizefromstring($bytes);
        $mime = is_array($info) ? strtolower((string) ($info['mime'] ?? '')) : '';
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($extMap[$mime])) {
            $this->json(['ok' => false, 'error' => 'Only JPG, PNG, or WebP images are supported.'], 422);
            return;
        }

        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            $this->json(['ok' => false, 'error' => 'Could not prepare avatar storage on the server.'], 500);
            return;
        }

        // Remove previous avatar file for this user if present.
        $prev = $store->get('mobile_avatar', 'user_' . $userId, '');
        if (is_string($prev) && strpos($prev, '/medias/uploads/avatars/') === 0) {
            $oldFile = SYSBASE . 'public' . $prev;
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }

        $filename = 'user_' . $userId . '_' . bin2hex(random_bytes(6)) . '.' . $extMap[$mime];
        $path = $dir . '/' . $filename;
        if (@file_put_contents($path, $bytes) === false) {
            $this->json(['ok' => false, 'error' => 'Failed to save avatar image.'], 500);
            return;
        }

        $relUrl = '/medias/uploads/avatars/' . $filename;
        $store->set('mobile_avatar', 'user_' . $userId, $relUrl);

        $this->json([
            'ok' => true,
            'avatarUrl' => $this->absoluteUrl($relUrl),
            'user' => $this->serializeUser($user, $accountRepo->customer($userId)),
        ]);
    }

    private function avatarUrl(int $userId): string
    {
        if ($userId <= 0) {
            return '';
        }
        $rel = (new OptionStore($this->db))->get('mobile_avatar', 'user_' . $userId, '');
        if (!is_string($rel) || $rel === '') {
            return '';
        }
        return $this->absoluteUrl($rel);
    }

    public function logout(): void
    {
        $this->preflight();
        $token = $this->bearerToken();
        if ($token !== '') {
            (new OptionStore($this->db))->delete(self::TOKEN_SCOPE, $this->tokenKey($token));
        }
        $this->json(['ok' => true]);
    }

    public function submitReview(): void
    {
        $this->preflight();
        $user = $this->authUser();
        if ($user === null) {
            $this->json(['ok' => false, 'error' => 'Please sign in to leave a review.'], 401);
            return;
        }
        $body = $this->readJson();
        $reference = strtoupper(trim((string) ($body['reference'] ?? '')));
        $rating = max(1, min(5, (int) ($body['rating'] ?? 5)));
        $title = trim((string) ($body['title'] ?? ''));
        $comment = trim((string) ($body['comment'] ?? ''));
        if ($reference === '' || $comment === '') {
            $this->json(['ok' => false, 'error' => 'Booking reference and comment are required.'], 422);
            return;
        }
        $stmt = $this->db->prepare('SELECT id FROM pm_booking WHERE UPPER(reference) = :ref LIMIT 1');
        $stmt->execute([':ref' => $reference]);
        $bookingId = (int) $stmt->fetchColumn();
        $booking = $bookingId > 0 ? (new BookingRepository($this->db))->find($bookingId) : null;
        if ($booking === null || ((int) ($booking['id_user'] ?? 0) !== (int) $user['id'] && strcasecmp((string) $booking['email'], (string) $user['email']) !== 0)) {
            $this->json(['ok' => false, 'error' => 'Booking not found for this account.'], 404);
            return;
        }
        $saved = (new ReviewRepository($this->db))->saveForBooking($booking, [
            'rating' => $rating,
            'title' => mb_substr($title, 0, 120),
            'comment' => mb_substr($comment, 0, 1500),
        ], time());
        $this->json(['ok' => $saved, 'message' => $saved ? 'Thank you! Your review has been submitted.' : 'Unable to save review right now.']);
    }

    /** @return array{ok:bool,error?:string,cart?:Cart,hotel?:object} */
    private function buildCart(array $body): array
    {
        $catalog = new CatalogRepository($this->db, $this->lang);
        $hotelId = (int) ($body['hotelId'] ?? 0);
        $hotel = $hotelId > 0 ? $catalog->findHotelById($hotelId) : $catalog->firstHotel();
        if ($hotel === null) {
            return ['ok' => false, 'error' => 'Hotel not found.'];
        }
        $arrival = trim((string) ($body['arrival'] ?? ''));
        $departure = trim((string) ($body['departure'] ?? ''));
        $roomsInput = is_array($body['rooms'] ?? null) ? $body['rooms'] : [];
        $storage = [];
        $now = time();
        $cart = new Cart($storage, $now);

        if ($roomsInput !== []) {
            if (!Stay::isDate($arrival) || !Stay::isDate($departure) || $departure <= $arrival) {
                return ['ok' => false, 'error' => 'Please select valid check-in and check-out dates.'];
            }
            $units = [];
            foreach ($roomsInput as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $units[] = [
                    'room' => (int) ($item['roomId'] ?? 0),
                    'plan' => (int) ($item['planId'] ?? 0),
                    'adults' => max(1, (int) ($item['adults'] ?? 2)),
                    'ages' => is_array($item['ages'] ?? null) ? array_values(array_map('intval', $item['ages'])) : [],
                ];
            }
            $cart->replace((int) $hotel->id, $arrival, $departure, $units, $now);
        }

        if (is_array($body['extras'] ?? null)) {
            $extras = [];
            foreach ($body['extras'] as $serviceId => $qty) {
                $extras[(int) $serviceId] = max(0, (int) $qty);
            }
            $cart->setExtras($extras, $now);
        }

        if (is_array($body['activities'] ?? null)) {
            foreach ($body['activities'] as $act) {
                if (!is_array($act)) {
                    continue;
                }
                $aId = (int) ($act['activityId'] ?? 0);
                $date = (string) ($act['date'] ?? '');
                $time = (string) ($act['time'] ?? '');
                $aAdults = max(0, (int) ($act['adults'] ?? 0));
                $aChildren = max(0, (int) ($act['children'] ?? 0));
                if ($aId <= 0 || !Stay::isDate($date) || $time === '' || ($aAdults + $aChildren) <= 0) {
                    continue;
                }
                if ($cart->isEmpty() && $roomsInput === []) {
                    $cart->bookActivity((int) $hotel->id, $aId, $date, $time, $aAdults, $aChildren, $now);
                } else {
                    $cart->addActivity($aId, $date, $time, $aAdults, $aChildren, $now);
                }
            }
        }

        $coupon = trim((string) ($body['coupon'] ?? ''));
        if ($coupon !== '') {
            $cart->setCoupon($coupon, $now);
        }

        if ($cart->isEmpty()) {
            return ['ok' => false, 'error' => 'Please select at least one room or activity.'];
        }

        return ['ok' => true, 'cart' => $cart, 'hotel' => $hotel];
    }

    private function serializeHotel($hotel, ?array $ratingSummary, bool $includeRooms): array
    {
        $photos = [];
        foreach ($hotel->images ?? [] as $img) {
            $url = ViewHelper::imageUrl('hotel', $img, 'big');
            if ($url !== '') {
                $photos[] = $this->absoluteUrl($url);
            }
        }
        $data = [
            'id' => (int) $hotel->id,
            'title' => (string) $hotel->title,
            'subtitle' => (string) $hotel->subtitle,
            'alias' => (string) $hotel->alias,
            'description' => trim(strip_tags((string) HtmlUtils::sanitizeRichText($hotel->text !== '' ? $hotel->text : $hotel->descr))),
            'stars' => (int) $hotel->stars,
            'address' => (string) $hotel->address,
            'lat' => $hotel->lat !== null ? (float) $hotel->lat : null,
            'lng' => $hotel->lng !== null ? (float) $hotel->lng : null,
            'email' => (string) $hotel->email,
            'phone' => (string) $hotel->phone,
            'checkIn' => $hotel->checkIn !== '' ? ViewHelper::time((string) $hotel->checkIn) : '3:00 PM',
            'checkOut' => $hotel->checkOut !== '' ? ViewHelper::time((string) $hotel->checkOut) : '11:00 AM',
            'minPrice' => (float) $hotel->minPrice,
            'onlineCancellation' => (bool) $hotel->onlineCancellation,
            'bookingMode' => (string) $hotel->bookingMode,
            'rating' => $ratingSummary !== null ? [
                'average' => (float) ($ratingSummary['average'] ?? 0),
                'count' => (int) ($ratingSummary['count'] ?? 0),
            ] : null,
            'photos' => $photos,
            'facilities' => array_values(array_map(static fn($f) => [
                'name' => (string) $f->name,
                'icon' => (string) ($f->icon !== '' ? $f->icon : 'check'),
            ], $hotel->facilities ?? [])),
        ];
        if ($includeRooms) {
            $data['rooms'] = array_values(array_map(fn($r) => $this->serializeRoom($r), $hotel->rooms ?? []));
        }
        return $data;
    }

    private function serializeRoom($room): array
    {
        $photos = [];
        foreach ($room->images ?? [] as $img) {
            $url = ViewHelper::imageUrl('room', $img, 'big');
            if ($url !== '') {
                $photos[] = $this->absoluteUrl($url);
            }
        }
        return [
            'id' => (int) $room->id,
            'hotelId' => (int) $room->hotelId,
            'hotelTitle' => (string) $room->hotelTitle,
            'title' => (string) $room->title,
            'subtitle' => (string) $room->subtitle,
            'alias' => (string) $room->alias,
            'description' => trim(strip_tags((string) HtmlUtils::sanitizeRichText($room->text !== '' ? $room->text : $room->descr))),
            'maxAdults' => (int) $room->maxAdults,
            'maxChildren' => (int) $room->maxChildren,
            'maxPeople' => (int) $room->maxPeople,
            'size' => $room->size !== null ? (int) $room->size : null,
            'price' => (float) $room->price,
            'photos' => $photos,
            'facilities' => array_values(array_map(static fn($f) => [
                'name' => (string) $f->name,
                'icon' => (string) ($f->icon !== '' ? $f->icon : 'check'),
            ], $room->facilities ?? [])),
        ];
    }

    private function serializeService($service): array
    {
        return [
            'id' => (int) $service->id,
            'title' => (string) $service->title,
            'description' => (string) ($service->description ?? ''),
            'priceCents' => (int) ($service->price ?? 0),
            'basis' => (string) ($service->basis ?? 'stay'),
            'target' => (string) ($service->target ?? 'booking'),
            'mandatory' => (bool) ($service->mandatory ?? false),
            'maxQuantity' => (int) ($service->maxQuantity ?? 1),
            'icon' => (string) ($service->icon ?? 'bell-concierge'),
        ];
    }

    private function serializeActivity($hotelActivity): array
    {
        $act = $hotelActivity->activity;
        $photos = [];
        foreach ($hotelActivity->images ?? [] as $img) {
            $url = ViewHelper::imageUrl('hotel_activity', $img, 'big');
            if ($url !== '') {
                $photos[] = $this->absoluteUrl($url);
            }
        }
        $today = Stay::today();
        $days = $act !== null ? $act->upcomingDays($today, 45, 10, [], date('H:i')) : [];
        $schedule = [];
        foreach ($days as $day) {
            $schedule[] = [
                'date' => $day['date'],
                'slots' => array_values(array_map(static fn($slot) => [
                    'time' => (string) $slot['time'],
                    'label' => ViewHelper::time((string) $slot['time']),
                    'left' => (int) $slot['left'],
                ], $day['slots'])),
            ];
        }
        return [
            'id' => $act !== null ? (int) $act->id : (int) $hotelActivity->id,
            'title' => (string) $hotelActivity->title,
            'subtitle' => (string) $hotelActivity->subtitle,
            'description' => trim(strip_tags((string) HtmlUtils::sanitizeRichText($hotelActivity->text !== '' ? $hotelActivity->text : $hotelActivity->descr))),
            'meetingPoint' => (string) $hotelActivity->meetingPoint,
            'durationMinutes' => $act !== null ? (int) $act->duration : 60,
            'capacity' => $act !== null ? (int) $act->capacity : 10,
            'priceAdultCents' => $act !== null ? (int) $act->fromPrice($today) : 0,
            'priceChildCents' => $act !== null ? (int) $act->childPrice : 0,
            'standalone' => $act !== null ? (bool) $act->standalone : true,
            'photos' => $photos,
            'schedule' => $schedule,
        ];
    }

    private function serializeReview(array $rv): array
    {
        return [
            'id' => (int) ($rv['id'] ?? 0),
            'author' => trim((string) ($rv['firstname'] ?? 'Guest') . ' ' . mb_substr((string) ($rv['lastname'] ?? ''), 0, 1)),
            'rating' => (int) ($rv['rating'] ?? 5),
            'title' => (string) ($rv['title'] ?? ''),
            'comment' => (string) ($rv['comment'] ?? ''),
            'reply' => (string) ($rv['reply'] ?? ''),
            'date' => isset($rv['add_date']) ? date('M j, Y', (int) $rv['add_date']) : '',
        ];
    }

    public function bookingPass(): void
    {
        $this->preflight();
        $reference = strtoupper(trim((string) ($_GET['reference'] ?? '')));
        $email = strtolower(trim((string) ($_GET['email'] ?? '')));
        $booking = $this->resolveAuthorizedBooking($reference, $email);
        if ($booking === null) {
            $this->json(['ok' => false, 'error' => 'Booking not found or unauthorized.'], 404);
            return;
        }
        $ops = new PmsOperationsService($this->db);
        $ops->ensureOrNumber((int) $booking['id']);
        $stayOps = $ops->getStayOps((int) $booking['id']);
        $folio = $ops->computeFolio($booking, $stayOps);
        $transferGroup = (new RoomTransferService($this->db, $this->lang))->groupSummary((int) $booking['id']);
        $hotel = (new CatalogRepository($this->db, $this->lang))->findHotelById((int) $booking['id_hotel']);

        $units = [];
        foreach ($booking['rooms'] ?? [] as $room) {
            $rId = (int) ($room['id_room'] ?? 0);
            $u = isset($room['unit']) ? (int) $room['unit'] : 0;
            $hk = ($rId > 0 && $u > 0) ? $ops->getHousekeeping($rId, $u) : null;
            $units[] = [
                'roomTitle' => (string) ($room['room_title'] ?? ''),
                'unit' => $u > 0 ? $u : null,
                'housekeepingStatus' => $hk ? (string) $hk['status'] : PmsOperationsService::HK_CLEAN,
            ];
        }

        $qrPayload = 'PHH|' . $booking['reference'] . '|' . $folio['orNumber'] . '|' . gmdate('Y-m-d', (int) $booking['arrival']);
        $this->json([
            'ok' => true,
            'pass' => [
                'reference' => (string) $booking['reference'],
                'orNumber' => (string) $folio['orNumber'],
                'qrPayload' => $qrPayload,
                'status' => (string) $booking['status'],
                'stage' => (string) ($stayOps['stage'] ?? PmsOperationsService::STAGE_EXPECTED),
                'hotelTitle' => $hotel !== null ? (string) $hotel->title : 'PH Hotelier',
                'guestName' => trim((string) ($booking['firstname'] ?? '') . ' ' . (string) ($booking['lastname'] ?? '')),
                'arrival' => gmdate('Y-m-d', (int) $booking['arrival']),
                'departure' => gmdate('Y-m-d', (int) $booking['departure']),
                'checkInTime' => $hotel !== null && $hotel->checkIn !== '' ? ViewHelper::time((string) $hotel->checkIn) : '3:00 PM',
                'checkOutTime' => $hotel !== null && $hotel->checkOut !== '' ? ViewHelper::time((string) $hotel->checkOut) : '11:00 AM',
                'units' => $units,
                'precheckin' => $stayOps['precheckin'],
                'balanceCents' => (int) ($transferGroup !== null ? $transferGroup['balanceCents'] : $folio['balanceCents']),
                'transfer' => $transferGroup !== null ? $this->serializeTransfer($transferGroup) : null,
            ],
        ]);
    }

    public function preCheckIn(): void
    {
        $this->preflight();
        $body = $this->readJson();
        $reference = strtoupper(trim((string) ($body['reference'] ?? '')));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $booking = $this->resolveAuthorizedBooking($reference, $email);
        if ($booking === null) {
            $this->json(['ok' => false, 'error' => 'Booking not found or unauthorized.'], 404);
            return;
        }
        $idNumber = trim((string) ($body['idNumber'] ?? ''));
        if ($idNumber === '') {
            $this->json(['ok' => false, 'error' => 'Valid government ID or passport number is required.'], 422);
            return;
        }
        $ops = new PmsOperationsService($this->db);
        $existingOps = $ops->getStayOps((int) $booking['id']);
        $existingPre = is_array($existingOps['precheckin'] ?? null) ? $existingOps['precheckin'] : [];

        $payload = [
            'id_type' => (string) ($body['idType'] ?? 'Passport'),
            'id_number' => $idNumber,
            'eta' => (string) ($body['eta'] ?? '3:00 PM'),
            'vehicle_plate' => (string) ($body['vehiclePlate'] ?? ''),
            'notes' => (string) ($body['notes'] ?? ''),
            'signature_name' => (string) ($body['signatureName'] ?? trim(($booking['firstname'] ?? '') . ' ' . ($booking['lastname'] ?? ''))),
            'consent' => !empty($body['consent']),
            'sc_pwd_type' => (string) ($body['scPwdType'] ?? ''),
            'sc_pwd_id' => (string) ($body['scPwdId'] ?? ''),
        ];

        foreach (['front' => 'idFrontImage', 'back' => 'idBackImage'] as $side => $field) {
            $urlKey = 'id_' . $side . '_url';
            $removeKey = 'removeId' . ucfirst($side);
            $prevRel = (string) ($existingPre[$urlKey] ?? '');
            if (!empty($body[$removeKey])) {
                $this->deletePreCheckInImage($prevRel);
                $payload[$urlKey] = '';
            } elseif (!empty($body[$field]) && is_string($body[$field])) {
                $stored = $this->storePreCheckInImage((int) $booking['id'], $side, $body[$field], $prevRel);
                if ($stored === null) {
                    $this->json(['ok' => false, 'error' => 'Invalid ID ' . $side . ' photo. Use JPG, PNG, or WebP up to 4 MB.'], 422);
                    return;
                }
                $payload[$urlKey] = $stored;
            }
        }

        $updated = $ops->savePreCheckIn((int) $booking['id'], $payload);
        $this->json([
            'ok' => true,
            'message' => 'Pre-check-in registration saved.',
            'precheckin' => $this->normalizePreCheckIn($updated['precheckin'] ?? null),
        ]);
    }

    private function storePreCheckInImage(int $bookingId, string $side, string $raw, string $prevRel): ?string
    {
        if (preg_match('/^data:image\/[a-z0-9.+-]+;base64,(.+)$/is', $raw, $m)) {
            $raw = $m[1];
        }
        $bytes = base64_decode($raw, true);
        if ($bytes === false || $bytes === '' || strlen($bytes) > 4 * 1024 * 1024) {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        $mime = is_array($info) ? strtolower((string) ($info['mime'] ?? '')) : '';
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($extMap[$mime])) {
            return null;
        }
        $dir = SYSBASE . 'public/medias/uploads/precheckin_ids';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        $htaccess = $dir . '/.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "Options -Indexes\n");
        }
        $filename = 'id_' . $bookingId . '_' . $side . '_' . bin2hex(random_bytes(12)) . '.' . $extMap[$mime];
        if (@file_put_contents($dir . '/' . $filename, $bytes) === false) {
            return null;
        }
        $this->deletePreCheckInImage($prevRel);
        return '/medias/uploads/precheckin_ids/' . $filename;
    }

    private function deletePreCheckInImage(string $rel): void
    {
        if ($rel !== '' && strpos($rel, '/medias/uploads/precheckin_ids/') === 0) {
            $file = SYSBASE . 'public' . $rel;
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    private function normalizePreCheckIn(?array $pre): ?array
    {
        if (!is_array($pre)) {
            return null;
        }
        foreach (['id_front_url', 'id_back_url'] as $k) {
            if (!empty($pre[$k]) && is_string($pre[$k])) {
                $pre[$k] = $this->absoluteUrl($pre[$k]);
            }
        }
        return $pre;
    }

    public function bookingFolio(): void
    {
        $this->preflight();
        $reference = strtoupper(trim((string) ($_GET['reference'] ?? '')));
        $email = strtolower(trim((string) ($_GET['email'] ?? '')));
        $booking = $this->resolveAuthorizedBooking($reference, $email);
        if ($booking === null) {
            $this->json(['ok' => false, 'error' => 'Booking not found or unauthorized.'], 404);
            return;
        }
        $ops = new PmsOperationsService($this->db);
        $ops->ensureOrNumber((int) $booking['id']);
        $stayOps = $ops->getStayOps((int) $booking['id']);
        $folio = $ops->computeFolio($booking, $stayOps);
        $transferGroup = (new RoomTransferService($this->db, $this->lang))->groupSummary((int) $booking['id']);
        $hotel = (new CatalogRepository($this->db, $this->lang))->findHotelById((int) $booking['id_hotel']);

        $this->json([
            'ok' => true,
            'booking' => $this->serializeBooking($booking, $hotel),
            'folio' => $this->serializeFolio($folio),
            'transfer' => $transferGroup !== null ? $this->serializeTransfer($transferGroup) : null,
        ]);
    }

    private function serializeTransfer(array $tg): array
    {
        return [
            'groupId' => (string) $tg['groupId'],
            'orNumber' => (string) $tg['orNumber'],
            'firstCheckIn' => (string) $tg['firstArrival'],
            'lastCheckOut' => (string) $tg['lastDeparture'],
            'totalNights' => (int) $tg['totalNights'],
            'combinedTotal' => round(((int) $tg['finalTotalCents']) / 100, 2),
            'combinedPaid' => round(((int) $tg['paidCents']) / 100, 2),
            'combinedBalance' => round(((int) $tg['balanceCents']) / 100, 2),
            'segments' => array_values(array_map(static fn($s) => [
                'id' => (int) $s['id'],
                'reference' => (string) $s['reference'],
                'arrival' => (string) $s['arrival'],
                'departure' => (string) $s['departure'],
                'nights' => (int) $s['nights'],
                'stage' => (string) $s['stage'],
                'rooms' => $s['roomLabels'],
                'total' => round(((int) $s['totalCents']) / 100, 2),
                'paid' => round(((int) $s['paidCents']) / 100, 2),
                'isCurrent' => (bool) $s['isCurrent'],
            ], $tg['segments'] ?? [])),
            'history' => array_values($tg['history'] ?? []),
        ];
    }

    public function frontDeskSummary(): void
    {
        $this->preflight();
        $user = $this->authUser();
        $allowedRoles = ['administrator', 'manager', 'receptionist', 'housekeeping', 'hotel'];
        if ($user === null || !in_array((string) ($user['type'] ?? ''), $allowedRoles, true)) {
            $this->json(['ok' => false, 'error' => 'Staff access required.'], 403);
            return;
        }
        $ops = new PmsOperationsService($this->db);
        $date = trim((string) ($_GET['date'] ?? Stay::today()));
        $summary = $ops->frontDeskSummary([], $date);
        $hk = $ops->housekeepingUnits([]);
        $hkCounts = ['clean' => 0, 'dirty' => 0, 'inspected' => 0, 'out_of_order' => 0];
        foreach ($hk as $u) {
            $st = (string) ($u['status'] ?? 'clean');
            if (isset($hkCounts[$st])) {
                $hkCounts[$st]++;
            }
        }
        $this->json([
            'ok' => true,
            'date' => $summary['date'],
            'counts' => [
                'arrivals' => count($summary['arrivals']),
                'departures' => count($summary['departures']),
                'inHouse' => count($summary['inHouse']),
                'pending' => count($summary['pending']),
            ],
            'cashToday' => (float) $summary['cashToday'],
            'housekeeping' => $hkCounts,
        ]);
    }

    private function resolveAuthorizedBooking(string $reference, string $email): ?array
    {
        if ($reference === '') {
            return null;
        }
        $repo = new BookingRepository($this->db);
        $stmt = $this->db->prepare('SELECT id, email, id_user FROM pm_booking WHERE UPPER(reference) = :ref LIMIT 1');
        $stmt->execute([':ref' => $reference]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $user = $this->authUser();
        $isStaff = $user !== null && in_array((string) ($user['type'] ?? ''), ['administrator', 'manager', 'receptionist', 'housekeeping', 'hotel'], true);
        $matchesUser = $user !== null && ((int) $row['id_user'] === (int) $user['id'] || strtolower((string) $row['email']) === strtolower((string) $user['email']));
        $matchesEmail = $email !== '' && strtolower((string) $row['email']) === strtolower($email);
        if (!$isStaff && !$matchesUser && !$matchesEmail) {
            return null;
        }
        if (!$isStaff && (new PmsOperationsService($this->db))->isArchived((int) $row['id'])) {
            return null;
        }
        return $repo->find((int) $row['id']);
    }

    private function serializeFolio(array $folio): array
    {
        return [
            'orNumber' => (string) ($folio['orNumber'] ?? ''),
            'baseTotal' => round(((int) ($folio['baseTotalCents'] ?? 0)) / 100, 2),
            'incidentalTotal' => round(((int) ($folio['folioCents'] ?? 0)) / 100, 2),
            'grossTotal' => round(((int) ($folio['grossCents'] ?? 0)) / 100, 2),
            'vatableSales' => round(((int) ($folio['vatableSalesCents'] ?? 0)) / 100, 2),
            'vatAmount' => round(((int) ($folio['vatAmountCents'] ?? 0)) / 100, 2),
            'vatExemptSales' => round(((int) ($folio['vatExemptCents'] ?? 0)) / 100, 2),
            'scPwdDiscount' => round(((int) ($folio['scPwdDiscountCents'] ?? 0)) / 100, 2),
            'scPwd' => $folio['scPwd'] ?? null,
            'finalTotal' => round(((int) ($folio['finalTotalCents'] ?? 0)) / 100, 2),
            'paid' => round(((int) ($folio['paidCents'] ?? 0)) / 100, 2),
            'balance' => round(((int) ($folio['balanceCents'] ?? 0)) / 100, 2),
            'charges' => array_values(array_map(static fn($c) => [
                'id' => (string) ($c['id'] ?? ''),
                'title' => (string) ($c['title'] ?? ''),
                'category' => (string) ($c['category'] ?? 'other'),
                'qty' => (int) ($c['qty'] ?? 1),
                'amount' => round(((int) ($c['amount_cents'] ?? 0)) / 100, 2),
            ], $folio['charges'] ?? [])),
        ];
    }

    private function serializeBooking(array $b, $hotel): array
    {
        $paid = (float) ($b['paid'] ?? 0);
        $total = (float) ($b['total'] ?? 0);
        $opsService = new PmsOperationsService($this->db);
        $stayOps = $opsService->getStayOps((int) ($b['id'] ?? 0));
        $folio = $opsService->computeFolio($b, $stayOps);
        $balance = round(((int) $folio['balanceCents']) / 100, 2);
        $eval = GuestCancellation::evaluate(
            $b,
            GuestCancellation::allowedBy($hotel !== null ? $hotel->onlineCancellation : null, true),
            Stay::today()
        );
        return [
            'id' => (int) ($b['id'] ?? 0),
            'reference' => (string) ($b['reference'] ?? ''),
            'status' => (string) ($b['status'] ?? ''),
            'stage' => (string) ($stayOps['stage'] ?? PmsOperationsService::STAGE_EXPECTED),
            'orNumber' => (string) ($folio['orNumber'] ?? ''),
            'precheckin' => $this->normalizePreCheckIn($stayOps['precheckin'] ?? null),
            'folio' => $this->serializeFolio($folio),
            'hotelId' => (int) ($b['id_hotel'] ?? 0),
            'hotelTitle' => $hotel !== null ? (string) $hotel->title : 'PH Hotelier',
            'hotelAddress' => $hotel !== null ? (string) $hotel->address : '',
            'hotelPhone' => $hotel !== null ? (string) $hotel->phone : '',
            'arrival' => gmdate('Y-m-d', (int) ($b['arrival'] ?? 0)),
            'departure' => gmdate('Y-m-d', (int) ($b['departure'] ?? 0)),
            'checkInTime' => $hotel !== null && $hotel->checkIn !== '' ? ViewHelper::time((string) $hotel->checkIn) : '3:00 PM',
            'checkOutTime' => $hotel !== null && $hotel->checkOut !== '' ? ViewHelper::time((string) $hotel->checkOut) : '11:00 AM',
            'nights' => (int) ($b['nights'] ?? 0),
            'total' => $total,
            'paid' => $paid,
            'balance' => $balance,
            'dueNow' => (float) ($b['due_now'] ?? 0),
            'paymentMethod' => (string) ($b['payment_method'] ?? ''),
            'canCancel' => (bool) ($eval['possible'] ?? false),
            'bookedAt' => isset($b['add_date']) ? ViewHelper::instant((int) $b['add_date']) : '',
            'guest' => [
                'firstname' => (string) ($b['firstname'] ?? ''),
                'lastname' => (string) ($b['lastname'] ?? ''),
                'email' => (string) ($b['email'] ?? ''),
                'phone' => (string) ($b['phone'] ?? ''),
                'address' => (string) ($b['address'] ?? ''),
                'city' => (string) ($b['city'] ?? ''),
                'country' => (string) ($b['country'] ?? ''),
            ],
            'rooms' => array_values(array_map(static fn($r) => [
                'title' => (string) ($r['room_title'] ?? ''),
                'ratePlan' => (string) ($r['rate_plan_title'] ?? ''),
                'refundable' => (bool) ($r['refundable'] ?? false),
                'adults' => (int) ($r['adults'] ?? 0),
                'childrenCount' => is_array($r['children_ages'] ?? null) ? count($r['children_ages']) : 0,
                'amount' => (float) ($r['amount'] ?? 0),
            ], $b['rooms'] ?? [])),
            'services' => array_values(array_map(static fn($s) => [
                'title' => (string) ($s['title'] ?? ''),
                'quantity' => (int) ($s['quantity'] ?? 1),
                'mandatory' => (bool) ($s['mandatory'] ?? false),
                'amount' => (float) ($s['amount'] ?? 0),
            ], $b['services'] ?? [])),
            'activities' => array_values(array_map(static fn($a) => [
                'title' => (string) ($a['title'] ?? ''),
                'date' => gmdate('Y-m-d', (int) ($a['date'] ?? 0)),
                'time' => ViewHelper::time((string) ($a['time'] ?? '')),
                'adults' => (int) ($a['adults'] ?? 0),
                'children' => (int) ($a['children'] ?? 0),
                'amount' => (float) ($a['amount'] ?? 0),
            ], $b['activities'] ?? [])),
            'taxes' => array_values(array_map(static fn($t) => [
                'name' => (string) ($t['name'] ?? ''),
                'included' => (bool) ($t['included'] ?? false),
                'amount' => (float) ($t['amount'] ?? 0),
            ], $b['taxes'] ?? [])),
        ];
    }

    private function serializeUser(array $user, array $customer): array
    {
        return [
            'id' => (int) $user['id'],
            'firstname' => (string) ($customer['firstname'] ?? $user['firstname'] ?? ''),
            'lastname' => (string) ($customer['lastname'] ?? $user['lastname'] ?? ''),
            'email' => (string) ($user['email'] ?? ''),
            'phone' => (string) ($customer['phone'] ?? ''),
            'company' => (string) ($customer['company'] ?? ''),
            'address' => (string) ($customer['address'] ?? ''),
            'postcode' => (string) ($customer['postcode'] ?? ''),
            'city' => (string) ($customer['city'] ?? ''),
            'country' => (string) (($customer['country'] ?? '') !== '' ? $customer['country'] : 'Philippines'),
            'role' => (string) ($user['type'] ?? 'registered'),
            'avatarUrl' => $this->avatarUrl((int) $user['id']),
        ];
    }

    private function paymentMethods($config): array
    {
        $methods = [];
        $candidates = [
            PaymentMethod::XENDIT => ['label' => 'Xendit (Cards, GCash, Maya, QRPh)', 'online' => true],
            PaymentMethod::ARRIVAL => ['label' => 'Pay at the hotel', 'online' => false],
            PaymentMethod::TRANSFER => ['label' => 'Bank transfer', 'online' => false],
        ];
        foreach ($candidates as $code => $meta) {
            if ($config->offers($code)) {
                $methods[] = ['code' => $code, 'label' => $meta['label'], 'online' => $meta['online']];
            }
        }
        return $methods;
    }

    private function tokenKey(string $token): string
    {
        // OptionStore::NAME_PATTERN allows at most 64 characters.
        return 'tok_' . substr(hash('sha256', $token), 0, 56);
    }

    private function issueToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        (new OptionStore($this->db))->set(self::TOKEN_SCOPE, $this->tokenKey($token), [
            'user_id' => $userId,
            'expires_at' => time() + self::TOKEN_TTL,
        ]);
        return $token;
    }

    private function authUser(): ?array
    {
        $token = $this->bearerToken();
        if ($token === '') {
            return null;
        }
        $record = (new OptionStore($this->db))->get(self::TOKEN_SCOPE, $this->tokenKey($token), null);
        if (!is_array($record) || (int) ($record['expires_at'] ?? 0) < time()) {
            return null;
        }
        $userId = (int) ($record['user_id'] ?? 0);
        if ($userId <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT id, firstname, lastname, email, login, type, checked FROM pm_user WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);
        return ($user && (int) $user['checked'] === 1) ? $user : null;
    }

    private function bearerToken(): string
    {
        $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if (preg_match('/^Bearer\s+([a-f0-9]{64})$/i', trim($header), $m)) {
            return $m[1];
        }
        return '';
    }

    private function absoluteUrl(string $path): string
    {
        if ($path === '' || preg_match('~^https?://~i', $path)) {
            return $path;
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        if ($path[0] !== '/') {
            $path = '/' . $path;
        }
        return $scheme . '://' . $host . $path;
    }

    private function friendlyError(string $key): string
    {
        $map = [
            'MR_ERROR_CART_EMPTY' => 'Please select a room or activity.',
            'MR_ERROR_PAYMENT_METHOD' => 'Selected payment method is not available.',
            'MR_ERROR_BUSY' => 'The booking desk is busy right now. Please try again.',
            'MR_ERROR_NO_LONGER_AVAILABLE' => 'Sorry, those rooms are no longer available for your dates.',
            'MR_ERROR_PRICE_CHANGED' => 'The price was updated. Please review the new total and confirm.',
            'MR_COUPON_ALREADY_USED' => 'You have already used this promo code.',
        ];
        return $map[$key] ?? 'Unable to complete booking. Please try again.';
    }

    private function readJson(): array
    {
        $raw = (string) file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function preflight(): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, Accept');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    private function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
