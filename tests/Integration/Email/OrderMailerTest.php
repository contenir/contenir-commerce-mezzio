<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Integration\Email;

use Contenir\Commerce\Cart\Cart;
use Contenir\Commerce\Cart\CartCheckout;
use Contenir\Commerce\Mezzio\Email\EmailLog;
use Contenir\Commerce\Mezzio\Email\OrderEmail;
use Contenir\Commerce\Mezzio\Email\OrderMailer;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Log\RecordingLogger;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Mail\RecordingTransport;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Template\FailingTemplates;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Template\RecordingTemplates;
use Contenir\Commerce\Mezzio\Tests\Trait\CheckoutApplicationTrait;
use Contenir\Commerce\Model\Entity\AbstractOrderEntity;
use Contenir\Commerce\Order\CustomerDetails;
use Contenir\Commerce\Order\DeliveryAddress;
use Contenir\Mail\Transport\TransportInterface;
use Laminas\ServiceManager\ServiceManager;
use Mezzio\Template\TemplateRendererInterface;
use PDO;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

use function str_contains;

/**
 * Sending one order email, over a real container, the default templates and the email log in SQLite.
 */
#[Group('integration')]
#[Group('mail')]
final class OrderMailerTest extends TestCase
{
    use CheckoutApplicationTrait;

    private RecordingLogger $logger;

    private RecordingTransport $transport;

    #[Test]
    public function aFailureThatCannotBeLoggedIsReportedAsAFailure(): void
    {
        $order = $this->order();
        $this->pdo->exec('DROP TABLE email_log');
        $this->transport->fail = true;
        $this->mailer()->send(OrderEmail::Dispatched, $order, 'sam@example.com');

        static::assertSame('failed', $this->logger->records[0][2]['status'] ?? null);
    }

    #[Test]
    public function anEmailIsSentFromTheSenderWithATextAlternative(): void
    {
        $sent    = $this->mailer()->send(OrderEmail::Confirmation, $this->order(), 'sam@example.com');
        $message = $this->transport->messages[0];
        $raw     = $message->toString();

        static::assertSame(
            [true, 'orders@example.com', 'Orders', 'Order confirmation ORD-2026-0001', true, true],
            [
                $sent,
                $message->getFrom()->first()?->getEmail(),
                $message->getFrom()->first()?->getName(),
                $message->getSubject(),
                str_contains($raw, 'multipart/alternative'),
                str_contains($raw, 'text/plain'),
            ],
        );
    }

    #[Test]
    public function anEmailLogThatCannotBeWrittenIsReportedToTheLogger(): void
    {
        $order = $this->order();
        $this->pdo->exec('DROP TABLE email_log');
        $sent = $this->mailer()->send(OrderEmail::Dispatched, $order, 'sam@example.com');

        static::assertSame(
            [
                true,
                LogLevel::ERROR,
                'The {email} email about order {orderRef} could not be logged as {status}',
                [
                    'order-dispatched',
                    'ORD-2026-0001',
                    'sent',
                ],
            ],
            [
                $sent,
                $this->logger->records[0][0],
                $this->logger->records[0][1],
                [
                    $this->logger->records[0][2]['email'] ?? null,
                    $this->logger->records[0][2]['orderRef'] ?? null,
                    $this->logger->records[0][2]['status'] ?? null,
                ],
            ],
        );
    }

    #[Test]
    public function anEmailWhoseTemplateCannotBeRenderedIsLoggedAsFailed(): void
    {
        $order  = $this->order();
        $mailer = $this->services([], [TemplateRendererInterface::class => new FailingTemplates()])
            ->get(OrderMailer::class);
        $sent = $mailer instanceof OrderMailer
            ? $mailer->send(OrderEmail::Confirmation, $order, 'sam@example.com')
            : static::fail('The container has no mailer');

        static::assertSame(
            [
                false,
                [],
                [[
                    'sam@example.com',
                    'failed',
                    'The template contenir-commerce::email/order-confirmation could not be found',
                ]],
            ],
            [$sent, $this->transport->messages, $this->logged()],
        );
    }

    #[Test]
    public function anOrderWithoutAnEmailAddressIsLoggedAsFailed(): void
    {
        $order                = $this->order();
        $order->customerEmail = null;
        $sent                 = $this->mailer()->send(OrderEmail::Confirmation, $order, $order->customerEmail);

        static::assertSame(
            [false, [], [['', 'failed', 'The order has no email address']]],
            [$sent, $this->transport->messages, $this->logged()],
        );
    }

