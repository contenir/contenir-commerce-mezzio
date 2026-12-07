<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Email;

use Contenir\Commerce\Mezzio\Email\OrderEmail;
use Contenir\Commerce\Mezzio\Email\OrderEmailOptions;
use Contenir\Commerce\Mezzio\Exception\InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class OrderEmailOptionsTest extends TestCase
{
    /**
     * @return array<string, array{array<mixed>, string}>
     */
    public static function invalidConfigs(): array
    {
        return [
            'no emails config'                  => [
                [],
                'contenir_commerce_mezzio.emails.from must be a non-empty string, got null',
            ],
            'a package config that is no array' => [
                ['contenir_commerce_mezzio' => 'yes'],
                'contenir_commerce_mezzio.emails.from must be a non-empty string, got null',
            ],
            'emails that are no array'          => [
                ['contenir_commerce_mezzio' => ['emails' => 'yes']],
                'contenir_commerce_mezzio.emails must be an array',
            ],
            'an empty sender'                   => [
                self::config(['from' => '']),
                'contenir_commerce_mezzio.emails.from must be a non-empty string, got string',
            ],
            'a sender name that is no string'   => [
                self::config(['from_name' => 7]),
                'contenir_commerce_mezzio.emails.from_name must be a string, got int',
            ],
            'an empty layout'                   => [
                self::config(['layout' => '']),
                'contenir_commerce_mezzio.emails.layout must be a non-empty string, got string',
            ],
            'subjects that are no array'        => [
                self::config(['subjects' => 'Hello']),
                'contenir_commerce_mezzio.emails.subjects must be an array of non-empty strings by name, got string',
            ],
            'a subject by number'               => [
                self::config(['subjects' => ['Hello']]),
                'contenir_commerce_mezzio.emails.subjects must be an array of non-empty strings by name, got array',
            ],
            'an empty template'                 => [
                self::config(['templates' => ['order-confirmation' => '']]),
                'contenir_commerce_mezzio.emails.templates must be an array of non-empty strings by name, got array',
            ],
            'a tracking page that is no string' => [
                self::config(['tracking_urls' => ['Courier' => false]]),
                'contenir_commerce_mezzio.emails.tracking_urls must be an array of non-empty strings by name, got array',
            ],
        ];
    }

    /**
     * @return array<string, array{string|null, string|null, string|null}>
     */
    public static function trackingPages(): array
    {
        return [
            'a carrier with a page'    => ['Courier', 'AB 12/3', 'https://track.example.com/AB%2012%2F3'],
            'a carrier without a page' => ['Other', 'AB123', null],
            'no carrier'               => [null, 'AB123', null],
            'no tracking number'       => ['Courier', null, null],
        ];
    }

    /**
     * @param array<string, mixed> $emails
     *
     * @return array<string, mixed>
     */
    private static function config(array $emails = []): array
    {
        return ['contenir_commerce_mezzio' => ['emails' => ['from' => 'orders@example.com', ...$emails]]];
    }

    /**
     * @param array<mixed> $config
     */
    #[Test]
    #[DataProvider('invalidConfigs')]
    public function anInvalidSettingIsRefused(array $config, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        OrderEmailOptions::fromConfig($config);
    }

    #[Test]
    #[DataProvider('trackingPages')]
    public function aParcelIsTrackedOnItsCarriersPage(?string $carrier, ?string $trackingNumber, ?string $url): void
    {
        $options = new OrderEmailOptions(
            'orders@example.com',
            trackingUrls: ['Courier' => 'https://track.example.com/{trackingNumber}'],
        );

        static::assertSame($url, $options->trackingUrl($carrier, $trackingNumber));
    }

    #[Test]
    public function aSubjectNamesTheOrder(): void
    {
        $options = new OrderEmailOptions('orders@example.com', subjects: [
            'order-confirmation' => 'Invoice {orderRef}',
        ]);

        static::assertSame(
            ['Invoice ORD-1', 'New order ORD-1'],
            [
                $options->subject(OrderEmail::Confirmation, 'ORD-1'),
                $options->subject(OrderEmail::Notification, 'ORD-1'),
            ],
        );
    }

    #[Test]
    public function aTemplateIsTheConfiguredOneOrTheDefault(): void
    {
        $options = new OrderEmailOptions('orders@example.com', templates: ['order-dispatched' => 'app::dispatched']);

        static::assertSame(
            ['app::dispatched', 'contenir-commerce::email/order-confirmation'],
            [$options->template(OrderEmail::Dispatched), $options->template(OrderEmail::Confirmation)],
        );
    }

    #[Test]
    public function everySettingIsReadFromTheConfig(): void
    {
        static::assertEquals(
            new OrderEmailOptions(
                'orders@example.com',
                'Orders',
                'shop@example.com',
                ['order-confirmation' => 'Tax invoice {orderRef}', 'order-notification' => 'Order {orderRef}'],
                ['order-dispatched' => 'app::dispatched'],
                'app::email-layout',
                ['Courier' => 'https://track.example.com/{trackingNumber}'],
            ),
            OrderEmailOptions::fromConfig(self::config([
                'from_name'     => 'Orders',
                'shop'          => 'shop@example.com',
                'subjects'      => [
                    'order-confirmation' => 'Tax invoice {orderRef}',
                    'order-notification' => 'Order {orderRef}',
                ],
                'templates'     => ['order-dispatched' => 'app::dispatched'],
                'layout'        => 'app::email-layout',
                'tracking_urls' => ['Courier' => 'https://track.example.com/{trackingNumber}'],
            ])),
        );
    }

    #[Test]
    public function onlyTheSenderIsNeeded(): void
    {
        static::assertEquals(
            new OrderEmailOptions('orders@example.com'),
            OrderEmailOptions::fromConfig(self::config()),
        );
    }

    #[Test]
    public function theDefaultLayoutIsThePackages(): void
    {
        static::assertSame('contenir-commerce::email/layout', (new OrderEmailOptions('orders@example.com'))->layout);
    }
}
