<?php

namespace Pandao\Extensions\Multiresorts\Payments;

use Pandao\Extensions\Multiresorts\Booking\BookingMailer;
use Pandao\Extensions\Multiresorts\Booking\BookingStatus;
use Pandao\Extensions\Multiresorts\Currency\ExchangeRates;
use Pandao\Extensions\Multiresorts\Repositories\BookingRepository;
use Pandao\Extensions\Multiresorts\Repositories\PaymentRepository;
use Pandao\Extensions\Multiresorts\Settings;

/**
 * Payments of the bookings: the payment pages of Stripe, PayPal and PayHere,
 * the payments recorded by the hotel, the confirmation of a booking once its
 * prepayment is paid, and the cancellation of the bookings left unpaid.
 * Every payment is recorded once, whether the guest comes back to the site or
 * the provider calls the webhook first.
 */
final class PaymentService
{
    /** Minutes the rooms stay held after a payment page is opened (Stripe keeps it 30 minutes). */
    private const PAGE_MINUTES = 35;
    /** Half seconds a guest back from PayHere waits for its notification, which says whether the payment is made. */
    private const NOTIFICATION_WAITS = 8;

    private $db;
    /** @var BookingRepository */
    private $bookings;
    /** @var PaymentRepository */
    private $payments;
    /** @var HttpClient|null */
    private $http;

    public function __construct($db, ?HttpClient $http = null)
    {
        $this->db = $db;
        $this->bookings = new BookingRepository($db);
        $this->payments = new PaymentRepository($db);
        $this->http = $http;
    }

    public function config(array $booking): PaymentConfig
    {
        return Settings::payment($this->db, (int) $booking['id_hotel']);
    }

    /**
     * Amount of the prepayment still to pay, in cents.
     */
    public static function dueNow(array $booking): int
    {
        return max(0, self::cents($booking['due_now'] ?? 0) - self::cents($booking['paid'] ?? 0));
    }

    /**
     * Amount left to pay on the whole stay, in cents.
     */
    public static function balance(array $booking): int
    {
        return max(0, self::cents($booking['total'] ?? 0) - self::cents($booking['paid'] ?? 0));
    }

    /**
     * Line that ends the payment of a booking, as the key of its text and the
     * amount it shows, in cents: what is left to pay at the hotel once the
     * prepayment still awaited is paid; nothing to pay there when that
     * prepayment covers the whole stay, which is not paid yet; or a booking
     * paid in full.
     *
     * @param int $awaited Prepayment still awaited, in cents.
     * @return array{0: string, 1: int}
     */
    public static function balanceLine(array $booking, int $awaited): array
    {
        $balance = self::balance($booking);
        if ($balance > $awaited) {
            return ['MR_BALANCE_AT_HOTEL', $balance - $awaited];
        }

        return [$balance > 0 ? 'MR_NOTHING_AT_HOTEL' : 'MR_PAID_IN_FULL', 0];
    }

    /**
     * Whether a booking just made goes on to the payment page of its provider:
     * an online method, a prepayment due, and a booking that awaits it. A
     * request waits for the answer of the hotel first; its prepayment is
     * asked once the hotel has accepted it.
     */
    public static function paysAtBooking(array $booking, string $method): bool
    {
        return ($booking['status'] ?? '') === BookingStatus::AWAITING_PAYMENT
            && PaymentMethod::isOnline($method)
            && self::dueNow($booking) > 0;
    }

    /**
     * Whether the guest can pay the prepayment online now.
     */
    public function canPayOnline(array $booking, int $now): bool
    {
        return $booking['status'] === BookingStatus::AWAITING_PAYMENT
            && ($booking['expires_at'] === null || (int) $booking['expires_at'] > $now)
            && self::dueNow($booking) > 0
            && array_filter($this->config($booking)->methods, [PaymentMethod::class, 'isOnline']) !== [];
    }

