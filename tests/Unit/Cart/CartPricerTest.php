<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Cart;

use Contenir\Commerce\Exception\OverflowException;
use Contenir\Commerce\Item\ItemStatus;
use Contenir\Commerce\Mezzio\Cart\Cart;
use Contenir\Commerce\Mezzio\Cart\CartPricer;
use Contenir\Commerce\Mezzio\Cart\PricedLine;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Catalogue\InMemoryCatalogue;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Factory\CatalogueFactory;
use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Order\PurchaseItem;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_map;

use const PHP_INT_MAX;

#[Group('unit')]
final class CartPricerTest extends TestCase
{
    #[Test]
    public function aCartThatCanAllBeBoughtHasNothingUnavailable(): void
    {
        $priced = $this->pricer()->price(Cart::empty()->add(7, 1)->add(9, 1));

        static::assertSame([false, false], [$priced->hasUnavailable(), $priced->isEmpty()]);
    }

    #[Test]
    public function aCartWithNothingGoneIsKeptAsItIs(): void
    {
        $cart = Cart::empty()->add(7, 1);

        static::assertSame($cart, $this->pricer()->price($cart)->cart);
    }

    #[Test]
    public function aLineIsUnavailableWhenItsItemIsUnlistedOrItsStockIsShort(): void
    {
        $priced = $this->pricer()->price(Cart::empty()->add(11, 1)->add(13, 3)->add(9, 1));

        static::assertSame(
            [[false, false, true], [9]],
            [
                array_map(static fn(PricedLine $line): bool => $line->available, $priced->lines),
                array_map(static fn(PricedLine $line): int => $line->itemVariantId, $priced->availableLines()),
            ],
        );
    }

    #[Test]
    public function anEmptyCartPricesToNothing(): void
    {
        $priced = $this->pricer()->price(Cart::empty());

        static::assertSame([true, [], 0, false], [
            $priced->isEmpty(),
            $priced->lines,
            $priced->subtotal->amount,
            $priced->hasUnavailable(),
        ]);
    }

    #[Test]
    public function anItemWithoutATitleGivesAnEmptyOne(): void
    {
        $pricer = new CartPricer(new InMemoryCatalogue(CatalogueFactory::entry(7, title: null)));

        static::assertSame('', $pricer->price(Cart::empty()->add(7, 1))->lines[0]->getTitle());
    }

    #[Test]
    public function aSubtotalPastTheIntegerRangeIsRefused(): void
    {
        $pricer = new CartPricer(new InMemoryCatalogue(
            CatalogueFactory::entry(7, price: PHP_INT_MAX, stock: null),
            CatalogueFactory::entry(9, price: 1, stock: null),
        ));

        $this->expectException(OverflowException::class);

        $pricer->price(Cart::empty()->add(7, 1)->add(9, 1));
    }

    #[Test]
    public function itPricesEachLineFromItsStoredVariant(): void
    {
        $priced = $this->pricer()->price(Cart::empty()->add(7, 2)->add(9, 1));

        static::assertSame(
            [
                [7, 'Headland, Dawn', 'A3', 2, 4_500,   9_000,   true],
                [9, 'Untitled',       null, 1, 185_000, 185_000, true],
            ],
            array_map(
                static fn(PricedLine $line): array => [
                    $line->itemVariantId,
                    $line->getTitle(),
                    $line->getLabel(),
                    $line->quantity,
                    $line->getUnitPrice()->amount,
                    $line->total->amount,
                    $line->available,
                ],
                $priced->lines,
            ),
        );
    }

    #[Test]
    public function linesWhoseVariantOrItemIsGoneAreLeftOutOfTheCart(): void
    {
        $cart   = Cart::empty()->add(404, 1)->add(7, 1)->add(405, 2);
        $priced = $this->pricer()->price($cart);

        static::assertEquals(
            [Cart::empty()->add(7, 1), [7], 4_500],
            [
                $priced->cart,
                array_map(static fn(PricedLine $line): int => $line->itemVariantId, $priced->lines),
                $priced->subtotal->amount,
            ],
        );
    }

    #[Test]
    public function theLinesThatCanBeBoughtBecomeOrderLines(): void
    {
        $priced = $this->pricer()->price(Cart::empty()->add(7, 2)->add(11, 1)->add(9, 1));

        static::assertEquals(
            [
                new PurchaseItem(7, 'Headland, Dawn', Money::fromCents(4_500), 2, 'A3'),
                new PurchaseItem(9, 'Untitled', Money::fromCents(185_000), 1),
            ],
            $priced->purchaseItems(),
        );
    }

    #[Test]
    public function theSubtotalAddsTheLinesThatCanBeBought(): void
    {
        $priced = $this->pricer()->price(Cart::empty()->add(7, 2)->add(9, 1)->add(11, 1)->add(13, 1));

        static::assertSame([195_000, true], [$priced->subtotal->amount, $priced->hasUnavailable()]);
    }

    private function pricer(): CartPricer
    {
        return new CartPricer(new InMemoryCatalogue(
            CatalogueFactory::entry(7, price: 4_500, stock: 10, label: 'A3'),
            CatalogueFactory::entry(9, title: 'Untitled', stock: 1),
            CatalogueFactory::entry(11, status: ItemStatus::Unlisted),
            CatalogueFactory::entry(13, price: 1_000, stock: 2),
        ));
    }
}
