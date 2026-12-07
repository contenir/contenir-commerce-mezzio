<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Cart\CartOptions;
use Contenir\Commerce\Mezzio\Handler\CartResponses;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;

/**
 * @api
 */
final class CartResponsesFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): CartResponses
    {
        return new CartResponses(
            Services::get($container, TemplateRendererInterface::class),
            Services::get($container, ResponseFactoryInterface::class),
            Services::get($container, CartOptions::class)->template,
        );
    }
}