    /**
     * Open the payment page of a provider for the prepayment still due.
     *
     * @param string $link Absolute URL of the booking page of the guest.
     * @param array{rupees?:bool,notify_url?:string} $options rupees: the guest pays PayHere in rupees (card
     *        issued in Sri Lanka); notify_url: absolute address PayHere notifies its payments at.
     * @return array{url:string,fields:array<string,string>} Address of the payment page, with the fields of the
     *         form a provider is reached by (PayHere), none for a plain navigation.
     * @throws PaymentException
     */
    public function start(array $booking, string $method, string $link, string $hotelTitle, string $locale, array $options = []): array
    {
        $config = $this->config($booking);
        $amount = self::dueNow($booking);
        if (!PaymentMethod::isOnline($method) || !$config->offers($method) || $amount <= 0 || !$this->canPayOnline($booking, time())) {
            throw new PaymentException('This booking cannot be paid online now.');
        }

        $currency = (string) ($booking['currency'] ?: (defined('PMS_DEFAULT_CURRENCY_CODE') ? PMS_DEFAULT_CURRENCY_CODE : 'EUR'));
        // PayHere charges in the currency of the booking, or in rupees at the rate of the site.
        $charge = null;
        if ($method === PaymentMethod::PAYHERE) {
            $charge = PayHereGateway::charge($currency, !empty($options['rupees']), Settings::rupeeRate($this->db, $currency));
            if ($charge === null) {
                throw new PaymentException('PayHere does not charge in ' . $currency . ', and the site has no rate for the rupee.');
            }
        }
        $paymentId = $this->payments->create((int) $booking['id'], $method, PaymentRepository::PENDING, $amount, $currency);
        // The rooms stay held while the payment page is open.
        $until = time() + self::PAGE_MINUTES * 60;
        if ($booking['expires_at'] !== null && (int) $booking['expires_at'] < $until) {
            $this->bookings->setPaymentDeadline((int) $booking['id'], $until);
        }

        $separator = strpos($link, '?') === false ? '?' : '&';
        $payment = [
            'amount' => $amount,
            'currency' => $currency,
            'label' => $hotelTitle . ' · ' . $booking['reference'],
            'email' => (string) $booking['email'],
            'reference' => (string) $booking['reference'],
            'booking' => (int) $booking['id'],
            'payment' => $paymentId,
            'cancel_url' => $link . $separator . 'payment=cancelled',
            'expires_at' => time() + 1800,
            'locale' => $locale,
            'brand' => $hotelTitle
        ];

        try {
            if ($method === PaymentMethod::STRIPE) {
                $page = (new StripeGateway($config->stripe['secret'], $this->http))->createCheckout($payment + [
                    'success_url' => $link . $separator . 'payment=stripe&session_id={CHECKOUT_SESSION_ID}'
                ]);
            } elseif ($method === PaymentMethod::PAYHERE) {
                $charged = ExchangeRates::convert($amount, $charge['rate']);
                if ($charge['currency'] !== strtoupper($currency)) {
                    $this->payments->setCharged($paymentId, $charged, $charge['currency']);
                }
                $page = (new PayHereGateway($config->payhere['merchant'], $config->payhere['secret'], $config->payhere['sandbox']))->checkout([
                    'amount' => $charged,
                    'currency' => $charge['currency'],
                    'success_url' => $link . $separator . 'payment=payhere',
                    'notify_url' => (string) ($options['notify_url'] ?? ''),
                    'firstname' => (string) ($booking['firstname'] ?? ''),
                    'lastname' => (string) ($booking['lastname'] ?? ''),
                    'phone' => (string) ($booking['phone'] ?? ''),
                    'address' => (string) ($booking['address'] ?? ''),
                    'city' => (string) ($booking['city'] ?? ''),
                    'country' => (string) ($booking['country'] ?? '')
                ] + $payment);
            } elseif ($method === PaymentMethod::XENDIT) {
                $page = (new XenditGateway($config->xendit['secret'], $this->http))->createInvoice($payment + [
                    'success_url' => $link . $separator . 'payment=xendit&payment_id=' . $paymentId
                ]);
            } else {
                $page = (new PayPalGateway($config->paypal['client'], $config->paypal['secret'], $config->paypal['sandbox'], $this->http))->createOrder($payment + [
                    'success_url' => $link . $separator . 'payment=paypal'
                ]);
            }
        } catch (PaymentException $exception) {
            $this->payments->close($paymentId, PaymentRepository::FAILED, $exception->getMessage());
            throw $exception;
        }
        $this->payments->setProviderRef($paymentId, $page['id']);

        return ['url' => $page['url'], 'fields' => $page['fields'] ?? []];
    }

