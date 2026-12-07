<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Factory;

use Contenir\Commerce\Cart\Cart;
use Contenir\Commerce\Cart\PricedCart;
use Contenir\Commerce\Mezzio\Cart\CartOptions;
use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Exception\InvalidServiceException;
use Contenir\Commerce\Mezzio\Factory\CartOptionsFactory;
use Contenir\Commerce\Mezzio\Factory\CartResponsesFactory;
use Contenir\Commerce\Mezzio\Factory\CheckoutOptionsFactory;
use Contenir\Commerce\Mezzio\Factory\Services;
use Contenir\Commerce\Mezzio\Factory\SessionCartFactory;
use Contenir\Commerce\Mezzio\Factory\SessionCheckoutFactory;
use Contenir\Commerce\Mezzio\Factory\SessionPaymentFactory;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Container\ArrayContainer;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Template\RecordingTemplates;
use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Money\TaxRate;
use Contenir\Commerce\Order\OrderTotals;
use Laminas\Diactoros\ResponseFactory;
use Mezzio\Csrf\CsrfGuardFactoryInterface;
use Mezzio\Csrf\SessionCsrfGuardFactory;
use Mezzio\Session\Session;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseFactoryInterface;
use stdClass;

use function array_keys;

#[Group('unit')]
final class FactoriesTest extends TestCase
{
    /**
     * @return array<string, array{array<mixed>, string}>
     */
    public static function configs(): array
    {
        return [
            'no config'                 => [[], 'contenir_commerce_cart'],
            'a config that is no array' => [['config' => 'none'], 'contenir_commerce_cart'],
            'a config'                  => [
                ['config' => ['contenir_commerce_mezzio' => ['cart' => ['session_key' => 'basket']]]],
                'basket',
            ],
        ];
    }

    #[Test]
    public function aServiceOfTheWrongTypeIsRefused(): void
    {
        $this->expectException(InvalidServiceException::class);
        $this->expectExceptionMessage(
            'Service "Mezzio\\Template\\TemplateRendererInterface" must be a Mezzio\\Template\\TemplateRendererInterface, stdClass given',
        );

        (new CartResponsesFactory())(new ArrayContainer([TemplateRendererInterface::class => new stdClass()]));
    }

    #[Test]
    public function theCheckoutOptionsComeFromTheConfig(): void
    {
        $options = (new CheckoutOptionsFactory())(new ArrayContainer([
            'config' => ['contenir_commerce_mezzio' => ['checkout' => ['review_path' => '/order/review']]],
        ]));

        static::assertSame('/order/review', $options->reviewPath);
    }

    #[Test]
    public function theCsrfGuardsComeFromTheContainerWhenItHasThem(): void
    {
        $guards = new SessionCsrfGuardFactory('csrf_session');

        static::assertSame($guards, Services::csrf(new ArrayContainer([CsrfGuardFactoryInterface::class => $guards])));
    }

    /**
     * @param array<mixed> $services
     */
    #[Test]
    #[DataProvider('configs')]
    public function theOptionsComeFromTheConfigWhenThereIsOne(array $services, string $expected): void
    {
        static::assertSame($expected, (new CartOptionsFactory())(new ArrayContainer($services))->sessionKey);
    }

    #[Test]
    public function theResponsesUseTheConfiguredTemplate(): void
    {
        $templates = new RecordingTemplates();
        (new CartResponsesFactory())(new ArrayContainer([
            TemplateRendererInterface::class => $templates,
            ResponseFactoryInterface::class  => new ResponseFactory(),
            CartOptions::class               => new CartOptions(template: 'app::basket'),
        ]))
            ->page(new PricedCart(Cart::empty(), [], new OrderTotals(
                Money::zero(),
                Money::zero(),
                Money::zero(),
                Money::zero(),
                TaxRate::gst(),
            )));

        static::assertSame('app::basket', $templates->name);
    }

    #[Test]
    public function theSessionCartUsesTheConfiguredKey(): void
    {
        $session = new Session([]);
        $cart    = (new SessionCartFactory())(new ArrayContainer([
            CartOptions::class => new CartOptions(sessionKey: 'basket'),
        ]));
        $cart->write($session, Cart::empty()->add(7, 1));

        static::assertSame(['basket'], array_keys($session->toArray()));
    }

    #[Test]
    public function theSessionCheckoutAndPaymentUseTheConfiguredKeys(): void
    {
        $session   = new Session([]);
        $container = new ArrayContainer([
            CheckoutOptions::class => new CheckoutOptions(
                sessionKey: 'order',
                paymentSessionKey: 'paying',
            ),
        ]);
        (new SessionCheckoutFactory())($container)->saveVoucherCode($session, 'SAVE10');
        (new SessionPaymentFactory())($container)->attempt($session);

        static::assertSame(['order', 'paying'], array_keys($session->toArray()));
    }

    #[Test]
    public function withoutCsrfGuardsInTheContainerTheSessionIsTheGuard(): void
    {
        static::assertInstanceOf(SessionCsrfGuardFactory::class, Services::csrf(new ArrayContainer([])));
    }
}
