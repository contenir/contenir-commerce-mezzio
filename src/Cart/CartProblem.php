<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Cart;

/**
 * Why a change to the cart was refused. The cart is shown again with the problem, and is left as it was.
 *
 * @api
 */
enum CartProblem: string
{
    /**
     * The request did not say which variant, how many, or what to do.
     */
    case Invalid = 'invalid';

    /**
     * The variant or its item is gone, or the item is not listed for sale.
     */
    case Unavailable = 'unavailable';

    /**
     * The variant has fewer units left than the quantity asked for.
     */
    case NotEnoughStock = 'not_enough_stock';

    /**
     * The quantity is more than one line may hold.
     */
    case TooMany = 'too_many';

    /**
     * A sentence for the buyer, which the default template shows.
     */
    public function message(): string
    {
        return match ($this) {
            self::Invalid => 'That change to your cart could not be made.',
            self::Unavailable => 'Sorry, that is no longer available.',
            self::NotEnoughStock => 'Sorry, there are not that many left.',
            self::TooMany => 'That is more than can be ordered at once.',
        };
    }

    /**
     * The response status the cart is shown with.
     */
    public function status(): int
    {
        return self::Invalid === $this ? 400 : 422;
    }
}
