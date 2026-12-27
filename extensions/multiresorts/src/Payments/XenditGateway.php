<?php

namespace DevCarl\Extensions\Multiresorts\Payments;

/**
 * Payments on a Xendit Invoice checkout page (https://developers.xendit.co):
 * the guest pays by card, GCash, Maya, GrabPay, QRPh, e-wallet or bank
 * transfer on the page hosted by Xendit; no card details go through the site.
 */
final class XenditGateway
{
    private const API = 'https://api.xendit.co/';
    /** Currencies without fractional minor units for Xendit invoice amounts. */
    private const ZERO_DECIMAL = ['IDR', 'JPY', 'VND'];
    /**
     * Instant Philippine Xendit Invoice channels (excludes retail / over-the-counter
     * outlets such as 7-Eleven, Cebuana, ECPay, LBC, and Palawan Express).
     */
    public const INSTANT_PH_METHODS = [
        'CREDIT_CARD',
        'GCASH',
        'PAYMAYA',
        'GRABPAY',
        'SHOPEEPAY',
        'QRPH',
        'DD_BPI',
        'DD_UBP',
        'DD_RCBC',
        'DD_BDO_ONLINE_BANKING',
        'DD_CHINABANK'
    ];

    /** @var string Secret API key (xnd_development_… or xnd_production_…). */
    private $secretKey;
    /** @var HttpClient */
    private $http;

    public function __construct(string $secretKey, ?HttpClient $http = null)
    {
        $this->secretKey = $secretKey;
        $this->http = $http ?? new HttpClient();
    }

    /**
     * Whether a string looks like a Xendit secret API key.
     */
    public static function isSecretKey(string $key): bool
    {
        return preg_match('/^xnd_(development|production)_[A-Za-z0-9_-]{10,}$/', trim($key)) === 1;
    }

