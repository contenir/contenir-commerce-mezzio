<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Cart;

use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Order\PurchaseItem;

use function array_filter;
use function array_map;
use function array_values;

/**
 * The cart read against the catalogue: its lines with their prices, and the subtotal of the lines that can be
 * bought. Lines whose variant or item is gone are left out, and so is their place in the cart.
 *
 * @api
 */
final readonly class PricedCart
{
    /**
     * @param Cart             $cart     The cart without the lines whose variant or item is gone.
     * @param list<PricedLine> $lines
     */
    public function __construct(
        public Cart $cart,
        public array $lines,
        public Money $subtotal,
    ) {}

    /**
     * @return list<PricedLine>
     */
    public function availableLines(): array
    {
        return array_values(array_filter($this->lines, static fn(PricedLine $line): bool => $line->available));
    }

    /**
     * Whether a line can no longer be bought in its quantity, because its item has been unlisted or its variant
     * has too few units left.
     */
    public function hasUnavailable(): bool
    {
        return $this->availableLines() !== $this->lines;
    }

    public function isEmpty(): bool
    {
        return [] === $this->lines;
    }

    /**
     * The lines that can be bought, as order lines for contenir-commerce's createPendingOrder().
     *
     * @return list<PurchaseItem>
     */
    public function purchaseItems(): array
    {
        return array_map(static fn(PricedLine $line): PurchaseItem => $line->toPurchaseItem(), $this->availableLines());
    }
}
