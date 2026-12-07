<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Checkout;

use Mezzio\Session\SessionInterface;
use Random\RandomException;

use function bin2hex;
use function is_array;
use function is_string;
use function random_bytes;

/**
 * Keeps the buyer's attempts to pay in their session, under one key: the attempt token of the payment form on show,
 * and, once an order is paid, that attempt and the order's reference, for the thank-you page.
 *
 * An attempt token identifies one attempt to pay, as contenir-commerce's DirectChargeService expects: the payment
 * form carries it, a form submitted twice carries the same one, and a new one is issued once an attempt has ended.
 *
 * @api
 */
final readonly class SessionPayment
{
    public const string DEFAULT_KEY = 'contenir_commerce_payment';

    /**
     * @param non-empty-string $key
     */
    public function __construct(
        private string $key = self::DEFAULT_KEY,
    ) {}

    /**
     * The attempt token of the payment form, issued when there is none.
     *
     * @return non-empty-string
     *
     * @throws RandomException When no random bytes can be had.
     */
    public function attempt(SessionInterface $session): string
    {
        $attempt = $this->string($session, 'attempt');
        if (null === $attempt) {
            $attempt = bin2hex(random_bytes(16));
            $session->set($this->key, [...$this->stored($session), 'attempt' => $attempt]);
        }

        return $attempt;
    }

    /**
     * Records the order the attempt paid for, and ends the attempt.
     */
    public function complete(SessionInterface $session, string $attempt, string $orderRef): void
    {
        $session->set($this->key, ['completed' => $attempt, 'order' => $orderRef]);
    }

    /**
     * The attempt token whose payment completed last, or null.
     *
     * @return non-empty-string|null
     */
    public function completedAttempt(SessionInterface $session): ?string
    {
        return $this->string($session, 'completed');
    }

    /**
     * Ends the attempt on show, so that the next payment form carries a new token.
     */
    public function end(SessionInterface $session): void
    {
        $stored = $this->stored($session);
        unset($stored['attempt']);
        $session->set($this->key, $stored);
    }

    /**
     * The reference of the order the buyer paid for last, or null.
     *
     * @return non-empty-string|null
     */
    public function paidOrderRef(SessionInterface $session): ?string
    {
        return $this->string($session, 'order');
    }

    /**
     * @return array<array-key, mixed>
     *
     * @mago-expect analysis:mixed-assignment The session holds whatever was put in it; its type is checked here.
     */
    private function stored(SessionInterface $session): array
    {
        $stored = $session->get($this->key);

        return is_array($stored) ? $stored : [];
    }

    /**
     * @return non-empty-string|null
     *
     * @mago-expect analysis:mixed-assignment The session holds whatever was put in it; the value is checked here.
     */
    private function string(SessionInterface $session, string $name): ?string
    {
        $value = $this->stored($session)[$name] ?? null;

        return is_string($value) && '' !== $value ? $value : null;
    }
}
