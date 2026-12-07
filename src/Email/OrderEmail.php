<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Email;

/**
 * The emails the shop sends about an order. Its value is recorded in the email log as the message class.
 *
 * @api
 */
enum OrderEmail: string
{
    /**
     * To the buyer, once their payment has completed.
     */
    case Confirmation = 'order-confirmation';

    /**
     * To the shop, once a buyer's payment has completed.
     */
    case Notification = 'order-notification';

    /**
     * To the buyer, once their order has been handed to the carrier.
     */
    case Dispatched = 'order-dispatched';

    /**
     * To the buyer, once a refund has been recorded against their order.
     */
    case Refunded = 'order-refunded';

    /**
     * To the buyer, once their paid order has been cancelled and refunded.
     */
    case Cancelled = 'order-cancelled';

    /**
     * The subject, with "{orderRef}" standing for the order's reference.
     */
    public function defaultSubject(): string
    {
        return match ($this) {
            self::Confirmation => 'Order confirmation {orderRef}',
            self::Notification => 'New order {orderRef}',
            self::Dispatched => 'Your order {orderRef} is on its way',
            self::Refunded => 'Refund for your order {orderRef}',
            self::Cancelled => 'Your order {orderRef} has been cancelled',
        };
    }

    /**
     * The template the email's body is rendered with. A cancelled order is told so by the refund email.
     *
     * @return non-empty-string
     */
    public function defaultTemplate(): string
    {
        return match ($this) {
            self::Cancelled, self::Refunded => 'contenir-commerce::email/order-refunded',
            default => "contenir-commerce::email/{$this->value}",
        };
    }
}
