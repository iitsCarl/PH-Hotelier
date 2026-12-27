<?php

namespace DevCarl\Extensions\Multiresorts\Payments;

use DevCarl\Extensions\Multiresorts\Booking\BookingMailer;
use DevCarl\Extensions\Multiresorts\Booking\BookingStatus;
use DevCarl\Extensions\Multiresorts\Currency\ExchangeRates;
use DevCarl\Extensions\Multiresorts\Repositories\BookingRepository;
use DevCarl\Extensions\Multiresorts\Repositories\PaymentRepository;
use DevCarl\Extensions\Multiresorts\Settings;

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
        $now = time();
        $config = $this->config($booking);
        $amount = self::dueNow($booking);
        if (!PaymentMethod::isOnline($method) || !$config->offers($method) || $amount <= 0 || !$this->canPayOnline($booking, $now)) {
            throw new PaymentException('This booking cannot be paid online now.');
        }

        // Void any earlier open Xendit invoice so the guest does not hold multiple payable OTC codes.
        $this->voidPendingInvoices($booking, 'Superseded by a new payment attempt');

        $currency = (string) ($booking['currency'] ?: (defined('PMS_DEFAULT_CURRENCY_CODE') ? PMS_DEFAULT_CURRENCY_CODE : 'PHP'));
        $paymentId = $this->payments->create((int) $booking['id'], $method, PaymentRepository::PENDING, $amount, $currency);

        $checkInAt = PaymentDeadline::fromBooking($booking, $this->hotelCheckIn($booking));
        $currentExpires = $booking['expires_at'] !== null ? (int) $booking['expires_at'] : null;
        $holdUntil = PaymentDeadline::extendHoldForPayment($now, $currentExpires, self::PAGE_MINUTES, $checkInAt);
        if ($currentExpires !== null && $holdUntil !== null && $holdUntil > $currentExpires) {
            $this->bookings->setPaymentDeadline((int) $booking['id'], $holdUntil);
        }
        $invoiceDuration = PaymentDeadline::invoiceDuration($now, $holdUntil, $config->holdMinutes * 60);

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
            'expires_at' => $now + $invoiceDuration,
            'invoice_duration' => $invoiceDuration,
            'locale' => $locale,
            'brand' => $hotelTitle
        ];
        if (
            $method === PaymentMethod::XENDIT
            && strtoupper($currency) === 'PHP'
            && !PaymentDeadline::allowsOtc($now, $checkInAt, $config->otcCutoffHours, $config->allowOtc)
        ) {
            $payment['payment_methods'] = XenditGateway::INSTANT_PH_METHODS;
        }

        try {
            if ($method === PaymentMethod::XENDIT) {
                $page = (new XenditGateway($config->xendit['secret'], $this->http))->createInvoice($payment + [
                    'success_url' => $link . $separator . 'payment=xendit&payment_id=' . $paymentId
                ]);
            } else {
                throw new PaymentException('Unsupported online payment method.');
            }
        } catch (PaymentException $exception) {
            $this->payments->close($paymentId, PaymentRepository::FAILED, $exception->getMessage());
            throw $exception;
        }
        $this->payments->setProviderRef($paymentId, $page['id']);

        return ['url' => $page['url'], 'fields' => $page['fields'] ?? []];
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
     * Record a payment received by the hotel (cash, card terminal, transfer…).
     * Voids any open online/OTC invoices once the prepayment is covered so the
     * guest cannot be double-charged later.
     *
     * @param int $amount In cents.
     * @return bool Whether the booking has just been confirmed by this payment.
     */
    public function record(array $booking, int $amount, string $method, string $note, ?int $userId, int $paidDate, bool $notify): bool
    {
        $currency = (string) ($booking['currency'] ?: (defined('PMS_DEFAULT_CURRENCY_CODE') ? PMS_DEFAULT_CURRENCY_CODE : 'PHP'));
        $this->payments->create((int) $booking['id'], $method, PaymentRepository::PAID, $amount, $currency, $note, $userId, $paidDate);

        $confirmed = $this->settle((int) $booking['id'], $notify);
        $updated = $this->bookings->find((int) $booking['id']);
        if ($confirmed || ($updated !== null && self::dueNow($updated) <= 0)) {
            $this->voidPendingInvoices($booking, 'Paid at the hotel');
        }

        return $confirmed;
    }

    /**
     * Expire any still-pending Xendit invoices for a booking (best-effort) and
     * close their local pending payment rows so open OTC slips or links cannot
     * be paid after the reservation is settled, cancelled, expired, or superseded.
     *
     * @return int Pending payment attempts closed.
     */
    public function voidPendingInvoices(array $booking, string $reason): int
    {
        $closed = 0;
        $config = null;
        foreach ($this->payments->forBooking((int) $booking['id']) as $payment) {
            if ($payment['status'] !== PaymentRepository::PENDING) {
                continue;
            }
            $invoiceId = trim((string) ($payment['provider_ref'] ?? ''));
            if ($payment['method'] === PaymentMethod::XENDIT && XenditGateway::isInvoiceId($invoiceId)) {
                $config = $config ?? $this->config($booking);
                if ($config->xendit['secret'] !== '') {
                    try {
                        (new XenditGateway($config->xendit['secret'], $this->http))->expireInvoice($invoiceId);
                    } catch (\Throwable $exception) {
                        error_log('Multiresorts: could not expire Xendit invoice ' . $invoiceId . ': ' . $exception->getMessage());
                    }
                }
            }
            $this->payments->close((int) $payment['id'], PaymentRepository::CANCELLED, $reason);
            $closed++;
        }

        return $closed;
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
     * the hotel) are left to the hotel, an attempt still open is expired and closed.
     *
     * @return array<int,array{method:string,amount:int,currency:string,state:string}> state: refunded, manual or failed.
     */
    public function refundForCancellation(array $booking): array
    {
        $this->voidPendingInvoices($booking, 'Booking cancelled by the guest');
        $lines = [];
        $config = null;
        foreach ($this->payments->forBooking((int) $booking['id']) as $payment) {
            $amount = self::cents($payment['amount']);
            if ($payment['status'] !== PaymentRepository::PAID || $amount <= 0) {
                continue;
            }
            $method = (string) $payment['method'];
            $currency = (string) ($payment['currency'] ?: ($booking['currency'] ?? ''));
            $line = ['method' => $method, 'amount' => $amount, 'currency' => $currency, 'state' => 'manual'];
            $transaction = trim((string) $payment['transaction_ref']);
            if ($method === PaymentMethod::XENDIT && $transaction !== '') {
                try {
                    $config = $config ?? $this->config($booking);
                    $invoiceId = trim((string) ($payment['provider_ref'] ?? ''));
                    $refund = (new XenditGateway($config->xendit['secret'], $this->http))->refund($invoiceId, $amount, $currency, (int) $payment['id']);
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
     * Cancel the bookings still unpaid after their deadline, void any open
     * Xendit invoices, and tell the guests (scheduled task).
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
            $this->voidPendingInvoices($booking, 'Booking expired');
            // The e-mail needs the rooms and taxes of the booking.
            $booking = $this->bookings->find((int) $booking['id']);
            if ($booking !== null) {
                $mailer->sendToGuest($booking, $mailer->hotel($booking), BookingMailer::TO_GUEST_EXPIRED, $mailer->guestLink($booking));
            }
        }

        return $cancelled;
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
            $channel = trim((string) ($invoice['payment_channel'] ?? $invoice['payment_method'] ?? ''));
            $this->complete($payment, $txRef, $expectedAmount, $channel);
            return 'paid';
        }
        if ($status === 'EXPIRED') {
            $this->payments->close((int) $payment['id'], PaymentRepository::CANCELLED, 'Xendit invoice expired');
            return 'expired';
        }

        return $status === 'PENDING' ? 'processing' : null;
    }

    private function complete(array $payment, string $transaction, int $amount, string $channel = ''): void
    {
        $recordedAmount = $amount > 0 ? $amount : self::cents($payment['amount']);
        if (!$this->payments->markPaid((int) $payment['id'], $transaction, $recordedAmount)) {
            return;
        }

        $confirmed = $this->settle((int) $payment['id_booking'], true);
        $booking = $this->bookings->find((int) $payment['id_booking']);
        if ($booking === null) {
            return;
        }

        if ($booking['status'] === BookingStatus::CANCELLED) {
            $note = 'Late payment after cancellation' . ($channel !== '' ? ' (' . $channel . ')' : '') . ' — review availability or refund';
            $this->payments->setNote((int) $payment['id'], $note);
            error_log('Multiresorts: late payment ' . (int) $payment['id'] . ' received for cancelled booking ' . ($booking['reference'] ?? $booking['id']) . '.');
            $mailer = new BookingMailer($this->db);
            $currency = strtoupper((string) ($payment['currency'] ?: ($booking['currency'] ?? 'PHP')));
            $mailer->sendLatePaymentAlert($booking, $mailer->hotel($booking), $recordedAmount, $currency, $channel, $transaction);
        } elseif ($confirmed) {
            $this->voidPendingInvoices($booking, 'Booking already paid');
        }
    }

    private function hotelCheckIn(array $booking): string
    {
        $statement = $this->db->prepare('SELECT check_in FROM pm_hotel WHERE id = :id LIMIT 1');
        if ($statement === false || !$statement->execute([':id' => (int) ($booking['id_hotel'] ?? 0)])) {
            return '';
        }

        return (string) ($statement->fetchColumn() ?: '');
    }

    /**
     * Cents of a decimal amount read from the database.
     */
    public static function cents($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }
}
