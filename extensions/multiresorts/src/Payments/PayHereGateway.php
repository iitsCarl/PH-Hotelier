<?php

namespace Pandao\Extensions\Multiresorts\Payments;

/**
 * Payments with PayHere (Sri Lanka), on its checkout page: the guest is sent
 * there with a signed form, pays by card or with a local wallet, and PayHere
 * tells the site by a signed notification; no card number goes through the
 * site. The address the guest comes back to carries no outcome: only the
 * notification says a payment is made.
 *
 * Cards issued in Sri Lanka pay in rupees only. A site that sells in another
 * currency PayHere takes lets its guests choose the rupee, at the rate the
 * site gives; a site that sells in a currency PayHere does not take charges
 * in rupees.
 *
 * Pure: no network call, the form is posted by the browser of the guest.
 */
final class PayHereGateway
{
    private const LIVE = 'https://www.payhere.lk/pay/checkout';
    private const SANDBOX = 'https://sandbox.payhere.lk/pay/checkout';

    /** The rupee of Sri Lanka, the only currency its cards pay in. */
    public const LOCAL = 'LKR';
    /** Currencies PayHere charges in (rupees and US dollars on its Lite plan, all five on the others). */
    public const CURRENCIES = ['LKR', 'USD', 'GBP', 'EUR', 'AUD'];

    /** Outcomes of a notification (status_code). */
    public const PAID = 2;
    public const PENDING = 0;
    public const CANCELLED = -1;
    public const FAILED = -2;
    public const CHARGEDBACK = -3;

    /** @var string */
    private $merchantId;
    /** @var string */
    private $secret;
    /** @var bool */
    private $sandbox;

    public function __construct(string $merchantId, string $secret, bool $sandbox)
    {
        $this->merchantId = trim($merchantId);
        $this->secret = trim($secret);
        $this->sandbox = $sandbox;
    }

    /**
     * Whether a text looks like a Merchant ID: a short code of letters and
     * digits, never the long Merchant Secret pasted in its place.
     */
    public static function isMerchantId(string $value): bool
    {
        return preg_match('/^[A-Za-z0-9]{4,20}$/', trim($value)) === 1;
    }

    /**
     * Currency a payment is charged in, and its rate from the currency of the
     * site: the rupee when the guest asks for it or when PayHere does not
     * take the currency of the site, else the currency of the site.
     *
     * @param bool $local The guest pays in rupees (card issued in Sri Lanka).
     * @param float|null $localRate Rupees for one unit of the currency of the site, null without a rate.
     * @return array{currency:string,rate:float}|null Null when PayHere cannot charge this site.
     */
    public static function charge(string $currency, bool $local, ?float $localRate): ?array
    {
        $currency = strtoupper(trim($currency));
        if ($currency === self::LOCAL) {
            return ['currency' => self::LOCAL, 'rate' => 1.0];
        }
        $taken = in_array($currency, self::CURRENCIES, true);
        if ($localRate !== null && $localRate > 0 && ($local || !$taken)) {
            return ['currency' => self::LOCAL, 'rate' => $localRate];
        }

        return $taken ? ['currency' => $currency, 'rate' => 1.0] : null;
    }

    /**
     * Whether the guests are given the choice of the rupee: the site sells in
     * another currency PayHere takes, and gives its rate.
     */
    public static function offersLocal(string $currency, ?float $localRate): bool
    {
        $currency = strtoupper(trim($currency));

        return $currency !== self::LOCAL && in_array($currency, self::CURRENCIES, true) && $localRate !== null && $localRate > 0;
    }

