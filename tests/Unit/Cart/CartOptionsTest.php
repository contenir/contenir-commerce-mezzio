<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Cart;

use Contenir\Commerce\Mezzio\Cart\CartOptions;
use Contenir\Commerce\Mezzio\Exception\InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class CartOptionsTest extends TestCase
{
    /**
     * @return array<string, array{array<mixed>, array{string, string, int}}>
     */
    public static function configs(): array
    {
        $defaults = ['contenir-commerce::cart', 'contenir_commerce_cart', 99];

        return [
            'no config'                         => [[], $defaults],
            'no cart settings'                  => [['contenir_commerce_mezzio' => []], $defaults],
            'a package setting of another type' => [['contenir_commerce_mezzio' => 'yes'], $defaults],
            'every setting'                     => [
                [
                    'contenir_commerce_mezzio' => ['cart' => [
                        'template'     => 'app::basket',
                        'session_key'  => 'basket',
                        'max_quantity' => 1,
                    ]],
                ],
                ['app::basket', 'basket', 1],
            ],
        ];
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function invalidSettings(): array
    {
        return [
            'cart settings that are not an array' => ['yes', 'contenir_commerce_mezzio.cart must be an array'],
            'a template that is not a string'     => [
                ['template' => 3],
                'contenir_commerce_mezzio.cart.template must be a non-empty string, got int',
            ],
            'an empty session key'                => [
                ['session_key' => ''],
                'contenir_commerce_mezzio.cart.session_key must be a non-empty string, got string',
            ],
            'a maximum that is not an integer'    => [
                ['max_quantity' => '10'],
                'contenir_commerce_mezzio.cart.max_quantity must be an integer, got string',
            ],
            'a maximum of zero'                   => [
                ['max_quantity' => 0],
                'The most units in a cart line must be at least 1, got 0',
            ],
        ];
    }

    /**
     * @param array<mixed>        $config
     * @param array{string, string, int} $expected
     */
    #[Test]
    #[DataProvider('configs')]
    public function itReadsTheCartSettingsOrTheirDefaults(array $config, array $expected): void
    {
        $options = CartOptions::fromConfig($config);

        static::assertSame($expected, [$options->template, $options->sessionKey, $options->maxQuantity]);
    }

    /**
     * @param array<mixed> $cart
     */
    #[Test]
    #[DataProvider('invalidSettings')]
    public function itRefusesASettingOfTheWrongTypeOrOutOfRange(mixed $cart, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        CartOptions::fromConfig(['contenir_commerce_mezzio' => ['cart' => $cart]]);
    }
}
