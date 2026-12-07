<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Email\OrderEmailOptions;
use Contenir\Commerce\Mezzio\Email\OrderEmails;
use Contenir\Commerce\Mezzio\Email\OrderMailer;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class OrderEmailsFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): OrderEmails
    {
        return new OrderEmails(
            Services::get($container, OrderMailer::class),
            Services::get($container, OrderEmailOptions::class),
        );
    }
}