    /**
     * The guest comes back from Stripe: "paid", "processing" (a bank debit
     * confirmed later) or "failed".
     */
    public function returnFromStripe(array $booking, string $sessionId): string
    {
        $payment = $this->payments->findByProvider(PaymentMethod::STRIPE, $sessionId);
        if ($payment === null || (int) $payment['id_booking'] !== (int) $booking['id']) {
            return 'failed';
        }
        if ($payment['status'] === PaymentRepository::PAID) {
            return 'paid';
        }

        $session = (new StripeGateway($this->config($booking)->stripe['secret'], $this->http))->retrieveCheckout($sessionId);

        return $this->stripeSession($session) ?? 'failed';
    }

    /**
     * The guest comes back from PayPal after approving the order: it is
     * captured, unless the booking is no longer held.
     */
    public function returnFromPayPal(array $booking, string $orderId): string
    {
        $payment = $this->payments->findByProvider(PaymentMethod::PAYPAL, $orderId);
        if ($payment === null || (int) $payment['id_booking'] !== (int) $booking['id']) {
            return 'failed';
        }
        if ($payment['status'] === PaymentRepository::PAID) {
            return 'paid';
        }
        if (!$this->canPayOnline($booking, time())) {
            $this->payments->close((int) $payment['id'], PaymentRepository::CANCELLED, 'Booking no longer awaiting its payment.');
            return 'expired';
        }

        $config = $this->config($booking);
        $capture = (new PayPalGateway($config->paypal['client'], $config->paypal['secret'], $config->paypal['sandbox'], $this->http))->capture($orderId);
        if ($capture['status'] !== 'COMPLETED' || $capture['capture'] === '') {
            $this->payments->close((int) $payment['id'], PaymentRepository::FAILED, 'PayPal order ' . $capture['status']);
            return 'failed';
        }
        $this->complete($payment, $capture['capture'], $capture['amount']);

        return 'paid';
    }

    /**
     * The guest comes back from PayHere, whose address says nothing of the
     * payment: its notification does, usually before the guest is back, and
     * is waited for a few seconds. "paid", "processing" while it has not
     * come, or "failed".
     */
    public function returnFromPayHere(array $booking, string $order): string
    {
        $payment = PayHereGateway::isOrder($order) ? $this->payments->findByProvider(PaymentMethod::PAYHERE, $order) : null;
        if ($payment === null || (int) $payment['id_booking'] !== (int) $booking['id']) {
            return 'failed';
        }
        for ($wait = 0; $payment['status'] === PaymentRepository::PENDING && $wait < self::NOTIFICATION_WAITS; $wait++) {
            usleep(500000);
            $payment = $this->payments->find((int) $payment['id']) ?? $payment;
        }
        if ($payment['status'] === PaymentRepository::PAID) {
            return 'paid';
        }

        return $payment['status'] === PaymentRepository::PENDING ? 'processing' : 'failed';
    }

    /**
     * Notification of PayHere, whose signature was checked (what it means:
     * PayHereGateway::outcome()). A payment made is recorded once, for the
     * amount of the booking it paid, when PayHere charged what the site
     * asked; a payment refused or left stays open; a chargeback is no longer
     * counted as paid.
     *
     * @param array $payment Payment of the site named by the notification.
     * @param array{payment:string,amount:int,currency:string,status:int,method:string,message:string} $notice See PayHereGateway::notification().
     */
    public function payHereNotification(array $payment, array $notice): void
    {
        switch (PayHereGateway::outcome($payment, $notice)) {
            case 'paid':
                $this->complete($payment, $notice['payment'], self::cents($payment['amount']));
                break;
            case 'chargeback':
                if ($this->payments->markChargedBack((int) $payment['id'], 'PayHere')) {
                    $this->payments->refreshPaid((int) $payment['id_booking']);
                }
                break;
            case 'mismatch':
                [$expected, $currency] = PayHereGateway::asked($payment);
                $charged = PayHereGateway::value($notice['amount']) . ' ' . $notice['currency'];
                error_log('Multiresorts: PayHere notified ' . $charged . ' for the payment ' . (int) $payment['id'] . ', asked ' . PayHereGateway::value($expected) . ' ' . $currency . ': not recorded.');
                $this->payments->close((int) $payment['id'], PaymentRepository::FAILED, 'PayHere charged ' . $charged . ' instead of ' . PayHereGateway::value($expected) . ' ' . $currency);
                break;
        }
    }

