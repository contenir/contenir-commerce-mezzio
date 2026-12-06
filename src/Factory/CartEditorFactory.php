<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Cart\CartEditor;
use Contenir\Commerce\Mezzio\Cart\CartOptions;
use Contenir\Commerce\Mezzio\Cart\CatalogueInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class CartEditorFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): CartEditor
    {
        return new CartEditor(
            Services::get($container, CatalogueInterface::class),
            Services::get($container, CartOptions::class)->maxQuantity,
        );
    }
}
