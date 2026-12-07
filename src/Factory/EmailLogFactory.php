<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Email\EmailLog;
use Contenir\Commerce\Model\Repository\EmailLogRepository;
use Contenir\Db\Model\EntityManager;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * @api
 */
final class EmailLogFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): EmailLog
    {
        return new EmailLog(
            Services::get($container, EntityManager::class),
            Services::get($container, EmailLogRepository::class),
            Services::get($container, ClockInterface::class),
            $container->has(LoggerInterface::class)
                ? Services::get($container, LoggerInterface::class)
                : new NullLogger(),
        );
    }
}
