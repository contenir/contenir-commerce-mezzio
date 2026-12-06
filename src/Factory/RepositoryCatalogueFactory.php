<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Cart\RepositoryCatalogue;
use Contenir\Commerce\Model\Repository\ItemRepository;
use Contenir\Commerce\Model\Repository\ItemVariantRepository;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * @api
 */
final class RepositoryCatalogueFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): RepositoryCatalogue
    {
        return new RepositoryCatalogue(
            Services::get($container, ItemRepository::class),
            Services::get($container, ItemVariantRepository::class),
        );
    }
}
