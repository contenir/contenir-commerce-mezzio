<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Integration\Email;

use Contenir\Commerce\Cart\Cart;
use Contenir\Commerce\Cart\CartCheckout;
use Contenir\Commerce\Mezzio\Email\OrderEmailListener;
use Contenir\Commerce\Mezzio\Email\OrderEmails;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Event\ListenerDispatcher;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Mail\RecordingTransport;
use Contenir\Commerce\Mezzio\Tests\Trait\CheckoutApplicationTrait;
use Contenir\Commerce\Model\Entity\AbstractOrderEntity;
use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Order\CustomerDetails;
use Contenir\Commerce\Order\DeliveryAddress;
use Contenir\Commerce\Order\DirectChargeService;
use Contenir\Commerce\Order\FulfilmentService;
use Contenir\Commerce\Payment\CardDetails;
use Contenir\Mail\Message;
use Contenir\Mail\Storage\Message as StoredMessage;
use Contenir\Mail\Transport\TransportInterface;
use Laminas\ServiceManager\ServiceManager;
use PDO;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use stdClass;

use function array_map;
use function count;
use function str_contains;

/**
 * The order emails as a site wires them: the listener registered for contenir-commerce's events, which its order
 * services dispatch as an order is paid, dispatched, refunded and cancelled, over a real container, the default
 * templates, the email log in SQLite and a transport that keeps what it is given.
 */
#[Group('integration')]
#[Group('listener')]
final class OrderEmailListenerTest extends TestCase
{
    use CheckoutApplicationTrait;

    private ServiceManager $container;

    private RecordingTransport $transport;

    #[Test]
    public function aCancelledOrderSendsTheBuyerTheCancellationOnce(): void
    {
        $order = $this->paidOrder();
        $this->fulfilment()->cancelOrder($order);
        $html = $this->html(2);

        static::assertSame(
            [3, ['sam@example.com', "Your order {$order->orderRef} has been cancelled"], true, true],
            [
                count($this->transport->messages),
                $this->sent()[2],
                str_contains($html, 'Your order has been cancelled and refunded'),
                str_contains($html, 'in full'),
            ],
        );
    }

    #[Test]
    public function aDispatchedOrderSendsTheBuyerTheCarrierAndTheTrackingPage(): void
    {
        $order = $this->paidOrder();
        $this->fulfilment()->markDispatched($order, 'Australia Post', 'AB 123');
        $html = $this->html(2);

        static::assertSame(
            [['sam@example.com', "Your order {$order->orderRef} is on its way"], true, true],
            [
                $this->sent()[2],
                str_contains($html, 'Sent with Australia Post.'),
                str_contains($html, 'href="https&#x3A;&#x2F;&#x2F;track.example.com&#x2F;AB&#x25;20123"'),
            ],
        );
    }

    #[Test]
    public function anEmailThatCannotBeSentIsLoggedAndTheOrderIsStillPaid(): void
    {
        $this->transport->fail = true;
        $order                 = $this->paidOrder();

        static::assertSame(
            [
                'paid',
                [
                    [
                        $order->orderId,
                        'sam@example.com',
                        'order-confirmation',
                        'failed',
                        'The mail server refused the connection',
                    ],
                    [
                        $order->orderId,
                        'shop@example.com',
                        'order-notification',
                        'failed',
                        'The mail server refused the connection',
                    ],
                ],
            ],
            [$order->status->value, $this->logged()],
        );
    }

    #[Test]
    public function anotherEventIsIgnored(): void
    {
        $this->listener()(new stdClass());

        static::assertSame([], $this->transport->messages);
    }

    #[Test]
    public function aPaidOrderSendsTheBuyerTheConfirmationAndTheShopItsNotification(): void
    {
        $order = $this->paidOrder();

        static::assertSame(
            [
                ['sam@example.com', "Order confirmation {$order->orderRef}"],
                ['shop@example.com', "New order {$order->orderRef}"],
            ],
            $this->sent(),
        );
    }

    #[Test]
    public function aPartialRefundSendsTheBuyerTheAmount(): void
    {
        $order = $this->paidOrder();
        $this->fulfilment()->refundOrder($order, Money::fromCents(2_000));
        $html = $this->html(2);

        static::assertSame(
            [['sam@example.com', "Refund for your order {$order->orderRef}"], true, true, 3],
            [
                $this->sent()[2],
                str_contains($html, 'Your refund'),
                str_contains($html, 'in part'),
                count($this->transport->messages),
            ],
        );
    }

