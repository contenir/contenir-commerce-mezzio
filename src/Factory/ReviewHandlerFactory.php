<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Checkout\ReviewPage;
use Contenir\Commerce\Mezzio\Checkout\SessionCheckout;
use Contenir\Commerce\Mezzio\Handler\CheckoutResponses;
use Contenir\Commerce\Mezzio\Handler\ReviewHandler;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class ReviewHandlerFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): ReviewHandler
    {
        return new ReviewHandler(
            review: Services::get($container, ReviewPage::class),
            checkout: Services::get($container, SessionCheckout::class),
            csrf: Services::csrf($container),
            responses: Services::get($container, CheckoutResponses::class),
            options: Services::get($container, CheckoutOptions::class),
        );
    }
}
