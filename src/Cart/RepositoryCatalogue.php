<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Cart;

use Contenir\Commerce\Model\Repository\ItemRepository;
use Contenir\Commerce\Model\Repository\ItemVariantRepository;
use Override;

/**
 * The catalogue as contenir-commerce stores it, read through its repositories, so a site's own item and variant
 * entities are the ones returned. Rows are re-read even when the entity manager already holds them, so stock and
 * listing are always as stored now.
 *
 * @api
 */
final readonly class RepositoryCatalogue implements CatalogueInterface
{
    public function __construct(
        private ItemRepository $items,
        private ItemVariantRepository $variants,
    ) {}

    #[Override]
    public function find(int $itemVariantId): ?CatalogueEntry
    {
        $variant = $this->variants->findCurrent($itemVariantId);
        if (null === $variant) {
            return null;
        }

        $item = $this->items->findCurrent($variant->itemId);

        return null === $item ? null : new CatalogueEntry($item, $variant);
    }
}
