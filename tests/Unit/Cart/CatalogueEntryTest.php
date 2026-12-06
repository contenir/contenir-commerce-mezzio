<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Cart;

use Contenir\Commerce\Item\ItemStatus;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Factory\CatalogueFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class CatalogueEntryTest extends TestCase
{
    /**
     * @return array<string, array{ItemStatus, int|null, int, bool}>
     */
    public static function sales(): array
    {
        return [
            'in stock'            => [ItemStatus::Listed, 3, 3, true],
            'short of stock'      => [ItemStatus::Listed, 3, 4, false],
            'untracked stock'     => [ItemStatus::Listed, null, 50, true],
            'an unlisted item'    => [ItemStatus::Unlisted, 3, 1, false],
            'unlisted, untracked' => [ItemStatus::Unlisted, null, 1, false],
        ];
    }

    #[Test]
    #[DataProvider('sales')]
    public function itSellsAQuantityOfAListedItemTheVariantHasInStock(
        ItemStatus $status,
        ?int $stock,
        int $quantity,
        bool $expected,
    ): void {
        static::assertSame($expected, CatalogueFactory::entry(7, stock: $stock, status: $status)->canSell($quantity));
    }
}
