<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Email\OrderEmails;
use Contenir\Commerce\Mezzio\Email\QueuedOrderEmails;
use Contenir\Commerce\Model\Repository\OrderRepository;
use Contenir\Commerce\Model\Repository\QueuedOrderEmailRepository;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class QueuedOrderEmailsFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): QueuedOrderEmails
    {
        return new QueuedOrderEmails(
            Services::get($container, QueuedOrderEmailRepository::class),
            Services::get($container, OrderRepository::class),
            Services::get($container, OrderEmails::class),
            Services::get($container, ClockInterface::class),
        );
    }
}
