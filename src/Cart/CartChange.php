<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Cart;

use Contenir\Commerce\Cart\Cart;
use Contenir\Commerce\Cart\CartEditor;
use Contenir\Commerce\Exception\CartLineRejectedException;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;

use function in_array;
use function is_array;
use function is_int;
use function is_string;
use function preg_match;

/**
 * A change a buyer posts to their cart: "item_variant_id", "quantity" (1 when left out) and "action", one of "add"
 * (the default), "update" and "remove".
 *
 * @api
 */
final readonly class CartChange
{
    public const string ADD = 'add';

    public const string UPDATE = 'update';

    public const string REMOVE = 'remove';

    private const int LARGEST_NUMBER = 999_999_999;

    /**
     * @param self::ADD|self::UPDATE|self::REMOVE $action
     */
    private function __construct(
        public string $action,
        public int $itemVariantId,
        public int $quantity,
    ) {}

    /**
     * The change a request's parsed body asks for, or null when it names no variant, gives a quantity that is not a
     * whole number, adds none, or asks for another action.
     *
     * @mago-expect analysis:mixed-assignment The body is untyped; the action is checked against the three here.
     */
    public static function fromRequestBody(mixed $body): ?self
    {
        if (! is_array($body)) {
            return null;
        }

        $action        = $body['action'] ?? self::ADD;
        $itemVariantId = self::number($body['item_variant_id'] ?? null);
        $quantity      = self::number($body['quantity'] ?? 1);
        if (
            ! in_array($action, [self::ADD, self::UPDATE, self::REMOVE], strict: true)
            || null === $itemVariantId
            || 0 === $itemVariantId
            || null === $quantity
            || (
                self::ADD === $action
                && 0 === $quantity
            )
        ) {
            return null;
        }

        return new self($action, $itemVariantId, $quantity);
    }

    /**
     * A whole number of at most nine digits, from a form field or a JSON body; null for anything else.
     */
    private static function number(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 0 && $value <= self::LARGEST_NUMBER ? $value : null;
        }

        return is_string($value) && 1 === preg_match('/^\d{1,9}$/D', $value) ? (int) $value : null;
    }

    /**
     * The cart with the change made through contenir-commerce's CartEditor, which checks it against the stored
     * variant. Removing a line is never refused.
     *
     * @throws CartLineRejectedException When the line's new quantity cannot be bought.
     * @throws DbModelException
     */
    public function applyTo(Cart $cart, CartEditor $editor): Cart
    {
        return match ($this->action) {
            self::ADD => $editor->add($cart, $this->itemVariantId, $this->quantity),
            self::UPDATE => $editor->update($cart, $this->itemVariantId, $this->quantity),
            self::REMOVE => $cart->without($this->itemVariantId),
        };
    }
}
