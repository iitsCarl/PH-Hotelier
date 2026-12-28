<?php

namespace DevCarl\Extensions\Multiresorts;

use DevCarl\Common\Core\Extensions\ExtensionRegistry;
use DevCarl\Extensions\Multiresorts\Admin\AdminAssets;
use DevCarl\Extensions\Multiresorts\Admin\AdminLinks;
use DevCarl\Extensions\Multiresorts\Admin\Bookings\BookingEditScreen;
use DevCarl\Extensions\Multiresorts\Admin\Bookings\BookingEditXhr;
use DevCarl\Extensions\Multiresorts\Admin\Bookings\PlanningScreen;
use DevCarl\Extensions\Multiresorts\Admin\Diagnostics;
use DevCarl\Extensions\Multiresorts\Admin\ExchangeDiagnostics;
use DevCarl\Extensions\Multiresorts\Admin\Bookings\PlanningXhr;
use DevCarl\Extensions\Multiresorts\Admin\CalendarsScreen;
use DevCarl\Extensions\Multiresorts\Admin\DemoCatalogScreen;
use DevCarl\Extensions\Multiresorts\Admin\HotelMapPicker;
use DevCarl\Extensions\Multiresorts\Admin\HotelPaymentsScreen;
use DevCarl\Extensions\Multiresorts\Admin\HotelTaxesScreen;
use DevCarl\Extensions\Multiresorts\Admin\ImportXhr;
use DevCarl\Extensions\Multiresorts\Admin\PmsOperationsScreen;
use DevCarl\Extensions\Multiresorts\Admin\Rates\RatesXhr;
use DevCarl\Extensions\Multiresorts\Calendars\CalendarTasks;
use DevCarl\Extensions\Multiresorts\Account\AccountEraser;
use DevCarl\Extensions\Multiresorts\Controllers\AccountSection;
use DevCarl\Extensions\Multiresorts\Controllers\ActivitiesController;
use DevCarl\Extensions\Multiresorts\Controllers\BookingController;
use DevCarl\Extensions\Multiresorts\Controllers\CalendarFeed;
use DevCarl\Extensions\Multiresorts\Controllers\CartReminder;
use DevCarl\Extensions\Multiresorts\Controllers\CheckoutXhr;
use DevCarl\Extensions\Multiresorts\Controllers\CurrencyGuess;
use DevCarl\Extensions\Multiresorts\Controllers\DestinationsController;
use DevCarl\Extensions\Multiresorts\Controllers\HotelsController;
use DevCarl\Extensions\Multiresorts\Controllers\MobileApiController;
use DevCarl\Extensions\Multiresorts\Controllers\PaymentWebhooks;
use DevCarl\Extensions\Multiresorts\Controllers\PrivacySection;
use DevCarl\Extensions\Multiresorts\Controllers\SelectionXhr;
use DevCarl\Extensions\Multiresorts\Controllers\ThemeStyles;
use DevCarl\Extensions\Multiresorts\Currency\ExchangeTasks;
use DevCarl\Extensions\Multiresorts\Payments\PaymentTasks;
use DevCarl\Extensions\Multiresorts\Payments\SettingsCheck;
use DevCarl\Extensions\Multiresorts\Repositories\ActivityRepository;
use DevCarl\Extensions\Multiresorts\Repositories\CatalogRepository;
use DevCarl\Extensions\Multiresorts\Reviews\ReviewTasks;
use DevCarl\Extensions\Multiresorts\Demo\DemoPhotoTasks;
use DevCarl\Extensions\Multiresorts\Setup\EditionSite;
use DevCarl\Extensions\Multiresorts\Setup\Translations;
use DevCarl\Extensions\Multiresorts\Setup\WaitingContent;

/**
 * Entry point of Panda Multi Resorts and of Panda Resort, loaded by DevCarl CMS. What only several properties
 * need (destinations, owners, payments and taxes of each property, the catalogue of eleven hotels) is declared by
 * Multi Resorts only: the archive of Panda Resort does not have its files (see Edition).
 */