    #[Test]
    public function aSubjectAndATemplateComeFromTheConfig(): void
    {
        $sent = $this->mailer([
            'subjects'  => ['order-confirmation' => 'Tax invoice {orderRef}'],
            'templates' => ['order-confirmation' => 'contenir-commerce::email/order-notification'],
        ])->send(OrderEmail::Confirmation, $this->order(), 'sam@example.com');

        static::assertSame(
            [true, 'Tax invoice ORD-2026-0001', true],
            [
                $sent,
                $this->transport->messages[0]->getSubject(),
                str_contains($this->transport->messages[0]->toString(), 'New order'),
            ],
        );
    }

    #[Test]
    public function neitherTheBodyNorItsLayoutIsWrappedInTheSitesLayout(): void
    {
        $order     = $this->order();
        $templates = new RecordingTemplates();
        $mailer    = $this->services([], [TemplateRendererInterface::class => $templates])->get(OrderMailer::class);
        if (! $mailer instanceof OrderMailer) {
            static::fail('The container has no mailer');
        }

        $mailer->send(OrderEmail::Refunded, $order, 'sam@example.com', ['full' => true]);

        static::assertSame(
            [
                ['contenir-commerce::email/order-refunded', true, false, 'Refund for your order ORD-2026-0001'],
                ['contenir-commerce::email/layout', '<p>the cart</p>', false],
            ],
            [
                [
                    $templates->rendered[0][0],
                    ((array) $templates->rendered[0][1])['full'] ?? null,
                    ((array) $templates->rendered[0][1])['layout'] ?? null,
                    ((array) $templates->rendered[0][1])['subject'] ?? null,
                ],
                [
                    $templates->rendered[1][0],
                    ((array) $templates->rendered[1][1])['content'] ?? null,
                    ((array) $templates->rendered[1][1])['layout'] ?? null,
                ],
            ],
        );
    }

    #[Test]
    public function withoutALoggerAnEmailLogThatCannotBeWrittenIsLetGo(): void
    {
        $order = $this->order();
        $this->pdo->exec('DROP TABLE email_log');
        $log = $this->container(['contenir_commerce_mezzio' => ['emails' => ['from' => 'orders@example.com']]])
            ->get(EmailLog::class);
        if (! $log instanceof EmailLog) {
            static::fail('The container has no email log');
        }

        $log->record($order, 'sam@example.com', 'Subject', OrderEmail::Confirmation);

        static::assertSame([], $this->logger->records);
    }

    protected function setUp(): void
    {
        $this->setUpApplication();
        $this->transport = new RecordingTransport();
        $this->logger    = new RecordingLogger();
    }

    /**
     * Each email log entry as its recipient, status and error.
     *
     * @return list<list<mixed>>
     */
    private function logged(): array
    {
        $statement = $this->pdo->query('SELECT recipient, status, error FROM email_log ORDER BY email_log_id');

        return false === $statement ? [] : $statement->fetchAll(PDO::FETCH_NUM);
    }

    /**
     * @param array<string, mixed> $emails
     */
    private function mailer(array $emails = []): OrderMailer
    {
        $mailer = $this->services($emails)->get(OrderMailer::class);

        return $mailer instanceof OrderMailer ? $mailer : static::fail('The container has no mailer');
    }

    private function order(): AbstractOrderEntity
    {
        $checkout = $this->services()->get(CartCheckout::class);
        if (! $checkout instanceof CartCheckout) {
            static::fail('The container has no checkout');
        }

        return $checkout->createPendingOrder(
            Cart::empty()->add($this->insertVariant(), quantity: 1),
            new CustomerDetails('Sam Buyer', 'sam@example.com'),
            new DeliveryAddress('Sam Buyer', '1 Example Street', null, 'Exampleton', null, null, 'AU'),
        );
    }

    /**
     * @param array<string, mixed> $emails
     * @param array<string, mixed> $services
     */
    private function services(array $emails = [], array $services = []): ServiceManager
    {
        return $this->container(
            [
                'contenir_commerce_mezzio' => ['emails' => [
                    'from'      => 'orders@example.com',
                    'from_name' => 'Orders',
                    ...$emails,
                ]],
            ],
            [
                TransportInterface::class => $this->transport,
                LoggerInterface::class    => $this->logger,
                ...$services,
            ],
        );
    }
}
