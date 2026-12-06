<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Cart\CartOptions;
use Contenir\Commerce\Mezzio\Exception\InvalidArgumentException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class CartOptionsFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws InvalidArgumentException When a cart setting is of the wrong type or out of range.
     */
    public function __invoke(ContainerInterface $container): CartOptions
    {
        return CartOptions::fromConfig(Services::config($container));
    }
}
