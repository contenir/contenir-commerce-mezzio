<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Email;

use Contenir\Commerce\Model\Entity\AbstractOrderEntity;
use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Order\OrderStatus;

/**
 * The order emails, each sent through OrderMailer, which logs it and never throws: the confirmation and the shop's
 * notification of a paid order, the dispatched email, the refund email (headed as a cancellation for a cancelled
 * order), and the confirmation again on staff's request.
 *
 * @api
 */
final readonly class OrderEmails
{
    public function __construct(
        private OrderMailer $mailer,
        private OrderEmailOptions $options,
    ) {}

    /**
     * Sends the buyer the dispatched email, with the carrier, the tracking number and the carrier's tracking page,
     * as "trackingUrl", when the options know it.
     */
    public function dispatched(AbstractOrderEntity $order): bool
    {
        return $this->mailer->send(OrderEmail::Dispatched, $order, $order->customerEmail, [
            'trackingUrl' => $this->options->trackingUrl($order->carrier, $order->trackingNumber),
        ]);
    }

    /**
     * Sends the buyer their confirmation, and the shop its notification when the options give its address.
     */
    public function paid(AbstractOrderEntity $order): void
    {
        $this->mailer->send(OrderEmail::Confirmation, $order, $order->customerEmail);
        if (null !== $this->options->shop) {
            $this->mailer->send(OrderEmail::Notification, $order, $this->options->shop);
        }
    }

    /**
     * Sends the buyer the refund email, with the "amount" refunded and whether the refund is "full"; for a cancelled
     * order, the cancellation.
     */
    public function refunded(AbstractOrderEntity $order, Money $amount, bool $full): bool
    {
        return $this->mailer->send(
            OrderStatus::Cancelled === $order->status ? OrderEmail::Cancelled : OrderEmail::Refunded,
            $order,
            $order->customerEmail,
            ['amount' => $amount, 'full' => $full, 'cancelled' => OrderStatus::Cancelled === $order->status],
        );
    }

    /**
     * Sends the buyer their confirmation again, as staff ask.
     */
    public function resend(AbstractOrderEntity $order): bool
    {
        return $this->mailer->send(OrderEmail::Confirmation, $order, $order->customerEmail);
    }
}
