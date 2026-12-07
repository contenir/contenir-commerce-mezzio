<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Cart\CartEditor;
use Contenir\Commerce\Cart\CartPricer;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Contenir\Commerce\Mezzio\Checkout\SessionCheckout;
use Contenir\Commerce\Mezzio\Handler\CartHandler;
use Contenir\Commerce\Mezzio\Handler\CartResponses;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class CartHandlerFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): CartHandler
    {
        return new CartHandler(
            sessionCart: Services::get($container, SessionCart::class),
            checkout: Services::get($container, SessionCheckout::class),
            editor: Services::get($container, CartEditor::class),
            pricer: Services::get($container, CartPricer::class),
            responses: Services::get($container, CartResponses::class),
        );
    }
}
