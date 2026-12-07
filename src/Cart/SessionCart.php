<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Cart;

use Contenir\Commerce\Cart\Cart;
use Mezzio\Session\SessionInterface;

use function is_array;
use function is_int;

/**
 * Keeps contenir-commerce's Cart in the buyer's session, under one key, as a list of variant id and quantity pairs, which survive a
 * session serialised as JSON as well as PHP's own. An empty cart is not kept at all.
 *
 * @api
 */
final readonly class SessionCart
{
    public const string DEFAULT_KEY = 'contenir_commerce_cart';

    /**
     * @param non-empty-string $key
     */
    public function __construct(
        private string $key = self::DEFAULT_KEY,
    ) {}

    /**
     * The cart in the session. An entry that is not a positive variant id with a positive quantity is dropped, so a
     * cart tampered with or kept by another version reads as what is left of it.
     *
     * @mago-expect analysis:mixed-assignment The session holds whatever was put in it; each entry is checked here.
     */
    public function read(SessionInterface $session): Cart
    {
        $cart   = Cart::empty();
        $stored = $session->get($this->key);
        foreach (is_array($stored) ? $stored : [] as $entry) {
            $itemVariantId = is_array($entry) ? $entry['variant'] ?? null : null;
            $quantity      = is_array($entry) ? $entry['quantity'] ?? null : null;
            if (is_int($itemVariantId) && is_int($quantity) && $itemVariantId > 0 && $quantity > 0) {
                $cart = $cart->withQuantity($itemVariantId, $quantity);
            }
        }

        return $cart;
    }

    public function write(SessionInterface $session, Cart $cart): void
    {
        if ($cart->isEmpty()) {
            $session->unset($this->key);

            return;
        }

        $stored = [];
        foreach ($cart->lines() as $line) {
            $stored[] = ['variant' => $line->itemVariantId, 'quantity' => $line->quantity];
        }

        $session->set($this->key, $stored);
    }
}
