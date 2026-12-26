<?php

namespace Pandao\Extensions\Multiresorts\Controllers;

use Pandao\Extensions\Multiresorts\Payments\PayHereGateway;
use Pandao\Extensions\Multiresorts\Payments\PaymentMethod;
use Pandao\Extensions\Multiresorts\Payments\PaymentService;
use Pandao\Extensions\Multiresorts\Payments\StripeGateway;
use Pandao\Extensions\Multiresorts\Payments\XenditGateway;
use Pandao\Extensions\Multiresorts\Repositories\BookingRepository;
use Pandao\Extensions\Multiresorts\Repositories\PaymentRepository;
use Pandao\Extensions\Multiresorts\Settings;

/**
 * Notifications of the payment providers (system routes, without session nor
 * CSRF token: the signature of each event is checked instead). The hotels
 * using their own Stripe account add ?hotel={id} to the address, so that the
 * signing secret of their account is used. A notification of PayHere names
 * its payment: it is checked with the account of the hotel of that booking.
 */
final class PaymentWebhooks
{
    public const STRIPE_PATH = 'multiresorts/stripe/webhook';
    public const PAYHERE_PATH = 'multiresorts/payhere/notify';
    public const XENDIT_PATH = 'multiresorts/xendit/webhook';
    /** Largest event accepted, in bytes. */
    private const MAX_PAYLOAD = 262144;

    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function stripe(): void
    {
        $payload = (string) file_get_contents('php://input', false, null, 0, self::MAX_PAYLOAD + 1);
        $hotelId = (int) ($_GET['hotel'] ?? 0);
        $config = $hotelId > 0 ? Settings::payment($this->db, $hotelId) : null;
        $secret = $config !== null && $config->stripe['own']
            ? $config->stripe['webhook']
            : (string) (Settings::values($this->db)['stripe_webhook_secret'] ?? '');

        $event = strlen($payload) <= self::MAX_PAYLOAD
            ? StripeGateway::verifyWebhook($payload, (string) ($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? ''), $secret, time())
            : null;
        if ($event === null) {
            http_response_code(400);
            echo 'Invalid signature';
            return;
        }

        try {
            (new PaymentService($this->db))->stripeEvent($event);
        } catch (\Throwable $exception) {
            // Stripe sends the event again later.
            error_log('Multiresorts Stripe webhook: ' . $exception->getMessage());
            http_response_code(500);
            echo 'Error';
            return;
        }
        http_response_code(200);
        echo 'OK';
    }

    /**
     * Notification of a payment by PayHere: the fields of a form, signed with
     * the secret of the account that took the payment.
     */
    public function payhere(): void
    {
        $order = is_string($_POST['order_id'] ?? null) ? $_POST['order_id'] : '';
        $payment = PayHereGateway::isOrder($order) ? (new PaymentRepository($this->db))->findByProvider(PaymentMethod::PAYHERE, $order) : null;
        $booking = $payment !== null ? (new BookingRepository($this->db))->find((int) $payment['id_booking']) : null;
        $notice = null;
        if ($booking !== null) {
            $account = Settings::payment($this->db, (int) $booking['id_hotel'])->payhere;
            $notice = (new PayHereGateway($account['merchant'], $account['secret'], $account['sandbox']))->notification($_POST);
        }
        if ($payment === null || $notice === null) {
            http_response_code(400);
            echo 'Invalid notification';
            return;
        }

        try {
            (new PaymentService($this->db))->payHereNotification($payment, $notice);
        } catch (\Throwable $exception) {
            error_log('Multiresorts PayHere notification: ' . $exception->getMessage());
            http_response_code(500);
            echo 'Error';
            return;
        }
        http_response_code(200);
        echo 'OK';
    }

    /**
     * Webhook notification from Xendit Invoices API (authenticated via X-Callback-Token).
     * Hotels using their own Xendit account append ?hotel={id} to the webhook URL.
     */
    public function xendit(): void
    {
        $payload = (string) file_get_contents('php://input', false, null, 0, self::MAX_PAYLOAD + 1);
        $hotelId = (int) ($_GET['hotel'] ?? 0);
        $config = $hotelId > 0 ? Settings::payment($this->db, $hotelId) : null;
        $token = $config !== null && $config->xendit['own']
            ? $config->xendit['callback']
            : (string) (Settings::values($this->db)['xendit_callback_token'] ?? '');

        $event = strlen($payload) <= self::MAX_PAYLOAD
            ? XenditGateway::verifyWebhook($payload, (string) ($_SERVER['HTTP_X_CALLBACK_TOKEN'] ?? ''), $token)
            : null;
        if ($event === null) {
            http_response_code(400);
            echo 'Invalid callback token';
            return;
        }

        try {
            (new PaymentService($this->db))->xenditEvent($event);
        } catch (\Throwable $exception) {
            error_log('Multiresorts Xendit webhook: ' . $exception->getMessage());
            http_response_code(500);
            echo 'Error';
            return;
        }
        http_response_code(200);
        echo 'OK';
    }
}
