<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Cart\CartPricer;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Checkout\ReviewPage;
use Contenir\Commerce\Mezzio\Checkout\SessionCheckout;
use Contenir\Commerce\Mezzio\Checkout\SessionPayment;
use Contenir\Commerce\Mezzio\Handler\CheckoutResponses;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class ReviewPageFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): ReviewPage
    {
        return new ReviewPage(
            sessionCart: Services::get($container, SessionCart::class),
            checkout: Services::get($container, SessionCheckout::class),
            payment: Services::get($container, SessionPayment::class),
            pricer: Services::get($container, CartPricer::class),
            csrf: Services::csrf($container),
            responses: Services::get($container, CheckoutResponses::class),
            options: Services::get($container, CheckoutOptions::class),
        );
    }
}
