<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Cart;

use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Order\PurchaseItem;

/**
 * A cart line as it stands now: its variant and item as stored, the unit price and line total, and whether the
 * quantity can still be bought.
 *
 * @api
 */
final readonly class PricedLine
{
    public function __construct(
        public int $itemVariantId,
        public CatalogueEntry $entry,
        public int $quantity,
        public Money $total,
        public bool $available,
    ) {}

    /**
     * The variant's label, such as "A3"; null for an item's only variant.
     */
    public function getLabel(): ?string
    {
        return $this->entry->variant->label;
    }

    /**
     * The item's title, as new orders check it; empty when the item gives none.
     */
    public function getTitle(): string
    {
        return $this->entry->item->getTitle() ?? '';
    }

    public function getUnitPrice(): Money
    {
        return $this->entry->variant->getPrice();
    }

    /**
     * The line as an order line, for contenir-commerce's createPendingOrder().
     */
    public function toPurchaseItem(): PurchaseItem
    {
        return new PurchaseItem(
            $this->itemVariantId,
            $this->getTitle(),
            $this->getUnitPrice(),
            $this->quantity,
            $this->getLabel(),
        );
    }
}
