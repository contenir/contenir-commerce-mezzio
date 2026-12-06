<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio;

use Contenir\Commerce\Mezzio\Cart\CartEditor;
use Contenir\Commerce\Mezzio\Cart\CartOptions;
use Contenir\Commerce\Mezzio\Cart\CartPricer;
use Contenir\Commerce\Mezzio\Cart\CatalogueInterface;
use Contenir\Commerce\Mezzio\Cart\RepositoryCatalogue;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Contenir\Commerce\Mezzio\Factory\CartEditorFactory;
use Contenir\Commerce\Mezzio\Factory\CartHandlerFactory;
use Contenir\Commerce\Mezzio\Factory\CartOptionsFactory;
use Contenir\Commerce\Mezzio\Factory\CartPricerFactory;
use Contenir\Commerce\Mezzio\Factory\CartResponsesFactory;
use Contenir\Commerce\Mezzio\Factory\RepositoryCatalogueFactory;
use Contenir\Commerce\Mezzio\Factory\SessionCartFactory;
use Contenir\Commerce\Mezzio\Handler\CartHandler;
use Contenir\Commerce\Mezzio\Handler\CartResponses;

/**
 * The package's services and the "contenir-commerce" template namespace. Nothing changes on the site until it
 * routes a path to CartHandler.
 *
 * @api
 */
final class ConfigProvider
{
    public const string TEMPLATE_NAMESPACE = 'contenir-commerce';

    /**
     * @return array{
     *     aliases: array<class-string, class-string>,
     *     factories: array<class-string, class-string>,
     * }
     */
    public function getDependencies(): array
    {
        return [
            'aliases'   => [CatalogueInterface::class => RepositoryCatalogue::class],
            'factories' => [
                CartEditor::class          => CartEditorFactory::class,
                CartHandler::class         => CartHandlerFactory::class,
                CartOptions::class         => CartOptionsFactory::class,
                CartPricer::class          => CartPricerFactory::class,
                CartResponses::class       => CartResponsesFactory::class,
                RepositoryCatalogue::class => RepositoryCatalogueFactory::class,
                SessionCart::class         => SessionCartFactory::class,
            ],
        ];
    }

    /**
     * @return array{paths: array<string, list<string>>}
     */
    public function getTemplates(): array
    {
        return [
            'paths' => [
                self::TEMPLATE_NAMESPACE => [__DIR__ . '/../templates'],
            ],
        ];
    }

    /**
     * @return array{
     *     dependencies: array{aliases: array<class-string, class-string>, factories: array<class-string, class-string>},
     *     templates: array{paths: array<string, list<string>>},
     * }
     */
    public function __invoke(): array
    {
        return [
            'dependencies' => $this->getDependencies(),
            'templates'    => $this->getTemplates(),
        ];
    }
}
