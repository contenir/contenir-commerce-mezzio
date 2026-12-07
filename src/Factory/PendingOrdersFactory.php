<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Checkout\PendingOrders;
use Contenir\Commerce\Model\Repository\OrderItemRepository;
use Contenir\Db\Model\EntityManager;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class PendingOrdersFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): PendingOrders
    {
        return new PendingOrders(
            Services::get($container, EntityManager::class),
            Services::get($container, OrderItemRepository::class),
        );
    }
}
