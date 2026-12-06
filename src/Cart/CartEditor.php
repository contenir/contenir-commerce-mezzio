<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Cart;

use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;

/**
 * Applies a change a buyer posts to their cart (see CartChange), after checking it against the stored variant:
 *
 * - "add" adds the quantity to the variant's line;
 * - "update" sets the line's quantity, and 0 removes it;
 * - "remove" removes the line.
 *
 * A quantity is accepted when the variant's item is listed, the variant has that many units in stock, and it is no
 * more than the most one line may hold.
 *
 * @api
 */
final readonly class CartEditor
{
    public function __construct(
        private CatalogueInterface $catalogue,
        private int $maxQuantity = CartOptions::DEFAULT_MAX_QUANTITY,
    ) {}

    /**
     * The changed cart, or why the change was refused.
     *
     * @param mixed $body The request's parsed body.
     *
     * @throws DbModelException
     */
    public function apply(Cart $cart, mixed $body): Cart|CartProblem
    {
        $change = CartChange::fromRequestBody($body);

        return match ($change?->action) {
            null               => CartProblem::Invalid,
            CartChange::ADD => $this->set(
                $cart,
                $change->itemVariantId,
                $cart->quantityOf($change->itemVariantId) + $change->quantity,
            ),
            CartChange::UPDATE => $this->set($cart, $change->itemVariantId, $change->quantity),
            CartChange::REMOVE => $cart->without($change->itemVariantId),
        };
    }

    /**
     * @throws DbModelException
     */
    private function set(Cart $cart, int $itemVariantId, int $quantity): Cart|CartProblem
    {
        if (0 === $quantity) {
            return $cart->without($itemVariantId);
        }

        if ($quantity > $this->maxQuantity) {
            return CartProblem::TooMany;
        }

        $entry = $this->catalogue->find($itemVariantId);
        if (null === $entry || ! $entry->item->isListed()) {
            return CartProblem::Unavailable;
        }

        return $entry->variant->hasStock($quantity)
            ? $cart->withQuantity($itemVariantId, $quantity)
            : CartProblem::NotEnoughStock;
    }
}
