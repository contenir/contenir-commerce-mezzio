<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Cart;

use Contenir\Commerce\Mezzio\Cart\CartChange;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class CartChangeTest extends TestCase
{
    /**
     * @return array<string, array{mixed, array{string, int, int}}>
     */
    public static function changes(): array
    {
        return [
            'a form add'              => [
                ['action' => 'add', 'item_variant_id' => '7', 'quantity' => '2'],
                ['add', 7, 2],
            ],
            'an add by default'       => [['item_variant_id' => '7', 'quantity' => '3'], ['add', 7, 3]],
            'one unit by default'     => [['item_variant_id' => '7'], ['add', 7, 1]],
            'a JSON update'           => [
                ['action' => 'update', 'item_variant_id' => 7, 'quantity' => 4],
                ['update', 7, 4],
            ],
            'a JSON update to zero'   => [
                ['action' => 'update', 'item_variant_id' => 7, 'quantity' => 0],
                ['update', 7, 0],
            ],
            'an update to zero'       => [
                ['action' => 'update', 'item_variant_id' => '7', 'quantity' => '0'],
                ['update', 7, 0],
            ],
            'a removal'               => [['action' => 'remove', 'item_variant_id' => '7'], ['remove', 7, 1]],
            'a removal of zero units' => [
                ['action' => 'remove', 'item_variant_id' => '7', 'quantity' => '0'],
                ['remove', 7, 0],
            ],
            'nine digits'             => [
                ['item_variant_id' => '999999999', 'quantity' => 999_999_999],
                ['add', 999_999_999, 999_999_999],
            ],
            'leading zeros'           => [['item_variant_id' => '007', 'quantity' => '01'], ['add', 7, 1]],
        ];
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function invalidChanges(): array
    {
        return [
            'no body'                     => [null],
            'an object body'              => [(object) ['item_variant_id' => '7']],
            'no variant'                  => [['quantity' => '1']],
            'variant zero'                => [['item_variant_id' => '0']],
            'a negative variant'          => [['item_variant_id' => -7]],
            'a negative string'           => [['item_variant_id' => '-7']],
            'a fractional quantity'       => [['item_variant_id' => '7', 'quantity' => '1.5']],
            'a float quantity'            => [['item_variant_id' => '7', 'quantity' => 1.0]],
            'an empty quantity'           => [['item_variant_id' => '7', 'quantity' => '']],
            'ten digits'                  => [['item_variant_id' => '7', 'quantity' => '1000000000']],
            'a too large integer'         => [['item_variant_id' => '7', 'quantity' => 1_000_000_000]],
            'a trailing newline'          => [['item_variant_id' => "7\n"]],
            'digits after text'           => [['item_variant_id' => 'x7']],
            'text after digits'           => [['item_variant_id' => '7x']],
            'adding none'                 => [['action' => 'add', 'item_variant_id' => '7', 'quantity' => '0']],
            'an unknown action'           => [['action' => 'empty', 'item_variant_id' => '7']],
            'an action of the wrong type' => [['action' => 1, 'item_variant_id' => '7']],
        ];
    }

    /**
     * @param array{string, int, int} $expected
     */
    #[Test]
    #[DataProvider('changes')]
    public function itReadsTheChangeARequestAsksFor(mixed $body, array $expected): void
    {
        $change = CartChange::fromRequestBody($body);

        static::assertSame($expected, [$change?->action, $change?->itemVariantId, $change?->quantity]);
    }

    #[Test]
    #[DataProvider('invalidChanges')]
    public function itRefusesAChangeItCannotRead(mixed $body): void
    {
        static::assertNull(CartChange::fromRequestBody($body));
    }
}
