<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Email;

use Contenir\Commerce\Model\Entity\AbstractOrderEntity;
use Contenir\Commerce\Model\Repository\EmailLogRepository;
use Contenir\Db\Model\EntityManager;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Throwable;

/**
 * Records each order email in contenir-commerce's email log: sent, or failed with the reason. A log that cannot be
 * written is reported to the PSR-3 logger, and never thrown, so that the buyer never sees an error for an email.
 *
 * @api
 */
final readonly class EmailLog
{
    public const string SENT = 'sent';

    public const string FAILED = 'failed';

    public function __construct(
        private EntityManager $em,
        private EmailLogRepository $entries,
        private ClockInterface $clock,
        private LoggerInterface $logger = new NullLogger(),
    ) {}

    /**
     * @param Throwable|null $failure Why the email was not sent; null when it was.
     */
    public function record(
        AbstractOrderEntity $order,
        string $recipient,
        string $subject,
        OrderEmail $email,
        ?Throwable $failure = null,
    ): void {
        try {
            $entry               = $this->entries->newEntity();
            $entry->orderId      = $order->orderId;
            $entry->recipient    = $recipient;
            $entry->subject      = $subject;
            $entry->messageClass = $email->value;
            $entry->status       = null === $failure ? self::SENT : self::FAILED;
            $entry->error        = $failure?->getMessage();
            $entry->created      = $this->clock->now();
            $this->em->save($entry);
        } catch (Throwable $e) {
            $this->logger->error('The {email} email about order {orderRef} could not be logged as {status}', [
                'email'     => $email->value,
                'orderRef'  => $order->orderRef,
                'status'    => null === $failure ? self::SENT : self::FAILED,
                'exception' => $e,
            ]);
        }
    }
}