    /**
     * Whether a string looks like a Xendit invoice id.
     */
    public static function isInvoiceId(string $invoiceId): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{8,100}$/', $invoiceId) === 1;
    }

    /**
     * Open a Xendit hosted invoice for an amount (in cents of currency).
     *
     * @param array{amount:int,currency:string,label:string,email:string,reference:string,booking:int,payment:int,success_url:string,cancel_url:string,expires_at?:int,invoice_duration?:int,payment_methods?:string[]} $payment
     * @return array{id:string,url:string}
     * @throws PaymentException
     */
    public function createInvoice(array $payment): array
    {
        $currency = strtoupper(trim($payment['currency']));
        $majorAmount = self::toApiAmount($payment['amount'], $currency);
        if ($majorAmount <= 0) {
            throw new PaymentException('Invalid Xendit invoice amount.');
        }

        $duration = isset($payment['invoice_duration'])
            ? (int) $payment['invoice_duration']
            : ((int) ($payment['expires_at'] ?? (time() + PaymentDeadline::INSTANT_HOLD_SECONDS)) - time());
        $duration = max(PaymentDeadline::MIN_INVOICE_SECONDS, min(PaymentDeadline::MAX_INVOICE_SECONDS, $duration));

        $payload = [
            'external_id' => 'mr-' . (int) $payment['payment'] . '-' . $payment['reference'],
            'amount' => $majorAmount,
            'currency' => $currency,
            'description' => mb_substr($payment['label'], 0, 250),
            'payer_email' => $payment['email'],
            'invoice_duration' => $duration,
            'success_redirect_url' => $payment['success_url'],
            'failure_redirect_url' => $payment['cancel_url'],
            'metadata' => [
                'booking' => (string) $payment['booking'],
                'payment' => (string) $payment['payment'],
                'reference' => (string) $payment['reference']
            ]
        ];
        $methods = isset($payment['payment_methods']) && is_array($payment['payment_methods'])
            ? array_values(array_filter(array_map('strval', $payment['payment_methods'])))
            : [];
        if ($methods !== []) {
            $payload['payment_methods'] = $methods;
        }

        $raw = $this->http->request(
            'POST',
            self::API . 'v2/invoices',
            $this->headers(['Content-Type: application/json']),
            json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
        // If a merchant's Xendit account does not have one of the filtered channel codes
        // activated, fall back once without payment_methods rather than blocking checkout.
        if ($methods !== [] && $raw['status'] === 400) {
            error_log('Multiresorts: Xendit rejected payment_methods filter, retrying with account defaults.');
            unset($payload['payment_methods']);
            $raw = $this->http->request(
                'POST',
                self::API . 'v2/invoices',
                $this->headers(['Content-Type: application/json']),
                json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            );
        }

        $response = HttpClient::json($raw, 'Xendit');

        $id = $response['id'] ?? null;
        $url = $response['invoice_url'] ?? null;
        if (!is_string($id) || !is_string($url) || strpos($url, 'https://') !== 0) {
            throw new PaymentException('Xendit returned no invoice payment page.');
        }

        return ['id' => $id, 'url' => $url];
    }

    /**
     * Retrieve an invoice to verify its status when the guest returns.
     *
     * @throws PaymentException
     */
    public function retrieveInvoice(string $invoiceId): array
    {
        if (!self::isInvoiceId($invoiceId)) {
            throw new PaymentException('Invalid Xendit invoice id.');
        }

        return HttpClient::json(
            $this->http->request('GET', self::API . 'v2/invoices/' . rawurlencode($invoiceId), $this->headers()),
            'Xendit'
        );
    }

    /**
     * Manually expire (void) an open Xendit invoice so any generated OTC
     * payment code or link can no longer be paid.
     *
     * @throws PaymentException
     */
    public function expireInvoice(string $invoiceId): array
    {
        if (!self::isInvoiceId($invoiceId)) {
            throw new PaymentException('Invalid Xendit invoice id.');
        }

        return HttpClient::json(
            $this->http->request(
                'POST',
                self::API . 'invoices/' . rawurlencode($invoiceId) . '/expire!',
                $this->headers(['Content-Type: application/json']),
                '{}'
            ),
            'Xendit'
        );
    }

    /**
     * Verify an incoming Xendit webhook using its X-Callback-Token header.
     *
     * @return array<string,mixed>|null Decoded payload when token and JSON are valid.
     */
    public static function verifyWebhook(string $payload, string $callbackHeader, string $expectedToken): ?array
    {
        $expectedToken = trim($expectedToken);
        $callbackHeader = trim($callbackHeader);
        if ($expectedToken === '' || $callbackHeader === '' || !hash_equals($expectedToken, $callbackHeader)) {
            return null;
        }

        $event = json_decode($payload, true);
        if (!is_array($event) || !is_string($event['id'] ?? null) || !self::isInvoiceId($event['id'])) {
            return null;
        }

        return $event;
    }

    /**
     * Refund a paid Xendit invoice payment via Refunds API.
     *
     * @return array{id:string,status:string}
     * @throws PaymentException
     */
    public function refund(string $invoiceId, int $amount, string $currency, int $paymentId): array
    {
        $currency = strtoupper(trim($currency));
        $majorAmount = self::toApiAmount($amount, $currency);
        if (!self::isInvoiceId($invoiceId) || $majorAmount <= 0) {
            throw new PaymentException('Invalid Xendit invoice to refund.');
        }

        $response = HttpClient::json(
            $this->http->request(
                'POST',
                self::API . 'refunds',
                $this->headers([
                    'Content-Type: application/json',
                    'idempotency-key: mr-xendit-refund-' . $paymentId
                ]),
                json_encode([
                    'invoice_id' => $invoiceId,
                    'amount' => $majorAmount,
                    'currency' => $currency,
                    'reason' => 'REQUESTED_BY_CUSTOMER',
                    'metadata' => ['payment' => (string) $paymentId]
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            ),
            'Xendit'
        );

        if (!is_string($response['id'] ?? null)) {
            throw new PaymentException('Xendit returned no refund.');
        }

        return ['id' => $response['id'], 'status' => (string) ($response['status'] ?? '')];
    }

    /**
     * Convert minor units (cents) to Xendit API major amount.
     *
     * @return int|float
     */
    public static function toApiAmount(int $cents, string $currency)
    {
        if (in_array(strtoupper($currency), self::ZERO_DECIMAL, true)) {
            return (int) round($cents / 100);
        }

        return round($cents / 100, 2);
    }

    /**
     * Convert a Xendit API major amount back to minor units (cents).
     */
    public static function toCents($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /**
     * @param string[] $extra
     * @return string[]
     */
    private function headers(array $extra = []): array
    {
        return array_merge([
            'Authorization: Basic ' . base64_encode($this->secretKey . ':'),
            'Accept: application/json'
        ], $extra);
    }
}
