<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Exception\InvalidArgumentException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class CheckoutOptionsFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws InvalidArgumentException When a checkout setting is of the wrong type.
     */
    public function __invoke(ContainerInterface $container): CheckoutOptions
    {
        return CheckoutOptions::fromConfig(Services::config($container));
    }
}
