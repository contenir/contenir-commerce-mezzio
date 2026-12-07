<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Cart\CartOptions;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class SessionCartFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): SessionCart
    {
        return new SessionCart(Services::get($container, CartOptions::class)->sessionKey);
    }
}
