<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Email\OrderEmailListener;
use Contenir\Commerce\Mezzio\Email\OrderEmails;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class OrderEmailListenerFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): OrderEmailListener
    {
        return new OrderEmailListener(Services::get($container, OrderEmails::class));
    }
}
