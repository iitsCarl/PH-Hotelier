<?php

namespace DevCarl\Extensions\Multiresorts\Controllers;

use DevCarl\Extensions\Multiresorts\Payments\PaymentService;
use DevCarl\Extensions\Multiresorts\Payments\XenditGateway;
use DevCarl\Extensions\Multiresorts\Settings;

/**
 * Notifications of the payment provider (system routes, without session nor
 * CSRF token: the callback token of each event is checked instead). Hotels
 * using their own Xendit account append ?hotel={id} to the webhook URL.
 */
final class PaymentWebhooks
{
    public const XENDIT_PATH = 'multiresorts/xendit/webhook';
    /** Largest event accepted, in bytes. */
    private const MAX_PAYLOAD = 262144;

    private $db;

    public function __construct($db)
    {
        $this->db = $db;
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