    /**
     * The guest comes back from Xendit: check the invoice status directly with
     * Xendit (using the invoice id recorded on the payment attempt).
     */
    public function returnFromXendit(array $booking, int $paymentId): string
    {
        $payment = $paymentId > 0 ? $this->payments->find($paymentId) : null;
        if ($payment === null || $payment['method'] !== PaymentMethod::XENDIT || (int) $payment['id_booking'] !== (int) $booking['id']) {
            return 'failed';
        }
        if ($payment['status'] === PaymentRepository::PAID) {
            return 'paid';
        }
        $invoiceId = trim((string) ($payment['provider_ref'] ?? ''));
        if (!XenditGateway::isInvoiceId($invoiceId)) {
            return 'failed';
        }

        $invoice = (new XenditGateway($this->config($booking)->xendit['secret'], $this->http))->retrieveInvoice($invoiceId);

        return $this->xenditInvoice($invoice) ?? 'processing';
    }

    /**
     * Webhook notification sent by Xendit (X-Callback-Token already verified).
     */
    public function xenditEvent(array $event): void
    {
        $this->xenditInvoice($event);
    }

    /**
     * Event of the Stripe webhook, whose signature was checked.
     */
    public function stripeEvent(array $event): void
    {
        $session = $event['data']['object'] ?? null;
        if (!is_array($session) || ($session['object'] ?? '') !== 'checkout.session') {
            return;
        }
        switch ($event['type'] ?? '') {
            case 'checkout.session.completed':
            case 'checkout.session.async_payment_succeeded':
                $this->stripeSession($session);
                break;
            case 'checkout.session.expired':
            case 'checkout.session.async_payment_failed':
                $payment = is_string($session['id'] ?? null) ? $this->payments->findByProvider(PaymentMethod::STRIPE, $session['id']) : null;
                if ($payment !== null) {
                    $this->payments->close((int) $payment['id'], $event['type'] === 'checkout.session.expired' ? PaymentRepository::CANCELLED : PaymentRepository::FAILED, (string) $event['type']);
                }
                break;
        }
    }

    /**
     * Record a payment received by the hotel (cash, card terminal, transfer…).
     *
     * @param int $amount In cents.
     * @return bool Whether the booking has just been confirmed by this payment.
     */
    public function record(array $booking, int $amount, string $method, string $note, ?int $userId, int $paidDate, bool $notify): bool
    {
        $currency = (string) ($booking['currency'] ?: (defined('PMS_DEFAULT_CURRENCY_CODE') ? PMS_DEFAULT_CURRENCY_CODE : 'EUR'));
        $this->payments->create((int) $booking['id'], $method, PaymentRepository::PAID, $amount, $currency, $note, $userId, $paidDate);

        return $this->settle((int) $booking['id'], $notify);
    }

    /**
     * Payments recorded against the booking changed: update its sum and
     * confirm it when its prepayment is paid.
     *
     * @param bool $notify Send the e-mails of the confirmation.
     * @return bool Whether the booking has just been confirmed.
     */
    public function settle(int $bookingId, bool $notify): bool
    {
        $this->payments->refreshPaid($bookingId);
        $booking = $this->bookings->find($bookingId);
        if ($booking === null || $booking['status'] !== BookingStatus::AWAITING_PAYMENT
            || self::cents($booking['paid']) < self::cents($booking['due_now'])
            || !$this->bookings->confirmPayment($bookingId)) {
            return false;
        }

        if ($notify) {
            $booking['status'] = BookingStatus::CONFIRMED;
            $booking['expires_at'] = null;
            $mailer = new BookingMailer($this->db);
            $hotel = $mailer->hotel($booking);
            if (PaymentMethod::isOnline((string) $booking['payment_method'])) {
                // Nothing was sent when the guest left for the payment page.
                $mailer->sendNewBooking($booking, $hotel, $mailer->guestLink($booking));
            } else {
                $mailer->sendToGuest($booking, $hotel, BookingMailer::TO_GUEST_CONFIRMED, $mailer->guestLink($booking));
            }
        }

        return true;
    }