    #[Test]
    public function aStatusThatSendsNoEmailSendsNone(): void
    {
        $order = $this->paidOrder();
        $this->fulfilment()->markProcessing($order);

        static::assertCount(2, $this->transport->messages);
    }

    #[Test]
    public function eachEmailSentIsLogged(): void
    {
        $order = $this->paidOrder();

        static::assertSame(
            [
                [$order->orderId, 'sam@example.com', 'order-confirmation', 'sent', null],
                [$order->orderId, 'shop@example.com', 'order-notification', 'sent', null],
            ],
            $this->logged(),
        );
    }

    #[Test]
    public function staffCanSendTheConfirmationAgain(): void
    {
        $order = $this->paidOrder();
        $sent  = $this->emails()->resend($order);

        static::assertSame(
            [true, ['sam@example.com', "Order confirmation {$order->orderRef}"]],
            [$sent, $this->sent()[2]],
        );
    }

    #[Test]
    public function theConfirmationShowsTheOrderInTheLayout(): void
    {
        $this->paidOrder();
        $html = $this->html(0);

        static::assertSame(
            [true, true, true, true, true],
            [
                str_contains($html, 'Thank you for your order'),
                str_contains($html, 'Headland, Dawn'),
                str_contains($html, 'Includes GST'),
                str_contains($html, 'Transaction reference: txn_fake_1'),
                str_contains($html, '<!DOCTYPE html>'),
            ],
        );
    }

    #[Test]
    public function withoutTheShopsAddressNoNotificationIsSent(): void
    {
        $this->setUpContainer(['from' => 'orders@example.com']);
        $order = $this->paidOrder();

        static::assertSame([['sam@example.com', "Order confirmation {$order->orderRef}"]], $this->sent());
    }

    protected function setUp(): void
    {
        $this->setUpApplication();
        $this->transport = new RecordingTransport();
        $this->setUpContainer([
            'from'          => 'orders@example.com',
            'from_name'     => 'Orders',
            'shop'          => 'shop@example.com',
            'tracking_urls' => ['Australia Post' => 'https://track.example.com/{trackingNumber}'],
        ]);
    }

    private function emails(): OrderEmails
    {
        $emails = $this->container->get(OrderEmails::class);

        return $emails instanceof OrderEmails ? $emails : static::fail('The container has no order emails');
    }

    private function fulfilment(): FulfilmentService
    {
        $fulfilment = $this->container->get(FulfilmentService::class);

        return $fulfilment instanceof FulfilmentService ? $fulfilment : static::fail('The container has no fulfilment');
    }

    /**
     * The HTML body of the message sent at the position given, as the buyer reads it.
     */
    private function html(int $position): string
    {
        return (string) StoredMessage::fromString($this->transport->messages[$position]->toString())->getHtmlBody();
    }

    private function listener(): OrderEmailListener
    {
        $listener = $this->container->get(OrderEmailListener::class);

        return $listener instanceof OrderEmailListener ? $listener : static::fail('The container has no listener');
    }

    /**
     * Each email log entry as its order, recipient, message class, status and error.
     *
     * @return list<list<mixed>>
     */
    private function logged(): array
    {
        $statement = $this->pdo->query(
            'SELECT order_id, recipient, message_class, status, error FROM email_log ORDER BY email_log_id',
        );

        return (
            false === $statement
                ? []
                : array_map(
                    static fn(array $row): array => [(int) $row[0], $row[1], $row[2], $row[3], $row[4]],
                    $statement->fetchAll(PDO::FETCH_NUM),
                )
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
                title: 'Headland, Dawn',
                price: 9_000,
                stock: 5,
            ), quantity: 1),
            new CustomerDetails('Sam Buyer', 'sam@example.com'),
            new DeliveryAddress('Sam Buyer', '1 Example Street', null, 'Exampleton', 'VIC', '3000', 'AU'),
        );
        $charges->chargeOrder($order, new CardDetails('S Buyer', '4111111111111111', 12, 2099, '123'), 'attempt');

        return $order;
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

    /**
     * @param array<string, mixed> $emails
     */
    private function setUpContainer(array $emails): void
    {
        $this->container = $this->container(
            ['contenir_commerce_mezzio' => ['emails' => $emails]],
            [
                TransportInterface::class       => $this->transport,
                EventDispatcherInterface::class => new ListenerDispatcher(
                    fn(object $event) => $this->listener()($event),
                ),
            ],
        );
    }
}
