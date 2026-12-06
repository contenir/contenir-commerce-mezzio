<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Cart;

use Contenir\Commerce\Exception\OverflowException;
use Contenir\Commerce\Money\Money;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;

/**
 * Reads a cart against the catalogue.
 *
 * @api
 */
final readonly class CartPricer
{
    public function __construct(
        private CatalogueInterface $catalogue,
    ) {}

    /**
     * @throws DbModelException
     * @throws OverflowException When a line total or the subtotal exceeds the integer range of cents.
     */
    public function price(Cart $cart): PricedCart
    {
        $kept     = $cart;
        $lines    = [];
        $subtotal = Money::zero();
        foreach ($cart->lines() as $line) {
            $entry = $this->catalogue->find($line->itemVariantId);
            if (null === $entry) {
                $kept = $kept->without($line->itemVariantId);
                continue;
            }

            $priced = new PricedLine(
                $line->itemVariantId,
                $entry,
                $line->quantity,
                $entry->variant->getPrice()->multiply($line->quantity),
                $entry->canSell($line->quantity),
            );
            $lines[] = $priced;
            if ($priced->available) {
                $subtotal = $subtotal->add($priced->total);
            }
        }

        return new PricedCart($kept, $lines, $subtotal);
    }
}