    /**
     * A booking cancelled by its guest: the payments made online are refunded
     * with their provider, those received by the hotel (transfer, cheque, at
     * the hotel) are left to the hotel, an attempt still open is closed.
     *
     * @return array<int,array{method:string,amount:int,currency:string,state:string}> state: refunded, manual or failed.
     */
    public function refundForCancellation(array $booking): array
    {
        $lines = [];
        $config = null;
        foreach ($this->payments->forBooking((int) $booking['id']) as $payment) {
            if ($payment['status'] === PaymentRepository::PENDING) {
                $this->payments->close((int) $payment['id'], PaymentRepository::CANCELLED, 'Booking cancelled by the guest');
                continue;
            }
            $amount = self::cents($payment['amount']);
            if ($payment['status'] !== PaymentRepository::PAID || $amount <= 0) {
                continue;
            }
            $method = (string) $payment['method'];
            $currency = (string) ($payment['currency'] ?: ($booking['currency'] ?? ''));
            $line = ['method' => $method, 'amount' => $amount, 'currency' => $currency, 'state' => 'manual'];
            $transaction = trim((string) $payment['transaction_ref']);
            if (in_array($method, [PaymentMethod::STRIPE, PaymentMethod::PAYPAL, PaymentMethod::XENDIT], true) && $transaction !== '') {
                try {
                    $config = $config ?? $this->config($booking);
                    if ($method === PaymentMethod::STRIPE) {
                        $refund = (new StripeGateway($config->stripe['secret'], $this->http))->refund($transaction, $amount, (int) $payment['id']);
                    } elseif ($method === PaymentMethod::XENDIT) {
                        $invoiceId = trim((string) ($payment['provider_ref'] ?? ''));
                        $refund = (new XenditGateway($config->xendit['secret'], $this->http))->refund($invoiceId, $amount, $currency, (int) $payment['id']);
                    } else {
                        $refund = (new PayPalGateway($config->paypal['client'], $config->paypal['secret'], $config->paypal['sandbox'], $this->http))->refund($transaction, $amount, $currency, (int) $payment['id']);
                    }
                    $this->payments->markRefunded((int) $payment['id'], $refund['id'] . ($refund['status'] !== '' ? ' (' . $refund['status'] . ')' : ''));
                    $line['state'] = 'refunded';
                } catch (\Throwable $exception) {
                    error_log('Multiresorts: refund of the payment ' . (int) $payment['id'] . ' failed: ' . $exception->getMessage());
                    $line['state'] = 'failed';
                }
            }
            $lines[] = $line;
        }
        $this->payments->refreshPaid((int) $booking['id']);

        return $lines;
    }

