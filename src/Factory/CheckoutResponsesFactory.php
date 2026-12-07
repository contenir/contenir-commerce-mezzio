<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Handler\CheckoutResponses;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;

/**
 * @api
 */
final class CheckoutResponsesFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): CheckoutResponses
    {
        return new CheckoutResponses(
            Services::get($container, TemplateRendererInterface::class),
            Services::get($container, ResponseFactoryInterface::class),
            Services::get($container, CheckoutOptions::class),
        );
    }
}