class Extension extends \DevCarl\Common\Core\Extensions\Extension
{
    public function register(ExtensionRegistry $registry): void
    {
        $multi = !Edition::isResort();
        // Panda Resort shows its property on the hotels page, its Rooms page, which also takes the requests of a full stay.
        $registry->frontRoute('multiresorts_hotels', $multi
            ? ['GET' => [HotelsController::class, 'index']]
            : ['GET' => [HotelsController::class, 'index'], 'POST' => [HotelsController::class, 'requestProperty']]);
        $registry->frontRoute(CatalogRepository::HOTEL_MODEL, [
            'resolve' => [CatalogRepository::class, 'resolveHotel'],
            'GET' => [HotelsController::class, 'show'],
            'POST' => [HotelsController::class, 'request']
        ]);
        if ($multi && class_exists(DestinationsController::class)) {
            $registry->frontRoute('multiresorts_destinations', ['GET' => [DestinationsController::class, 'index']]);
            $registry->frontRoute(CatalogRepository::DESTINATION_MODEL, [
                'resolve' => [CatalogRepository::class, 'resolveDestination'],
                'GET' => [DestinationsController::class, 'show']
            ]);
        }

        $registry->frontRoute(ActivityRepository::ACTIVITIES_PAGE_MODEL, ['GET' => [ActivitiesController::class, 'index']]);
        $registry->frontRoute(ActivityRepository::ACTIVITY_MODEL, [
            'resolve' => [ActivityRepository::class, 'resolveActivity'],
            'GET' => [ActivitiesController::class, 'show']
        ]);

        $registry->frontRoute(BookingController::PAGE_MODEL, [
            'GET' => [BookingController::class, 'show'],
            'POST' => [BookingController::class, 'submit']
        ]);

        $registry->xhrAction(SelectionXhr::NAME, [SelectionXhr::class, 'handle']);
        $registry->xhrAction(CheckoutXhr::NAME, [CheckoutXhr::class, 'handle']);
        // Prices in the currency of the visitor's country, once per visit (setting currency_by_country).
        $registry->xhrAction(CurrencyGuess::NAME, [CurrencyGuess::class, 'handle']);
        $registry->on('front.footer', [CurrencyGuess::class, 'footer']);

        // Payments: settings of the site and of each hotel, Stripe notifications, unpaid bookings.
        $registry->settings(Settings::tabs(), [SettingsCheck::class, 'validate']);
        if ($multi) {
            $registry->adminView('hotel', 'payments', [HotelPaymentsScreen::class, 'show'], 'edit');
            // Taxes of the site that each hotel follows or replaces (VAT of its country, tourist tax of its town).
            $registry->adminView('hotel', 'taxes', [HotelTaxesScreen::class, 'show'], 'edit');
        }
        $registry->systemRoute(PaymentWebhooks::XENDIT_PATH, ['POST' => [PaymentWebhooks::class, 'xendit']]);

        // REST JSON API for the PH Hotelier Flutter mobile app.
        $api = MobileApiController::PREFIX;
        $registry->systemRoute($api . 'bootstrap', ['GET' => [MobileApiController::class, 'bootstrap'], 'OPTIONS' => [MobileApiController::class, 'bootstrap']]);
        $registry->systemRoute($api . 'locations', ['GET' => [MobileApiController::class, 'locations'], 'OPTIONS' => [MobileApiController::class, 'locations']]);
        $registry->systemRoute($api . 'hotels', ['GET' => [MobileApiController::class, 'hotels'], 'OPTIONS' => [MobileApiController::class, 'hotels']]);
        $registry->systemRoute($api . 'hotels/detail', ['GET' => [MobileApiController::class, 'hotelDetail'], 'OPTIONS' => [MobileApiController::class, 'hotelDetail']]);
        $registry->systemRoute($api . 'rooms', ['GET' => [MobileApiController::class, 'rooms'], 'OPTIONS' => [MobileApiController::class, 'rooms']]);
        $registry->systemRoute($api . 'availability', ['GET' => [MobileApiController::class, 'availability'], 'OPTIONS' => [MobileApiController::class, 'availability']]);
        $registry->systemRoute($api . 'services', ['GET' => [MobileApiController::class, 'services'], 'OPTIONS' => [MobileApiController::class, 'services']]);
        $registry->systemRoute($api . 'activities', ['GET' => [MobileApiController::class, 'activities'], 'OPTIONS' => [MobileApiController::class, 'activities']]);
        $registry->systemRoute($api . 'quote', ['POST' => [MobileApiController::class, 'quote'], 'OPTIONS' => [MobileApiController::class, 'quote']]);
        $registry->systemRoute($api . 'bookings', ['POST' => [MobileApiController::class, 'createBooking'], 'OPTIONS' => [MobileApiController::class, 'createBooking']]);
        $registry->systemRoute($api . 'bookings/lookup', ['GET' => [MobileApiController::class, 'lookupBooking'], 'OPTIONS' => [MobileApiController::class, 'lookupBooking']]);
        $registry->systemRoute($api . 'bookings/cancel', ['POST' => [MobileApiController::class, 'cancelBooking'], 'OPTIONS' => [MobileApiController::class, 'cancelBooking']]);
        $registry->systemRoute($api . 'auth/login', ['POST' => [MobileApiController::class, 'login'], 'OPTIONS' => [MobileApiController::class, 'login']]);
        $registry->systemRoute($api . 'auth/register', ['POST' => [MobileApiController::class, 'register'], 'OPTIONS' => [MobileApiController::class, 'register']]);
        $registry->systemRoute($api . 'auth/logout', ['POST' => [MobileApiController::class, 'logout'], 'OPTIONS' => [MobileApiController::class, 'logout']]);
        $registry->systemRoute($api . 'account', ['GET' => [MobileApiController::class, 'account'], 'OPTIONS' => [MobileApiController::class, 'account']]);
        $registry->systemRoute($api . 'account/profile', ['POST' => [MobileApiController::class, 'updateProfile'], 'OPTIONS' => [MobileApiController::class, 'updateProfile']]);
        $registry->systemRoute($api . 'account/avatar', ['POST' => [MobileApiController::class, 'uploadAvatar'], 'OPTIONS' => [MobileApiController::class, 'uploadAvatar']]);
        $registry->systemRoute($api . 'reviews', ['POST' => [MobileApiController::class, 'submitReview'], 'OPTIONS' => [MobileApiController::class, 'submitReview']]);
        $registry->systemRoute($api . 'booking/pass', ['GET' => [MobileApiController::class, 'bookingPass'], 'OPTIONS' => [MobileApiController::class, 'bookingPass']]);
        $registry->systemRoute($api . 'booking/precheckin', ['POST' => [MobileApiController::class, 'preCheckIn'], 'OPTIONS' => [MobileApiController::class, 'preCheckIn']]);
        $registry->systemRoute($api . 'booking/folio', ['GET' => [MobileApiController::class, 'bookingFolio'], 'OPTIONS' => [MobileApiController::class, 'bookingFolio']]);
        $registry->systemRoute($api . 'frontdesk/summary', ['GET' => [MobileApiController::class, 'frontDeskSummary'], 'OPTIONS' => [MobileApiController::class, 'frontDeskSummary']]);
        $registry->cron(PaymentTasks::NAME, [PaymentTasks::class, 'expire'], PaymentTasks::INTERVAL, '[MR_TASK_UNPAID]');
        // Prices shown in the currency of the visitor: the rates of the European Central Bank (module exchange_rate).
        $registry->cron(ExchangeTasks::NAME, [ExchangeTasks::class, 'update'], ExchangeTasks::INTERVAL, '[MR_TASK_RATES]');
        $registry->on('admin.diagnostics', [ExchangeDiagnostics::class, 'sections']);

        // Calendars shared with the platforms (Airbnb, Booking.com…): the feed of each room.
        $registry->systemRoute(CalendarFeed::PATH, ['GET' => [CalendarFeed::class, 'export'], 'HEAD' => [CalendarFeed::class, 'export']]);
        $registry->cron(CalendarTasks::NAME, [CalendarTasks::class, 'sync'], CalendarTasks::INTERVAL, '[MR_TASK_ICAL]');
        // Their state on the diagnostic screen of DevCarl CMS.
        $registry->on('admin.diagnostics', [Diagnostics::class, 'sections']);
        $registry->adminView('hotel', 'calendars', [CalendarsScreen::class, 'show'], 'edit');

        // Reviews of the stays: the invitation after the departure (module hotel_review for their check and answer).
        $registry->cron(ReviewTasks::NAME, [ReviewTasks::class, 'invite'], ReviewTasks::INTERVAL, '[MR_TASK_REVIEWS]');

        // Photos of the demo content, copied when the extension was enabled, written at their sizes a few at a time.
        $registry->cron(DemoPhotoTasks::NAME, [DemoPhotoTasks::class, 'optimize'], DemoPhotoTasks::INTERVAL, '[MR_TASK_DEMO_PHOTOS]');

        // Customer area in the "My account" page of DevCarl CMS, and the saving of its details.
        $registry->on('front.account', [AccountSection::class, 'render']);
        $registry->systemRoute(AccountSection::SAVE_PATH, ['POST' => [AccountSection::class, 'save']]);
        if ($multi) {
            $registry->systemRoute(AccountSection::OWNER_PATH, ['POST' => [AccountSection::class, 'apply']]);
        }
        // An account deleted by its customer (right to erasure): its details go, its bookings stay without link.
        $registry->on('account.deleting', [AccountEraser::class, 'forget']);
        // The online bookings in the privacy policy of the site.
        $registry->on('front.privacy', [PrivacySection::class, 'render']);

        // Rooms chosen and not booked: a card on the other pages of the site.
        $registry->on('front.head', [CartReminder::class, 'head']);
        // The look of a hotel site on every page: the title of the slideshow in a display serif.
        $registry->on('front.head', [ThemeStyles::class, 'head']);
        $registry->on('front.footer', [CartReminder::class, 'footer']);

        $registry->on('sitemap.entries', [SitemapEntries::class, 'add']);

        // Blocks placed in the Widgets module: the stay search, and the featured hotels, destinations and rooms.
        $styles = ['css/icons.css', 'css/multiresorts.css'];
        $registry->widget('multiresorts_search', [
            'label' => '[MR_WIDGET_SEARCH]',
            'capabilities' => ['dynamic_content'],
            'allowed_slots' => ['main_before', 'main_after', 'left', 'right'],
            'css' => array_merge(['vendor/flatpickr/flatpickr.min.css'], $styles)
        ]);
        foreach ($multi ? ['hotels' => 'HOTELS', 'destinations' => 'DESTINATIONS', 'rooms' => 'ROOMS'] : ['rooms' => 'ROOMS'] as $block => $key) {
            if (!is_file(dirname(__DIR__) . '/templates/widgets/multiresorts_featured_' . $block . '.php')) {
                continue;
            }
            $registry->widget('multiresorts_featured_' . $block, [
                'label' => '[MR_WIDGET_FEATURED_' . $key . ']',
                'capabilities' => ['dynamic_content'],
                'allowed_slots' => ['main_before', 'main_after'],
                'css' => $styles
            ]);
        }

        // Front-desk & housekeeping staff roles available in both Single Resort and Multi-Resort modes.
        $registry->adminRole('receptionist', 'Receptionist');
        $registry->adminRole('housekeeping', 'Housekeeping');

        if ($multi) {
            // Owners manage their own hotels, rooms, rates and bookings.
            $registry->adminRole('hotel', '[MR_ROLE_HOTEL]');
            // What belongs to a hotel belongs to its owners, whoever created it: an
            // item of several hotels to an owner of all of them, and a session to
            // the owner of its activity.
            foreach (['room', 'rate_plan', 'service', 'coupon', 'booking', 'availability_request', 'hotel_review'] as $module) {
                $registry->adminOwnership($module, 'id_hotel', 'hotel');
            }
            $registry->adminOwnership('tax', 'hotels', 'hotel', true);
            $registry->adminOwnership('hotel_activity', 'hotels', 'hotel', true);
            $registry->adminOwnership('hotel_activity_session', 'id_activity', 'hotel_activity');
        }
        $registry->adminXhr(RatesXhr::NAME, [RatesXhr::class, 'handle'], 'rate', 'edit');
        // Import of a legacy site, step by step (module legacy_import, administrators only; DevCarl CMS 8.2 has its
        // own page "import", for its sites of version 7).
        $registry->adminXhr(ImportXhr::NAME, [ImportXhr::class, 'handle'], 'legacy_import', 'edit');
        $registry->adminView('booking', 'planning', [PlanningScreen::class, 'show'], 'view');
        $registry->adminXhr(PlanningXhr::NAME, [PlanningXhr::class, 'handle'], 'booking', 'edit');
        $registry->adminView('booking', 'edit', [BookingEditScreen::class, 'edit'], 'edit');
        $registry->adminView('booking', 'frontdesk', [PmsOperationsScreen::class, 'frontdesk'], 'view');
        $registry->adminView('booking', 'housekeeping', [PmsOperationsScreen::class, 'housekeeping'], 'view');
        $registry->adminView('booking', 'reports', [PmsOperationsScreen::class, 'reports'], 'view');
        $registry->adminView('booking', 'invoice', [PmsOperationsScreen::class, 'invoice'], 'view');
        $registry->adminView('booking', 'folio', [PmsOperationsScreen::class, 'folioAction'], 'edit');
        $registry->adminXhr('mr_transfer_quote', [PmsOperationsScreen::class, 'transferQuote'], 'booking', 'edit');
        $registry->adminXhr('mr_extend_quote', [PmsOperationsScreen::class, 'extendQuote'], 'booking', 'edit');
        $registry->adminXhr(BookingEditXhr::NAME, [BookingEditXhr::class, 'handle'], 'booking', 'edit');
        $registry->on('admin.list_actions', [AdminLinks::class, 'listActions']);
        $registry->on('admin.dashboard', [AdminLinks::class, 'dashboard']);
        $registry->on('admin.head', [AdminAssets::class, 'head']);
        $registry->on('admin.head', [HotelMapPicker::class, 'head']);

        // On a site that has its own content, the extension shows nothing before its first property is published
        // (migration 0079), and the dashboard offers the demo catalogue to try it while the catalogue is empty.
        $registry->on('admin.head', [WaitingContent::class, 'head'], 5);
        // The site in the words of the edition, set again after the files of another edition were uploaded.
        $registry->on('admin.head', [EditionSite::class, 'head'], 5);
        // A language added in the administration gets the texts of the extension in its own words, where it has them.
        $registry->on('language.completed', [Translations::class, 'completed']);
        if ($multi) {
            $registry->adminView('hotel', 'demo_catalog', [DemoCatalogScreen::class, 'install'], 'add');
        }
    }
}
