<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Email\OrderEmailOptions;
use Contenir\Commerce\Mezzio\Exception\InvalidArgumentException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class OrderEmailOptionsFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws InvalidArgumentException When the sender is missing, or a setting is of the wrong type.
     */
    public function __invoke(ContainerInterface $container): OrderEmailOptions
    {
        return OrderEmailOptions::fromConfig(Services::config($container));
    }
}
