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
     * @return array<string, array{array<mixed>, array{string, string}}>
     */
    public static function configs(): array
    {
        $defaults = ['contenir-commerce::cart', 'contenir_commerce_cart'];

        return [
            'no config'                         => [[], $defaults],
            'no cart settings'                  => [['contenir_commerce_mezzio' => []], $defaults],
            'a package setting of another type' => [['contenir_commerce_mezzio' => 'yes'], $defaults],
            'every setting'                     => [
                ['contenir_commerce_mezzio' => ['cart' => ['template' => 'app::basket', 'session_key' => 'basket']]],
                ['app::basket', 'basket'],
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
        ];
    }

    /**
     * @param array<mixed>           $config
     * @param array{string, string} $expected
     */
    #[Test]
    #[DataProvider('configs')]
    public function itReadsTheCartSettingsOrTheirDefaults(array $config, array $expected): void
    {
        $options = CartOptions::fromConfig($config);

        static::assertSame($expected, [$options->template, $options->sessionKey]);
    }

    #[Test]
    #[DataProvider('invalidSettings')]
    public function itRefusesASettingOfTheWrongType(mixed $cart, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        CartOptions::fromConfig(['contenir_commerce_mezzio' => ['cart' => $cart]]);
    }
}
