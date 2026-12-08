<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Email;

use Contenir\Commerce\Model\Entity\QueuedOrderEmailEntity;
use Contenir\Commerce\Model\Repository\OrderRepository;
use Contenir\Commerce\Model\Repository\QueuedOrderEmailRepository;
use Contenir\Commerce\Order\Email\QueuedEmailKind;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Psr\Clock\ClockInterface;

/**
 * Sends the order emails queued in contenir-commerce's commerce_order_email_queue where the site's own listeners
 * don't run, such as in the CMS, through OrderEmails, as the site would have sent them: the dispatched email, and the
 * refund email with the amount and whether it was in full (headed as a cancellation for a cancelled order).
 *
 * Each email is taken before it is sent, so it is never sent twice, even by two runs at once; one that fails is in the
 * email log as failed, with the reason, and is not tried again. An email about an order that is no longer there is
 * taken and passed over.
 *
 * @api
 */
final readonly class QueuedOrderEmails
{
    public const int DEFAULT_LIMIT = 50;

    public function __construct(
        private QueuedOrderEmailRepository $queue,
        private OrderRepository $orders,
        private OrderEmails $emails,
        private ClockInterface $clock,
    ) {}

    /**
     * Sends at most $limit of the emails waiting, oldest first.
     *
     * @throws DbModelException When the queue or an order cannot be read.
     */
    public function sendWaiting(int $limit = self::DEFAULT_LIMIT): QueuedEmailsSent
    {
        $report = new QueuedEmailsSent();
        foreach ($this->queue->findWaiting($limit) as $email) {
            if (! $this->queue->claim($email, $this->clock->now())) {
                continue;
            }

            $report = $report->add($this->send($email));
        }

        return $report;
    }

    /**
     * Whether the email went out, or null when its order is no longer there.
     *
     * @throws DbModelException
     */
    private function send(QueuedOrderEmailEntity $email): ?bool
    {
        $order = $this->orders->find($email->orderId);
        if (null === $order) {
            return null;
        }

        return match ($email->email) {
            QueuedEmailKind::Dispatched => $this->emails->dispatched($order),
            QueuedEmailKind::Refunded => $this->emails->refunded($order, $email->getRefundAmount(), $email->refundFull),
        };
    }
}
