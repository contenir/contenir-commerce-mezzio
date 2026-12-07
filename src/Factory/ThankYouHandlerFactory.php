<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Checkout\SessionPayment;
use Contenir\Commerce\Mezzio\Handler\CheckoutResponses;
use Contenir\Commerce\Mezzio\Handler\ThankYouHandler;
use Contenir\Commerce\Model\Repository\OrderItemRepository;
use Contenir\Commerce\Model\Repository\OrderRepository;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class ThankYouHandlerFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): ThankYouHandler
    {
        return new ThankYouHandler(
            payment: Services::get($container, SessionPayment::class),
            orders: Services::get($container, OrderRepository::class),
            orderItems: Services::get($container, OrderItemRepository::class),
            responses: Services::get($container, CheckoutResponses::class),
            options: Services::get($container, CheckoutOptions::class),
        );
    }
}