    /**
     * Remind the guests whose booking waits for its payment, once, while
     * there is time to pay (scheduled task). See PaymentReminder.
     *
     * @return int Reminders sent.
     */
    public function remind(int $now): int
    {
        $sent = 0;
        $mailer = new BookingMailer($this->db);
        foreach ($this->bookings->awaitingReminder($now) as $booking) {
            $started = null;
            foreach ($this->payments->forBooking((int) $booking['id']) as $payment) {
                if (PaymentMethod::isOnline((string) $payment['method'])) {
                    $started = max((int) $started, (int) $payment['add_date']);
                }
            }
            // Noted before sending, so that two runs never send it twice.
            if (!PaymentReminder::isDue($booking, $now, $started) || !$this->bookings->markReminded((int) $booking['id'], $now)) {
                continue;
            }
            $booking = $this->bookings->find((int) $booking['id']);
            if ($booking !== null && $mailer->sendToGuest($booking, $mailer->hotel($booking), BookingMailer::TO_GUEST_REMINDER, $mailer->guestLink($booking))) {
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Cancel the bookings still unpaid after their deadline, and tell the
     * guests (scheduled task).
     *
     * @return int Bookings cancelled.
     */
    public function expire(int $now): int
    {
        $cancelled = 0;
        $mailer = new BookingMailer($this->db);
        foreach ($this->bookings->expiredUnpaid($now) as $booking) {
            if (!$this->bookings->cancelUnpaid((int) $booking['id'], $now)) {
                continue;
            }
            $cancelled++;
            foreach ($this->payments->forBooking((int) $booking['id']) as $payment) {
                if ($payment['status'] === PaymentRepository::PENDING) {
                    $this->payments->close((int) $payment['id'], PaymentRepository::CANCELLED, 'Booking expired');
                }
            }
            // The e-mail needs the rooms and taxes of the booking.
            $booking = $this->bookings->find((int) $booking['id']);
            if ($booking !== null) {
                $mailer->sendToGuest($booking, $mailer->hotel($booking), BookingMailer::TO_GUEST_EXPIRED, $mailer->guestLink($booking));
            }
        }

        return $cancelled;
    }

    /**
     * @return string|null "paid", "processing" or null when unknown.
     */
    private function stripeSession(array $session): ?string
    {
        $payment = is_string($session['id'] ?? null) ? $this->payments->findByProvider(PaymentMethod::STRIPE, $session['id']) : null;
        if ($payment === null) {
            return null;
        }
        if (($session['payment_status'] ?? '') === 'paid') {
            $this->complete($payment, (string) ($session['payment_intent'] ?? ''), (int) ($session['amount_total'] ?? 0));
            return 'paid';
        }

        return ($session['status'] ?? '') === 'complete' ? 'processing' : null;
    }

    /**
     * Handle a Xendit invoice payload (from webhook or retrieveInvoice).
     *
     * @return string|null "paid", "processing", "expired" or null when unknown.
     */
    private function xenditInvoice(array $invoice): ?string
    {
        $invoiceId = is_string($invoice['id'] ?? null) ? $invoice['id'] : '';
        if ($invoiceId === '') {
            return null;
        }
        $payment = $this->payments->findByProvider(PaymentMethod::XENDIT, $invoiceId);
        if ($payment === null) {
            return null;
        }

        $status = strtoupper((string) ($invoice['status'] ?? ''));
        if ($status === 'PAID' || $status === 'SETTLED') {
            $paidAmount = XenditGateway::toCents($invoice['paid_amount'] ?? ($invoice['amount'] ?? 0));
            $currency = strtoupper((string) ($invoice['currency'] ?? $payment['currency']));
            $expectedCurrency = strtoupper((string) $payment['currency']);
            $expectedAmount = self::cents($payment['amount']);
            if ($currency !== $expectedCurrency || $paidAmount < $expectedAmount) {
                error_log('Multiresorts: Xendit notified ' . $paidAmount . ' ' . $currency . ' for payment ' . (int) $payment['id'] . ', asked ' . $expectedAmount . ' ' . $expectedCurrency . ': not recorded.');
                $this->payments->close((int) $payment['id'], PaymentRepository::FAILED, 'Xendit paid amount mismatch');
                return 'failed';
            }
            $txRef = is_string($invoice['payment_id'] ?? null) && $invoice['payment_id'] !== ''
                ? $invoice['payment_id']
                : $invoiceId;
            $this->complete($payment, $txRef, $expectedAmount);
            return 'paid';
        }
        if ($status === 'EXPIRED') {
            $this->payments->close((int) $payment['id'], PaymentRepository::CANCELLED, 'Xendit invoice expired');
            return 'expired';
        }

        return $status === 'PENDING' ? 'processing' : null;
    }

    private function complete(array $payment, string $transaction, int $amount): void
    {
        if ($this->payments->markPaid((int) $payment['id'], $transaction, $amount > 0 ? $amount : self::cents($payment['amount']))) {
            $this->settle((int) $payment['id_booking'], true);
        }
    }

    /**
     * Cents of a decimal amount read from the database.
     */
    public static function cents($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }
}
