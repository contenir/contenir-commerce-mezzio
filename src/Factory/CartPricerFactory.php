<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Cart\CartPricer;
use Contenir\Commerce\Mezzio\Cart\CatalogueInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class CartPricerFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): CartPricer
    {
        return new CartPricer(Services::get($container, CatalogueInterface::class));
    }
}
