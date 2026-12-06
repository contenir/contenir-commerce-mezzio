<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio;

use Contenir\Commerce\Mezzio\Cart\CartOptions;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Contenir\Commerce\Mezzio\Factory\CartHandlerFactory;
use Contenir\Commerce\Mezzio\Factory\CartOptionsFactory;
use Contenir\Commerce\Mezzio\Factory\CartResponsesFactory;
use Contenir\Commerce\Mezzio\Factory\SessionCartFactory;
use Contenir\Commerce\Mezzio\Handler\CartHandler;
use Contenir\Commerce\Mezzio\Handler\CartResponses;

/**
 * The package's services and the "contenir-commerce" template namespace. The cart itself, its editor and its pricer
 * are contenir-commerce's, from its own ConfigProvider. Nothing changes on the site until it routes a path to
 * CartHandler.
 *
 * @api
 */
final class ConfigProvider
{
    public const string TEMPLATE_NAMESPACE = 'contenir-commerce';

    /**
     * @return array{factories: array<class-string, class-string>}
     */
    public function getDependencies(): array
    {
        return [
            'factories' => [
                CartHandler::class   => CartHandlerFactory::class,
                CartOptions::class   => CartOptionsFactory::class,
                CartResponses::class => CartResponsesFactory::class,
                SessionCart::class   => SessionCartFactory::class,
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
     *     dependencies: array{factories: array<class-string, class-string>},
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
