<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\TestAsset\Factory;

use Contenir\Commerce\Item\ItemStatus;
use Contenir\Commerce\Mezzio\Cart\CatalogueEntry;
use Contenir\Commerce\Model\Entity\ItemEntity;
use Contenir\Commerce\Model\Entity\ItemVariantEntity;

/**
 * Builds catalogue entries for tests: a variant with the item it belongs to.
 */
final class CatalogueFactory
{
    /**
     * @mago-expect lint:excessive-parameter-list One parameter per column a test varies.
     */
    public static function entry(
        int $itemVariantId,
        ?string $title = 'Headland, Dawn',
        int $price = 185_000,
        ?int $stock = 5,
        ?string $label = null,
        ItemStatus $status = ItemStatus::Listed,
    ): CatalogueEntry {
        $item         = new ItemEntity();
        $item->itemId = $itemVariantId;
        $item->title  = $title;
        $item->status = $status;

        $variant                = new ItemVariantEntity();
        $variant->itemVariantId = $itemVariantId;
        $variant->itemId        = $itemVariantId;
        $variant->price         = $price;
        $variant->stock         = $stock;
        $variant->label         = $label;

        return new CatalogueEntry($item, $variant);
    }
}
