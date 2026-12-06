<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Cart;

use Contenir\Commerce\Model\Entity\AbstractItemEntity;
use Contenir\Commerce\Model\Entity\AbstractItemVariantEntity;

/**
 * A stored variant with the item it belongs to.
 *
 * @api
 */
final readonly class CatalogueEntry
{
    public function __construct(
        public AbstractItemEntity $item,
        public AbstractItemVariantEntity $variant,
    ) {}

    /**
     * Whether $quantity units can be bought now: the item is listed and the variant has them in stock.
     */
    public function canSell(int $quantity): bool
    {
        return $this->item->isListed() && $this->variant->hasStock($quantity);
    }
}
