<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Cart;

use Contenir\Commerce\Mezzio\Exception\InvalidArgumentException;

use function get_debug_type;
use function is_array;
use function is_int;
use function is_string;
use function sprintf;

/**
 * The cart's settings, from the "contenir_commerce_mezzio.cart" config key.
 *
 * @api
 */
final readonly class CartOptions
{
    public const string DEFAULT_TEMPLATE = 'contenir-commerce::cart';

    public const int DEFAULT_MAX_QUANTITY = 99;

    /**
     * @param non-empty-string $template    The template the cart is rendered with.
     * @param non-empty-string $sessionKey  The session key the cart is kept under.
     * @param int              $maxQuantity The most units of one variant a cart may hold.
     *
     * @throws InvalidArgumentException When the maximum is below 1.
     */
    public function __construct(
        public string $template = self::DEFAULT_TEMPLATE,
        public string $sessionKey = SessionCart::DEFAULT_KEY,
        public int $maxQuantity = self::DEFAULT_MAX_QUANTITY,
    ) {
        if ($maxQuantity < 1) {
            throw new InvalidArgumentException(sprintf(
                'The most units in a cart line must be at least 1, got %d',
                $maxQuantity,
            ));
        }
    }

    /**
     * @param array<mixed> $config The application config.
     *
     * @throws InvalidArgumentException When a setting is of the wrong type or out of range.
     *
     * @mago-expect analysis:mixed-assignment The config is untyped; each setting is checked here.
     */
    public static function fromConfig(array $config): self
    {
        $package = $config['contenir_commerce_mezzio'] ?? [];
        $cart    = is_array($package) ? $package['cart'] ?? [] : [];
        if (! is_array($cart)) {
            throw new InvalidArgumentException('contenir_commerce_mezzio.cart must be an array');
        }

        return new self(
            self::string($cart, 'template', self::DEFAULT_TEMPLATE),
            self::string($cart, 'session_key', SessionCart::DEFAULT_KEY),
            self::integer($cart, 'max_quantity', self::DEFAULT_MAX_QUANTITY),
        );
    }

    /**
     * @param array<mixed> $cart
     *
     * @throws InvalidArgumentException When the setting is not an integer.
     *
     * @mago-expect analysis:mixed-assignment The config is untyped; the setting is checked here.
     */
    private static function integer(array $cart, string $key, int $default): int
    {
        $value = $cart[$key] ?? $default;

        return is_int($value) ? $value : throw self::wrongType($key, 'an integer', $value);
    }

    /**
     * @param array<mixed>     $cart
     * @param non-empty-string $default
     *
     * @return non-empty-string
     *
     * @throws InvalidArgumentException When the setting is not a string, or is empty.
     *
     * @mago-expect analysis:mixed-assignment The config is untyped; the setting is checked here.
     */
    private static function string(array $cart, string $key, string $default): string
    {
        $value = $cart[$key] ?? $default;

        return is_string($value) && '' !== $value ? $value : throw self::wrongType($key, 'a non-empty string', $value);
    }

    private static function wrongType(string $key, string $expected, mixed $value): InvalidArgumentException
    {
        return new InvalidArgumentException(sprintf(
            'contenir_commerce_mezzio.cart.%s must be %s, got %s',
            $key,
            $expected,
            get_debug_type($value),
        ));
    }
}
