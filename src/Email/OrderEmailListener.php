<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Email;

use Contenir\Commerce\Order\Event\OrderStatusChanged;
use Contenir\Commerce\Order\Event\RefundRecorded;
use Contenir\Commerce\Order\OrderStatus;

/**
 * A PSR-14 listener for contenir-commerce's order events, which sends the order emails (see OrderEmails): the
 * confirmation and the shop's notification when an order is paid, the dispatched email when it is dispatched, and
 * the refund email for each refund recorded (the cancellation, when cancelling refunded it). Refund emails are sent
 * from RefundRecorded only, so a refund that also moves the order sends one. It never throws.
 *
 * Register it with the site's listener provider for both OrderStatusChanged and RefundRecorded.
 *
 * @api
 */
final readonly class OrderEmailListener
{
    public function __construct(
        private OrderEmails $emails,
    ) {}

    private function statusChanged(OrderStatusChanged $event): void
    {
        match ($event->to) {
            OrderStatus::Paid       => $this->emails->paid($event->order),
            OrderStatus::Dispatched => $this->emails->dispatched($event->order),
            default                 => null,
        };
    }

    public function __invoke(object $event): void
    {
        match (true) {
            $event instanceof RefundRecorded => $this->emails->refunded($event->order, $event->amount, $event->full),
            $event instanceof OrderStatusChanged => $this->statusChanged($event),
            default => null,
        };
    }
}
