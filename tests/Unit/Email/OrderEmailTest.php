<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Email;

use Contenir\Commerce\Mezzio\Email\OrderEmail;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class OrderEmailTest extends TestCase
{
    /**
     * @return array<string, array{OrderEmail, string, string}>
     */
    public static function emails(): array
    {
        return [
            'confirmation' => [
                OrderEmail::Confirmation,
                'Order confirmation {orderRef}',
                'contenir-commerce::email/order-confirmation',
            ],
            'notification' => [
                OrderEmail::Notification,
                'New order {orderRef}',
                'contenir-commerce::email/order-notification',
            ],
            'dispatched'   => [
                OrderEmail::Dispatched,
                'Your order {orderRef} is on its way',
                'contenir-commerce::email/order-dispatched',
            ],
            'refunded'     => [
                OrderEmail::Refunded,
                'Refund for your order {orderRef}',
                'contenir-commerce::email/order-refunded',
            ],
            'cancelled'    => [
                OrderEmail::Cancelled,
                'Your order {orderRef} has been cancelled',
                'contenir-commerce::email/order-refunded',
            ],
        ];
    }

    #[Test]
    #[DataProvider('emails')]
    public function eachEmailHasADefaultSubjectAndTemplate(OrderEmail $email, string $subject, string $template): void
    {
        static::assertSame([$subject, $template], [$email->defaultSubject(), $email->defaultTemplate()]);
    }
}
