<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Cart\CartCheckout;
use Contenir\Commerce\Cart\CartPricer;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Checkout\PendingOrders;
use Contenir\Commerce\Mezzio\Checkout\ReviewPage;
use Contenir\Commerce\Mezzio\Checkout\SessionCheckout;
use Contenir\Commerce\Mezzio\Checkout\SessionPayment;
use Contenir\Commerce\Mezzio\Handler\CheckoutResponses;
use Contenir\Commerce\Mezzio\Handler\PlaceOrderHandler;
use Contenir\Commerce\Order\DirectChargeService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class PlaceOrderHandlerFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): PlaceOrderHandler
    {
        return new PlaceOrderHandler(
            review: Services::get($container, ReviewPage::class),
            sessionCart: Services::get($container, SessionCart::class),
            checkout: Services::get($container, SessionCheckout::class),
            payment: Services::get($container, SessionPayment::class),
            cartCheckout: Services::get($container, CartCheckout::class),
            charges: Services::get($container, DirectChargeService::class),
            pendingOrders: Services::get($container, PendingOrders::class),
            pricer: Services::get($container, CartPricer::class),
            csrf: Services::csrf($container),
            responses: Services::get($container, CheckoutResponses::class),
            options: Services::get($container, CheckoutOptions::class),
        );
    }
}