    /**
     * Whether a country typed by a guest is Sri Lanka, whose cards pay in rupees.
     */
    public static function isLocalCountry(string $country): bool
    {
        $country = function_exists('mb_strtolower') ? mb_strtolower(trim($country), 'UTF-8') : strtolower(trim($country));
        if (in_array($country, ['lk', 'lka'], true)) {
            return true;
        }
        $letters = (string) preg_replace('/[\s.\-_,\']+/u', '', $country);
        foreach (['srilanka', 'ceylon', 'ලංකා', 'இலங்கை'] as $name) {
            if ($letters !== '' && strpos($letters, $name) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * The form that sends the guest to the checkout page of PayHere.
     *
     * @param array{amount:int,currency:string,label:string,email:string,reference:string,booking:int,payment:int,success_url:string,cancel_url:string,notify_url:string,firstname:string,lastname:string,phone:string,address:string,city:string,country:string} $payment
     *        amount: in cents of the currency charged.
     * @return array{id:string,url:string,fields:array<string,string>} id: the order PayHere names in its notification.
     */
    public function checkout(array $payment): array
    {
        $currency = strtoupper((string) $payment['currency']);
        $amount = (int) $payment['amount'];
        if ($this->merchantId === '' || $this->secret === '' || $amount <= 0 || !in_array($currency, self::CURRENCIES, true)) {
            throw new PaymentException('PayHere cannot take this payment.');
        }
        $order = self::order((string) $payment['reference'], (int) $payment['payment']);
        $separator = strpos((string) $payment['success_url'], '?') === false ? '?' : '&';
        // PayHere asks for every detail of the payer: what the guest left empty is said unknown.
        $given = static function ($value, int $length): string {
            $value = trim((string) preg_replace('/\s+/u', ' ', (string) $value));
            $value = function_exists('mb_substr') ? mb_substr($value, 0, $length, 'UTF-8') : substr($value, 0, $length);

            return $value !== '' ? $value : 'N/A';
        };

        return [
            'id' => $order,
            'url' => $this->sandbox ? self::SANDBOX : self::LIVE,
            'fields' => [
                'merchant_id' => $this->merchantId,
                'return_url' => $payment['success_url'] . $separator . 'order=' . rawurlencode($order),
                'cancel_url' => (string) $payment['cancel_url'],
                'notify_url' => (string) $payment['notify_url'],
                'order_id' => $order,
                'items' => $given($payment['label'], 100),
                'currency' => $currency,
                'amount' => self::value($amount),
                'first_name' => $given($payment['firstname'], 50),
                'last_name' => $given($payment['lastname'], 50),
                'email' => $given($payment['email'], 100),
                'phone' => $given($payment['phone'], 30),
                'address' => $given($payment['address'], 100),
                'city' => $given($payment['city'], 50),
                'country' => $given($payment['country'], 50),
                'custom_1' => (string) (int) $payment['payment'],
                'custom_2' => (string) (int) $payment['booking'],
                'hash' => $this->hash($order, $amount, $currency)
            ]
        ];
    }

    /**
     * Order of a payment attempt: the reference of the booking and the
     * payment of the site, so that each attempt has its own.
     */
    public static function order(string $reference, int $paymentId): string
    {
        return preg_replace('/[^A-Za-z0-9\-]/', '', $reference) . '-' . $paymentId;
    }

    /**
     * Whether a text may be an order given by order().
     */
    public static function isOrder(string $order): bool
    {
        return preg_match('/^[A-Za-z0-9\-]{1,40}-[0-9]{1,12}$/', $order) === 1;
    }

    /**
     * Signature of a payment request, as PayHere checks it.
     *
     * @param int $amount In cents.
     */
    public function hash(string $order, int $amount, string $currency): string
    {
        return strtoupper(md5($this->merchantId . $order . self::value($amount) . strtoupper($currency) . strtoupper(md5($this->secret))));
    }

    /**
     * A notification of PayHere (fields posted to the notification address),
     * when it is signed with the secret of this account.
     *
     * @param array<string,mixed> $fields
     * @return array{order:string,payment:string,amount:int,currency:string,status:int,method:string,message:string}|null
     *         amount: in cents of the currency charged. Null when the signature is not that of the account.
     */
    public function notification(array $fields): ?array
    {
        foreach (['merchant_id', 'order_id', 'payhere_amount', 'payhere_currency', 'status_code', 'md5sig'] as $name) {
            if (!is_string($fields[$name] ?? null) || $fields[$name] === '' || strlen($fields[$name]) > 100) {
                return null;
            }
        }
        $amount = str_replace(',', '', $fields['payhere_amount']);
        if ($this->merchantId === '' || $this->secret === '' || $fields['merchant_id'] !== $this->merchantId
            || preg_match('/^-?[0-9]{1,2}$/', $fields['status_code']) !== 1 || preg_match('/^[0-9]{1,12}(\.[0-9]{1,4})?$/', $amount) !== 1) {
            return null;
        }
        // PayHere signs the amount as it sends it; its own modules check it written with two decimals.
        $signed = false;
        foreach (array_unique([$fields['payhere_amount'], number_format((float) $amount, 2, '.', '')]) as $written) {
            $expected = strtoupper(md5(
                $this->merchantId . $fields['order_id'] . $written . $fields['payhere_currency'] . $fields['status_code'] . strtoupper(md5($this->secret))
            ));
            $signed = hash_equals($expected, strtoupper($fields['md5sig'])) || $signed;
        }
        if (!$signed) {
            return null;
        }
        $text = static function ($value): string {
            return is_scalar($value) ? substr(trim((string) $value), 0, 100) : '';
        };

        return [
            'order' => $fields['order_id'],
            'payment' => $text($fields['payment_id'] ?? ''),
            'amount' => (int) round(((float) $amount) * 100),
            'currency' => strtoupper($fields['payhere_currency']),
            'status' => (int) $fields['status_code'],
            'method' => $text($fields['method'] ?? ''),
            'message' => $text($fields['status_message'] ?? '')
        ];
    }

    /**
     * What PayHere was asked to charge for a payment of the site: its amount
     * in the currency of the booking, or the amount in another currency kept
     * beside it (the rupee, for a card issued in Sri Lanka).
     *
     * @param array<string,mixed> $payment Payment of the site: amount, currency, charged_amount, charged_currency.
     * @return array{0:int,1:string} Cents and currency.
     */
    public static function asked(array $payment): array
    {
        $other = trim((string) ($payment['charged_currency'] ?? '')) !== '';

        return [
            (int) round(((float) ($other ? $payment['charged_amount'] : ($payment['amount'] ?? 0))) * 100),
            strtoupper(trim((string) ($other ? $payment['charged_currency'] : ($payment['currency'] ?? ''))))
        ];
    }

    /**
     * What a notification means for the payment of the site it names: "paid"
     * when PayHere charged what the site asked, "mismatch" when it charged
     * another amount or currency, "chargeback" when the bank of the guest
     * took the payment back, "open" for a payment pending, refused or left:
     * the guest may still pay on the same page of PayHere, which then
     * notifies the payment.
     *
     * @param array<string,mixed> $payment Payment of the site, see asked().
     * @param array{amount:int,currency:string,status:int} $notice See notification().
     */
    public static function outcome(array $payment, array $notice): string
    {
        if ($notice['status'] === self::CHARGEDBACK) {
            return 'chargeback';
        }
        if ($notice['status'] !== self::PAID) {
            return 'open';
        }
        [$amount, $currency] = self::asked($payment);

        return $notice['amount'] === $amount && $notice['currency'] === $currency ? 'paid' : 'mismatch';
    }

    /**
     * "1234.50" from 123450 cents, as PayHere reads and signs an amount.
     */
    public static function value(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
