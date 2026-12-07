<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Checkout;

use Mezzio\Session\SessionInterface;

use function is_array;
use function is_string;

/**
 * Keeps what the buyer gives at checkout in their session, under one key: the details from the details step, and
 * the voucher code they entered. Nothing of the card is ever kept.
 *
 * @api
 */
final readonly class SessionCheckout
{
    public const string DEFAULT_KEY = 'contenir_commerce_checkout';

    /**
     * @param non-empty-string $key
     */
    public function __construct(
        private string $key = self::DEFAULT_KEY,
    ) {}

    /**
     * Forgets the details and the voucher code, once the order is paid for.
     */
    public function clear(SessionInterface $session): void
    {
        $session->unset($this->key);
    }

    /**
     * The details the buyer gave, or null when they have given none, or none a buyer could give now.
     *
     * @param array<string, string> $countries
     */
    public function details(SessionInterface $session, array $countries = []): ?CheckoutDetails
    {
        $details = DetailsForm::read($this->stored($session)['details'] ?? null, $countries);

        return $details instanceof CheckoutDetails ? $details : null;
    }

    public function saveDetails(SessionInterface $session, CheckoutDetails $details): void
    {
        $this->put($session, 'details', $details->toForm());
    }

    public function saveVoucherCode(SessionInterface $session, ?string $code): void
    {
        $this->put($session, 'voucher', $code);
    }

    /**
     * The voucher code the buyer entered, or null.
     *
     * @mago-expect analysis:mixed-assignment The session holds whatever was put in it; the code is checked here.
     */
    public function voucherCode(SessionInterface $session): ?string
    {
        $code = $this->stored($session)['voucher'] ?? null;

        return is_string($code) ? $code : null;
    }

    /**
     * @param array<string, string>|string|null $value
     */
    private function put(SessionInterface $session, string $name, array|string|null $value): void
    {
        $session->set($this->key, [...$this->stored($session), $name => $value]);
    }

    /**
     * @return array<array-key, mixed>
     *
     * @mago-expect analysis:mixed-assignment The session holds whatever was put in it; its type is checked here.
     */
    private function stored(SessionInterface $session): array
    {
        $stored = $session->get($this->key);

        return is_array($stored) ? $stored : [];
    }
}
