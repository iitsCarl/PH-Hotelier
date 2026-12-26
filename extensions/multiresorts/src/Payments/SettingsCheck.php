<?php

namespace DevCarl\Extensions\Multiresorts\Payments;

/**
 * Checks of the payment settings: validates the Xendit secret key when enabled.
 */
final class SettingsCheck
{
    public function __construct($db = null)
    {
    }

    /**
     * Settings validator declared to DevCarl CMS, also used for the hotels.
     *
     * @param array<string,mixed> $values
     * @return array<string,string> Field => "[TEXT_KEY]".
     */
    public function validate(array $values): array
    {
        return self::accounts($values, in_array(PaymentMethod::XENDIT, (array) ($values['methods'] ?? []), true));
    }

    /**
     * @param bool $required Whether the Xendit secret key must be given.
     * @return array<string,string>
     */
    public static function accounts(array $values, bool $required): array
    {
        $errors = [];
        $xenditSecret = trim((string) ($values['xendit_secret_key'] ?? ''));
        $xenditRequired = $required || in_array(PaymentMethod::XENDIT, (array) ($values['methods'] ?? []), true);
        if (($xenditSecret !== '' || $xenditRequired) && !XenditGateway::isSecretKey($xenditSecret)) {
            $errors['xendit_secret_key'] = '[MR_XENDIT_KEY_INVALID]';
        }

        return $errors;
    }
}
