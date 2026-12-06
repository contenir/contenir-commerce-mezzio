<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Cart;

use Contenir\Commerce\Item\ItemStatus;
use Contenir\Commerce\Mezzio\Cart\Cart;
use Contenir\Commerce\Mezzio\Cart\CartEditor;
use Contenir\Commerce\Mezzio\Cart\CartLine;
use Contenir\Commerce\Mezzio\Cart\CartProblem;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Catalogue\InMemoryCatalogue;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Factory\CatalogueFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class CartEditorTest extends TestCase
{
    /**
     * @return array<string, array{array<string, int|string>, list<CartLine>}>
     */
    public static function acceptedChanges(): array
    {
        return [
            'adding a new variant'         => [
                ['item_variant_id' => '11', 'quantity' => '1'],
                [new CartLine(7, 2), new CartLine(9, 1), new CartLine(11, 1)],
            ],
            'adding to a line'             => [
                ['item_variant_id' => '7', 'quantity' => '3'],
                [new CartLine(7, 5), new CartLine(9, 1)],
            ],
            'adding up to the stock'       => [
                ['item_variant_id' => '9', 'quantity' => '4'],
                [new CartLine(7, 2), new CartLine(9, 5)],
            ],
            'adding an untracked variant'  => [
                ['item_variant_id' => '13', 'quantity' => '10'],
                [new CartLine(7, 2), new CartLine(9, 1), new CartLine(13, 10)],
            ],
            'updating a line'              => [
                ['action' => 'update', 'item_variant_id' => '7', 'quantity' => '1'],
                [new CartLine(7, 1), new CartLine(9, 1)],
            ],
            'updating up to the most'      => [
                ['action' => 'update', 'item_variant_id' => '13', 'quantity' => '12'],
                [new CartLine(7, 2), new CartLine(9, 1), new CartLine(13, 12)],
            ],
            'updating a line to zero'      => [
                ['action' => 'update', 'item_variant_id' => '7', 'quantity' => '0'],
                [new CartLine(9, 1)],
            ],
            'updating a gone line to zero' => [
                ['action' => 'update', 'item_variant_id' => '404', 'quantity' => '0'],
                [new CartLine(7, 2), new CartLine(9, 1)],
            ],
            'removing a line'              => [['action' => 'remove', 'item_variant_id' => '9'], [new CartLine(7, 2)]],
            'removing a variant now gone'  => [
                ['action' => 'remove', 'item_variant_id' => '404'],
                [new CartLine(7, 2), new CartLine(9, 1)],
            ],
        ];
    }

    /**
     * @return array<string, array{array<string, int|string>|null, CartProblem}>
     */
    public static function refusedChanges(): array
    {
        return [
            'an unreadable change'           => [null, CartProblem::Invalid],
            'adding none'                    => [['item_variant_id' => '7', 'quantity' => '0'], CartProblem::Invalid],
            'adding a variant that is gone'  => [['item_variant_id' => '404'], CartProblem::Unavailable],
            'adding an unlisted item'        => [['item_variant_id' => '15'], CartProblem::Unavailable],
            'adding past the stock'          => [
                ['item_variant_id' => '9', 'quantity' => '5'],
                CartProblem::NotEnoughStock,
            ],
            'adding a sold-out variant'      => [['item_variant_id' => '17'], CartProblem::NotEnoughStock],
            'adding past the most'           => [['item_variant_id' => '13', 'quantity' => '13'], CartProblem::TooMany],
            'adding to a line past the most' => [['item_variant_id' => '7', 'quantity' => '11'], CartProblem::TooMany],
            'updating past the stock'        => [
                ['action' => 'update', 'item_variant_id' => '9', 'quantity' => '6'],
                CartProblem::NotEnoughStock,
            ],
            'updating past the most'         => [
                ['action' => 'update', 'item_variant_id' => '13', 'quantity' => '13'],
                CartProblem::TooMany,
            ],
            'updating an unlisted item'      => [
                ['action' => 'update', 'item_variant_id' => '15', 'quantity' => '1'],
                CartProblem::Unavailable,
            ],
        ];
    }

    private static function cart(Cart|CartProblem $result): Cart
    {
        return $result instanceof Cart ? $result : static::fail("The change was refused: {$result->value}");
    }

    /**
     * @return list<CartLine>
     */
    private static function lines(Cart|CartProblem $result): array
    {
        return self::cart($result)->lines();
    }

    #[Test]
    public function itAllowsNinetyNineUnitsOfALineByDefault(): void
    {
        $editor = new CartEditor(new InMemoryCatalogue(CatalogueFactory::entry(13, stock: null)));

        static::assertSame(
            [99, CartProblem::TooMany],
            [
                self::cart($editor->apply(Cart::empty(), ['item_variant_id' => '13', 'quantity' => '99']))
                    ->quantityOf(13),
                $editor->apply(Cart::empty(), ['item_variant_id' => '13', 'quantity' => '100']),
            ],
        );
    }

    /**
     * @param array<string, int|string> $body
     * @param list<CartLine>            $expected
     */
    #[Test]
    #[DataProvider('acceptedChanges')]
    public function itAppliesAChangeTheCatalogueAllows(array $body, array $expected): void
    {
        $cart = Cart::empty()->add(7, 2)->add(9, 1);

        static::assertEquals($expected, self::lines($this->editor()->apply($cart, $body)));
    }

    /**
     * @param array<string, int|string>|null $body
     */
    #[Test]
    #[DataProvider('refusedChanges')]
    public function itRefusesAChangeTheCatalogueDoesNotAllow(?array $body, CartProblem $expected): void
    {
        static::assertSame($expected, $this->editor()->apply(Cart::empty()->add(7, 2)->add(9, 1), $body));
    }

    private function editor(): CartEditor
    {
        return new CartEditor(
            new InMemoryCatalogue(
                CatalogueFactory::entry(7, stock: 20),
                CatalogueFactory::entry(9, stock: 5),
                CatalogueFactory::entry(11, stock: 1),
                CatalogueFactory::entry(13, stock: null),
                CatalogueFactory::entry(15, status: ItemStatus::Unlisted),
                CatalogueFactory::entry(17, stock: 0),
            ),
            maxQuantity: 12,
        );
    }
}
