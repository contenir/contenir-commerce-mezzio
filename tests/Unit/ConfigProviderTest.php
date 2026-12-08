<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit;

use Contenir\Commerce\Mezzio\ConfigProvider;
use Contenir\Commerce\Mezzio\Factory\CartHandlerFactory;
use Contenir\Commerce\Mezzio\Factory\PlaceOrderHandlerFactory;
use Contenir\Commerce\Mezzio\Handler\CartHandler;
use Contenir\Commerce\Mezzio\Handler\PlaceOrderHandler;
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
    public function itRegistersTheCartCheckoutAndEmailServicesAndTheTemplateNamespace(): void
    {
        $provider = new ConfigProvider();
        $config   = $provider();

        static::assertSame(
            [
                $provider->getDependencies(),
                $provider->getTemplates(),
                CartHandlerFactory::class,
                PlaceOrderHandlerFactory::class,
                20,
                realpath(dirname(__DIR__, levels: 2) . '/templates'),
            ],
            [
                $config['dependencies'],
                $config['templates'],
                $config['dependencies']['factories'][CartHandler::class],
                $config['dependencies']['factories'][PlaceOrderHandler::class],
                count($config['dependencies']['factories']),
                realpath($config['templates']['paths']['contenir-commerce'][0]),
            ],
        );
    }
}
