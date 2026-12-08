<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Integration\Email;

use Contenir\Commerce\Mezzio\Tests\Trait\QueuedEmailsTrait;
use Contenir\Commerce\Money\Money;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function count;
use function str_contains;

/**
 * The emails an order's steps queue where the site's listeners don't run, sent later by QueuedOrderEmails as the
 * site's listener would have sent them, over a real container, the default templates and SQLite.
 */
#[Group('integration')]
final class QueuedOrderEmailsTest extends TestCase
{
    use QueuedEmailsTrait;

    #[Test]
    public function aCancelledOrderIsSentTheCancellation(): void
    {
        $order = $this->paidOrder();
        $this->fulfilment()->cancelOrder($order);
        $this->queued()->sendWaiting();

        static::assertSame([['sam@example.com', "Your order {$order->orderRef} has been cancelled"]], $this->sent());
    }

    #[Test]
    public function aDispatchedOrderIsSentTheDispatchedEmail(): void
    {
        $order = $this->paidOrder();
        $this->fulfilment()->markDispatched($order, 'Australia Post', 'AB 123');
        $report = $this->queued()->sendWaiting();

        static::assertSame(
            [[1, 0, 0], [['sam@example.com', "Your order {$order->orderRef} is on its way"]]],
            [[$report->sent, $report->failed, $report->missing], $this->sent()],
        );
    }

    #[Test]
    public function anEmailAnotherRunTookFirstIsNotSentAgain(): void
    {
        $this->fulfilment()->markDispatched($this->paidOrder());
        $second = $this->paidOrder();
        $this->fulfilment()->markDispatched($second);
        $this->pdo->exec(
            'CREATE TRIGGER another_run_took_it BEFORE UPDATE ON commerce_order_email_queue'
                . ' WHEN OLD.queued_email_id = 1 BEGIN SELECT RAISE(IGNORE); END',
        );
        $report = $this->queued()->sendWaiting();

        static::assertSame(
            [1, [['sam@example.com', "Your order {$second->orderRef} is on its way"]]],
            [$report->sent, $this->sent()],
        );
    }

    #[Test]
    public function anEmailForAnOrderNoLongerThereIsPassedOver(): void
    {
        $this->pdo->exec("INSERT INTO commerce_order_email_queue (order_id, email) VALUES (404, 'dispatched')");
        $report = $this->queued()->sendWaiting();

        static::assertSame([0, 0, 1, []], [$report->sent, $report->failed, $report->missing, $this->sent()]);
    }

    #[Test]
    public function anEmailIsSentOnce(): void
    {
        $this->fulfilment()->markDispatched($this->paidOrder());
        $this->queued()->sendWaiting();
        $again = $this->queued()->sendWaiting();

        static::assertSame([0, 1], [$again->sent, count($this->transport->messages)]);
    }

    #[Test]
    public function anEmailThatFailsIsLoggedAndNotTriedAgain(): void
    {
        $this->transport->fail = true;
        $order                 = $this->paidOrder();
        $this->fulfilment()->markDispatched($order);
        $first                 = $this->queued()->sendWaiting();
        $this->transport->fail = false;
        $again                 = $this->queued()->sendWaiting();

        static::assertSame(
            [1, 0, [[$order->getId(), 'order-dispatched', 'failed']]],
            [$first->failed, $again->failed + $again->sent, $this->logged()],
        );
    }

    #[Test]
    public function aPartialRefundIsSentWithItsAmount(): void
    {
        $order = $this->paidOrder();
        $this->fulfilment()->refundOrder($order, Money::fromCents(2_000));
        $this->queued()->sendWaiting();
        $html = $this->transport->messages[0]->toString();

        static::assertSame(
            [[['sam@example.com', "Refund for your order {$order->orderRef}"]], true, true],
            [$this->sent(), str_contains($html, '$20.00'), str_contains($html, 'in part')],
        );
    }

    #[Test]
    public function onlyAsManyAsAskedForAreSent(): void
    {
        $this->fulfilment()->markDispatched($this->paidOrder());
        $this->fulfilment()->markDispatched($this->paidOrder());
        $report = $this->queued()->sendWaiting(1);

        static::assertSame([1, 1], [$report->sent, count($this->transport->messages)]);
    }

    #[Test]
    public function stepsThatSendNoEmailQueueNone(): void
    {
        $this->fulfilment()->markProcessing($this->paidOrder());

        static::assertSame(0, $this->queued()->sendWaiting()->sent);
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpQueuedEmails();
    }
}
