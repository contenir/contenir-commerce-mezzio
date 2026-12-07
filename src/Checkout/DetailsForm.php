<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Checkout;

use function array_key_exists;
use function filter_var;
use function preg_match;
use function strtoupper;
use function trim;

use const FILTER_VALIDATE_EMAIL;

/**
 * Reads CheckoutDetails from the details form, whose fields are "name", "email", "phone" and "notes";
 * "delivery_name" (the buyer's name when left blank), "delivery_address_1", "delivery_address_2", "delivery_suburb",
 * "delivery_state", "delivery_postcode" and "delivery_country" (a two-letter code); "billing_same" ("1" when the
 * billing address is the delivery address), and the same seven "billing_" fields.
 *
 * @api
 *
 * @mago-expect lint:cyclomatic-complexity One check per field of the form; each method makes one kind of check.
 */
final class DetailsForm
{
    public const array FIELDS = [
        'name',
        'email',
        'phone',
        'notes',
        'delivery_name',
        'delivery_address_1',
        'delivery_address_2',
        'delivery_suburb',
        'delivery_state',
        'delivery_postcode',
        'delivery_country',
        'billing_same',
        'billing_name',
        'billing_address_1',
        'billing_address_2',
        'billing_suburb',
        'billing_state',
        'billing_postcode',
        'billing_country',
    ];

    private const array REQUIRED = [
        'name'               => 'Please enter your name.',
        'email'              => 'Please enter your email address.',
        'delivery_address_1' => 'Please enter the delivery address.',
        'delivery_suburb'    => 'Please enter the suburb or town.',
        'delivery_country'   => 'Please choose the country.',
    ];

    private const array REQUIRED_FOR_BILLING = [
        'billing_name'      => 'Please enter the name to bill.',
        'billing_address_1' => 'Please enter the billing address.',
        'billing_suburb'    => 'Please enter the billing suburb or town.',
        'billing_country'   => 'Please choose the billing country.',
    ];

    /**
     * Each of the form's fields, trimmed; empty when it was not given as a string.
     *
     * @return array<string, string>
     */
    public static function fields(mixed $body): array
    {
        $fields = [];
        foreach (self::FIELDS as $field) {
            $fields[$field] = trim(RequestBody::string($body, $field));
        }

        return $fields;
    }

    /**
     * The details a form gives, or a sentence for each field that is missing or invalid, by field name.
     *
     * @param array<string, string> $countries The countries a buyer may choose, by code; any two-letter code when
     *                                         empty.
     *
     * @return CheckoutDetails|non-empty-array<string, string>
     */
    public static function read(mixed $body, array $countries = []): CheckoutDetails|array
    {
        $form      = self::fields($body);
        $billing   = '1' !== ($form['billing_same'] ?? '');
        $required  = $billing ? [...self::REQUIRED, ...self::REQUIRED_FOR_BILLING] : self::REQUIRED;
        $countries = self::countries(
            $form,
            $billing ? ['delivery_country', 'billing_country'] : ['delivery_country'],
            $countries,
        );
        $errors = [...$countries, ...self::email($form), ...self::missing($form, $required)];

        return [] === $errors ? CheckoutDetails::fromForm($form) : $errors;
    }

    /**
     * A sentence for each country field that is not a country a buyer may choose.
     *
     * @param array<string, string> $form
     * @param list<string>          $fields
     * @param array<string, string> $countries
     *
     * @return array<string, string>
     */
    private static function countries(array $form, array $fields, array $countries): array
    {
        $errors = [];
        foreach ($fields as $field) {
            $code = $form[$field] ?? '';
            if ('' === $code || self::isCountry($code, $countries)) {
                continue;
            }

            $errors[$field] = 'We cannot deliver to that country.';
        }

        return $errors;
    }

    /**
     * @param array<string, string> $form
     *
     * @return array<string, string>
     */
    private static function email(array $form): array
    {
        $email = $form['email'] ?? '';

        return (
            '' === $email || false !== filter_var($email, FILTER_VALIDATE_EMAIL)
                ? []
                : ['email' => 'Please enter a valid email address.']
        );
    }

    /**
     * @param array<string, string> $countries
     */
    private static function isCountry(string $code, array $countries): bool
    {
        return (
            1 === preg_match('/^[A-Za-z]{2}$/D', $code)
                && ([] === $countries || array_key_exists(strtoupper($code), $countries))
        );
    }

    /**
     * A sentence for each required field left empty.
     *
     * @param array<string, string> $form
     * @param array<string, string> $required
     *
     * @return array<string, string>
     */
    private static function missing(array $form, array $required): array
    {
        $errors = [];
        foreach ($required as $field => $message) {
            if ('' !== ($form[$field] ?? '')) {
                continue;
            }

            $errors[$field] = $message;
        }

        return $errors;
    }
}
