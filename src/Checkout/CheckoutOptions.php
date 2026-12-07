<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Checkout;

use Contenir\Commerce\Mezzio\Exception\InvalidArgumentException;

use function get_debug_type;
use function is_array;
use function is_string;
use function preg_match;
use function sprintf;

/**
 * The checkout's settings, from the "contenir_commerce_mezzio.checkout" config key: the template of each step, the
 * path each step is routed to, the session keys the checkout is kept under, and the countries a buyer may choose.
 *
 * @api
 */
final readonly class CheckoutOptions
{
    public const string DEFAULT_DETAILS_TEMPLATE = 'contenir-commerce::checkout-details';

    public const string DEFAULT_REVIEW_TEMPLATE = 'contenir-commerce::checkout-review';

    public const string DEFAULT_PROBLEM_TEMPLATE = 'contenir-commerce::checkout-problem';

    public const string DEFAULT_THANK_YOU_TEMPLATE = 'contenir-commerce::checkout-thank-you';

    public const string DEFAULT_CART_PATH = '/cart';

    public const string DEFAULT_DETAILS_PATH = '/checkout';

    public const string DEFAULT_REVIEW_PATH = '/checkout/review';

    public const string DEFAULT_PAY_PATH = '/checkout/pay';

    public const string DEFAULT_THANK_YOU_PATH = '/checkout/thank-you';

    /**
     * @param non-empty-string      $detailsTemplate
     * @param non-empty-string      $reviewTemplate
     * @param non-empty-string      $problemTemplate
     * @param non-empty-string      $thankYouTemplate
     * @param non-empty-string      $cartPath
     * @param non-empty-string      $detailsPath
     * @param non-empty-string      $reviewPath
     * @param non-empty-string      $payPath
     * @param non-empty-string      $thankYouPath
     * @param non-empty-string      $sessionKey        The session key the details and voucher code are kept under.
     * @param non-empty-string      $paymentSessionKey The session key the attempts to pay are kept under.
     * @param array<string, string> $countries The countries a buyer may choose, by two-letter code in upper case; any
     *                                         two-letter code when empty.
     *
     * @mago-expect lint:excessive-parameter-list One parameter per setting.
     */
    public function __construct(
        public string $detailsTemplate = self::DEFAULT_DETAILS_TEMPLATE,
        public string $reviewTemplate = self::DEFAULT_REVIEW_TEMPLATE,
        public string $problemTemplate = self::DEFAULT_PROBLEM_TEMPLATE,
        public string $thankYouTemplate = self::DEFAULT_THANK_YOU_TEMPLATE,
        public string $cartPath = self::DEFAULT_CART_PATH,
        public string $detailsPath = self::DEFAULT_DETAILS_PATH,
        public string $reviewPath = self::DEFAULT_REVIEW_PATH,
        public string $payPath = self::DEFAULT_PAY_PATH,
        public string $thankYouPath = self::DEFAULT_THANK_YOU_PATH,
        public string $sessionKey = SessionCheckout::DEFAULT_KEY,
        public string $paymentSessionKey = SessionPayment::DEFAULT_KEY,
        public array $countries = [],
    ) {}

    /**
     * @param array<mixed> $config The application config.
     *
     * @throws InvalidArgumentException When a setting is of the wrong type, or empty.
     *
     * @mago-expect analysis:mixed-assignment The config is untyped; each setting is checked here.
     */
    public static function fromConfig(array $config): self
    {
        $package  = $config['contenir_commerce_mezzio'] ?? [];
        $checkout = is_array($package) ? $package['checkout'] ?? [] : [];
        if (! is_array($checkout)) {
            throw new InvalidArgumentException('contenir_commerce_mezzio.checkout must be an array');
        }

        return new self(
            self::string($checkout, 'details_template', self::DEFAULT_DETAILS_TEMPLATE),
            self::string($checkout, 'review_template', self::DEFAULT_REVIEW_TEMPLATE),
            self::string($checkout, 'problem_template', self::DEFAULT_PROBLEM_TEMPLATE),
            self::string($checkout, 'thank_you_template', self::DEFAULT_THANK_YOU_TEMPLATE),
            self::string($checkout, 'cart_path', self::DEFAULT_CART_PATH),
            self::string($checkout, 'details_path', self::DEFAULT_DETAILS_PATH),
            self::string($checkout, 'review_path', self::DEFAULT_REVIEW_PATH),
            self::string($checkout, 'pay_path', self::DEFAULT_PAY_PATH),
            self::string($checkout, 'thank_you_path', self::DEFAULT_THANK_YOU_PATH),
            self::string($checkout, 'session_key', SessionCheckout::DEFAULT_KEY),
            self::string($checkout, 'payment_session_key', SessionPayment::DEFAULT_KEY),
            self::countries($checkout['countries'] ?? []),
        );
    }

    /**
     * @return array<string, string>
     *
     * @throws InvalidArgumentException When the list is not an array of names by two-letter code.
     *
     * @mago-expect analysis:mixed-assignment The config is untyped; each country is checked here.
     */
    private static function countries(mixed $countries): array
    {
        if (! is_array($countries)) {
            throw self::wrongType('countries', 'an array of country names by two-letter code', $countries);
        }

        $checked = [];
        foreach ($countries as $code => $name) {
            if (! is_string($code) || 1 !== preg_match('/^[A-Z]{2}$/D', $code) || ! is_string($name) || '' === $name) {
                throw self::wrongType('countries', 'an array of country names by two-letter code', $countries);
            }

            $checked[$code] = $name;
        }

        return $checked;
    }

    /**
     * @param array<mixed>     $checkout
     * @param non-empty-string $default
     *
     * @return non-empty-string
     *
     * @throws InvalidArgumentException When the setting is not a string, or is empty.
     *
     * @mago-expect analysis:mixed-assignment The config is untyped; the setting is checked here.
     */
    private static function string(array $checkout, string $key, string $default): string
    {
        $value = $checkout[$key] ?? $default;

        return is_string($value) && '' !== $value
            ? $value
            : throw self::wrongType($key, 'a non-empty string', $value);
    }

    private static function wrongType(string $key, string $expected, mixed $value): InvalidArgumentException
    {
        return new InvalidArgumentException(sprintf(
            'contenir_commerce_mezzio.checkout.%s must be %s, got %s',
            $key,
            $expected,
            get_debug_type($value),
        ));
    }
}
