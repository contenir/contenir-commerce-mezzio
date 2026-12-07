<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Checkout;

use Contenir\Commerce\Cart\PricedCart;

/**
 * A checkout that can be paid for: the cart priced for the delivery address with the voucher, every line of it
 * available, and the details the buyer gave.
 *
 * @api
 */
final readonly class ReadyCheckout
{
    /**
     * @param string|null $voucherCode    The voucher code applied; null when there is none.
     * @param string|null $voucherProblem Why the voucher code the buyer entered could not be applied, for the buyer.
     */
    public function __construct(
        public PricedCart $cart,
        public CheckoutDetails $details,
        public ?string $voucherCode = null,
        public ?string $voucherProblem = null,
    ) {}
}
