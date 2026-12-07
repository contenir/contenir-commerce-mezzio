<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Checkout;

/**
 * Why the checkout cannot go on: shown on the problem page, with the items concerned.
 *
 * @api
 */
enum CheckoutProblem: string
{
    /**
     * An item cannot be shipped to the delivery country. Nothing was charged.
     */
    case Unshippable = 'unshippable';

    /**
     * An item sold, or was unlisted, before the payment went through. It has been taken out of the cart, and
     * nothing was charged.
     */
    case Unavailable = 'unavailable';

    /**
     * The payment provider did not answer, or the order could not be completed once the card may have been charged,
     * so whether the buyer has paid is not known. The order is kept for staff to check with the provider.
     */
    case Unconfirmed = 'unconfirmed';

    /**
     * A sentence for the buyer, which the default template shows.
     */
    public function message(): string
    {
        return match ($this) {
            self::Unshippable => 'Sorry, we cannot deliver these items to the country you chose.',
            self::Unavailable
                => 'Sorry, these items sold before your payment went through. They have been taken out of your cart, and your card has not been charged.',
            self::Unconfirmed
                => 'Sorry, we could not confirm your payment. Please contact us before you try again, quoting your order reference.',
        };
    }

    /**
     * The response status the problem page is shown with.
     */
    public function status(): int
    {
        return match ($this) {
            self::Unshippable => 422,
            self::Unavailable => 409,
            self::Unconfirmed => 502,
        };
    }
}
