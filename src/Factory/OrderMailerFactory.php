<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Email\EmailLog;
use Contenir\Commerce\Mezzio\Email\OrderEmailOptions;
use Contenir\Commerce\Mezzio\Email\OrderMailer;
use Contenir\Commerce\Model\Repository\OrderItemRepository;
use Contenir\Mail\Transport\TransportInterface;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class OrderMailerFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): OrderMailer
    {
        return new OrderMailer(
            Services::get($container, TemplateRendererInterface::class),
            Services::get($container, TransportInterface::class),
            Services::get($container, OrderItemRepository::class),
            Services::get($container, EmailLog::class),
            Services::get($container, OrderEmailOptions::class),
        );
    }
}
