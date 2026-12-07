<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Cart;

use Contenir\Commerce\Cart\CartLineProblem;

/**
 * Why a change to the cart was refused: a request the page cannot read, or one of contenir-commerce's
 * CartLineProblem cases. The cart is shown again with the problem, and is left as it was.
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
     * CartLineProblem::Unavailable.
     */
    case Unavailable = 'unavailable';

    /**
     * CartLineProblem::NotEnoughStock.
     */
    case NotEnoughStock = 'not_enough_stock';

    /**
     * CartLineProblem::TooMany.
     */
    case TooMany = 'too_many';

    public static function fromLineProblem(CartLineProblem $problem): self
    {
        return match ($problem) {
            CartLineProblem::Unavailable    => self::Unavailable,
            CartLineProblem::NotEnoughStock => self::NotEnoughStock,
            CartLineProblem::TooMany        => self::TooMany,
        };
    }

    /**
     * A sentence for the buyer, which the default template shows: contenir-commerce's for a refused line.
     */
    public function message(): string
    {
        return match ($this) {
            self::Invalid => 'That change to your cart could not be made.',
            self::Unavailable => CartLineProblem::Unavailable->message(),
            self::NotEnoughStock => CartLineProblem::NotEnoughStock->message(),
            self::TooMany => CartLineProblem::TooMany->message(),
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
