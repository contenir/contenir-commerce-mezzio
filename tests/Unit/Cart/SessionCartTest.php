<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Cart;

use Contenir\Commerce\Mezzio\Cart\Cart;
use Contenir\Commerce\Mezzio\Cart\CartLine;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Mezzio\Session\Session;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class SessionCartTest extends TestCase
{
    /**
     * @return array<string, array{mixed, list<CartLine>}>
     */
    public static function storedCarts(): array
    {
        return [
            'nothing'                  => [null, []],
            'not a list'               => ['7:2', []],
            'an entry that is no pair' => [[7, ['variant' => 9, 'quantity' => 1]], [new CartLine(9, 1)]],
            'a missing quantity'       => [[['variant' => 7], ['variant' => 9, 'quantity' => 1]], [new CartLine(9, 1)]],
            'a missing variant'        => [
                [['quantity' => 2], ['variant' => 9, 'quantity' => 1]],
                [new CartLine(9, 1)],
            ],
            'a string variant'         => [[['variant' => '7', 'quantity' => 2]], []],
            'a string quantity'        => [[['variant' => 7, 'quantity' => '2']], []],
            'variant zero'             => [[['variant' => 0, 'quantity' => 2]], []],
            'quantity zero'            => [[['variant' => 7, 'quantity' => 0]], []],
            'a later quantity of zero' => [
                [['variant' => 7, 'quantity' => 2], ['variant' => 7, 'quantity' => 0]],
                [new CartLine(7, 2)],
            ],
            'the smallest valid line'  => [[['variant' => 1, 'quantity' => 1]], [new CartLine(1, 1)]],
            'a variant twice'          => [
                [['variant' => 7, 'quantity' => 2], ['variant' => 7, 'quantity' => 3]],
                [new CartLine(7, 3)],
            ],
        ];
    }

    #[Test]
    public function anEmptyCartIsNotKept(): void
    {
        $session = new Session(['basket' => [['variant' => 7, 'quantity' => 2]], 'other' => 1]);
        (new SessionCart('basket'))->write($session, Cart::empty());

        static::assertSame(['other' => 1], $session->toArray());
    }

    #[Test]
    public function aSessionWithoutACartReadsAsAnEmptyCart(): void
    {
        static::assertTrue(
            (new SessionCart())->read(new Session(['basket' => [['variant' => 7, 'quantity' => 2]]]))
                ->isEmpty(),
        );
    }

    #[Test]
    public function itKeepsTheCartAsVariantAndQuantityPairsUnderTheDefaultKey(): void
    {
        $session = new Session([]);
        (new SessionCart())->write($session, Cart::empty()->add(7, 2)->add(9, 1));

        static::assertSame(
            ['contenir_commerce_cart' => [['variant' => 7, 'quantity' => 2], ['variant' => 9, 'quantity' => 1]]],
            $session->toArray(),
        );
    }

    #[Test]
    public function itReadsBackTheCartItKept(): void
    {
        $session = new Session([]);
        $carts   = new SessionCart('basket');
        $carts->write($session, Cart::empty()->add(7, 2)->add(9, 1));

        static::assertEquals([new CartLine(7, 2), new CartLine(9, 1)], $carts->read($session)->lines());
    }

    /**
     * @param list<CartLine> $expected
     */
    #[Test]
    #[DataProvider('storedCarts')]
    public function itReadsWhatIsLeftOfACartThatWasTamperedWith(mixed $stored, array $expected): void
    {
        $session = new Session(['contenir_commerce_cart' => $stored]);

        static::assertEquals(
            $expected,
            (new SessionCart())->read($session)
                ->lines(),
        );
    }
}
