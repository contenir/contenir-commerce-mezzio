<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Trait;

use Contenir\Commerce\Cart\Cart;
use Contenir\Commerce\Cart\CartCheckout;
use Contenir\Commerce\Mezzio\Email\QueuedOrderEmails;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Event\ListenerDispatcher;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Mail\RecordingTransport;
use Contenir\Commerce\Model\Entity\AbstractOrderEntity;
use Contenir\Commerce\Order\CustomerDetails;
use Contenir\Commerce\Order\DeliveryAddress;
use Contenir\Commerce\Order\DirectChargeService;
use Contenir\Commerce\Order\Email\OrderEmailQueue;
use Contenir\Commerce\Order\FulfilmentService;
use Contenir\Commerce\Payment\CardDetails;
use Contenir\Mail\Message;
use Contenir\Mail\Transport\TransportInterface;
use Laminas\ServiceManager\ServiceManager;
use PDO;
use Psr\EventDispatcher\EventDispatcherInterface;

use function array_map;

/**
 * The shop with contenir-commerce's OrderEmailQueue as its only listener, as the CMS has it: an order's events queue
 * its emails, and QueuedOrderEmails sends them from the same database through a transport that keeps what it is
 * given. Call setUpQueuedEmails() from setUp().
 */
trait QueuedEmailsTrait
{
    use CheckoutApplicationTrait;

    private ServiceManager $container;

    private RecordingTransport $transport;

    private function fulfilment(): FulfilmentService
    {
        $fulfilment = $this->container->get(FulfilmentService::class);

        return $fulfilment instanceof FulfilmentService ? $fulfilment : static::fail('The container has no fulfilment');
    }

    /**
     * Each email log entry as its order, message class and status.
     *
     * @return list<array{int, string, string}>
     */
    private function logged(): array
    {
        $statement = $this->pdo->query('SELECT order_id, message_class, status FROM email_log ORDER BY email_log_id');

        return array_map(
            static fn(array $row): array => [(int) $row[0], (string) $row[1], (string) $row[2]],
            false === $statement ? [] : $statement->fetchAll(PDO::FETCH_NUM),
        );
    }

    private function paidOrder(): AbstractOrderEntity
    {
        $checkout = $this->container->get(CartCheckout::class);
        $charges  = $this->container->get(DirectChargeService::class);
        if (! $checkout instanceof CartCheckout || ! $charges instanceof DirectChargeService) {
            static::fail('The container has no checkout');
        }

        $order = $checkout->createPendingOrder(
            Cart::empty()->add($this->insertVariant(
                price: 9_000,
                stock: 5,
            ), quantity: 1),
            new CustomerDetails('Sam Buyer', 'sam@example.com'),
            new DeliveryAddress('Sam Buyer', '1 Example Street', null, 'Exampleton', 'VIC', '3000', 'AU'),
        );
        $charges->chargeOrder($order, new CardDetails('S Buyer', '4111111111111111', 12, 2099, '123'), 'attempt');

        return $order;
    }

    private function queued(): QueuedOrderEmails
    {
        $emails = $this->container->get(QueuedOrderEmails::class);

        return $emails instanceof QueuedOrderEmails ? $emails : static::fail('The container has no queued emails');
    }

    /**
     * Each message sent as its recipient and subject.
     *
     * @return list<array{string, string}>
     */
    private function sent(): array
    {
        return array_map(
            static fn(Message $message): array => [
                (string) $message->getTo()->first()?->getEmail(),
                (string) $message->getSubject(),
            ],
            $this->transport->messages,
        );
    }

    private function setUpQueuedEmails(): void
    {
        $this->setUpApplication();
        $this->transport = new RecordingTransport();
        $this->container = $this->container(
            ['contenir_commerce_mezzio' => ['emails' => ['from' => 'orders@example.com']]],
            [
                TransportInterface::class       => $this->transport,
                EventDispatcherInterface::class => new ListenerDispatcher(function (object $event): void {
                    $queue = $this->container->get(OrderEmailQueue::class);
                    if ($queue instanceof OrderEmailQueue) {
                        $queue($event);
                    }
                }),
            ],
        );
    }
}
