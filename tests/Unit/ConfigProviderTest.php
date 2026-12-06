<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit;

use Contenir\Commerce\Mezzio\Cart\CatalogueInterface;
use Contenir\Commerce\Mezzio\Cart\RepositoryCatalogue;
use Contenir\Commerce\Mezzio\ConfigProvider;
use Contenir\Commerce\Mezzio\Factory\CartHandlerFactory;
use Contenir\Commerce\Mezzio\Handler\CartHandler;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function count;
use function dirname;
use function realpath;

#[Group('unit')]
final class ConfigProviderTest extends TestCase
{
    #[Test]
    public function itRegistersTheCartServicesAndTheTemplateNamespace(): void
    {
        $provider = new ConfigProvider();
        $config   = $provider();

        static::assertSame(
            [
                $provider->getDependencies(),
                $provider->getTemplates(),
                CartHandlerFactory::class,
                RepositoryCatalogue::class,
                7,
                realpath(dirname(__DIR__, levels: 2) . '/templates'),
            ],
            [
                $config['dependencies'],
                $config['templates'],
                $config['dependencies']['factories'][CartHandler::class],
                $config['dependencies']['aliases'][CatalogueInterface::class],
                count($config['dependencies']['factories']),
                realpath($config['templates']['paths']['contenir-commerce'][0]),
            ],
        );
    }
}
