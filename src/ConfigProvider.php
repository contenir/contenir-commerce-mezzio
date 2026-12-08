<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio;

use Contenir\Commerce\Mezzio\Cart\CartOptions;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Contenir\Commerce\Mezzio\Checkout\CheckoutOptions;
use Contenir\Commerce\Mezzio\Checkout\PendingOrders;
use Contenir\Commerce\Mezzio\Checkout\ReviewPage;
use Contenir\Commerce\Mezzio\Checkout\SessionCheckout;
use Contenir\Commerce\Mezzio\Checkout\SessionPayment;
use Contenir\Commerce\Mezzio\Email\EmailLog;
use Contenir\Commerce\Mezzio\Email\OrderEmailListener;
use Contenir\Commerce\Mezzio\Email\OrderEmailOptions;
use Contenir\Commerce\Mezzio\Email\OrderEmails;
use Contenir\Commerce\Mezzio\Email\OrderMailer;
use Contenir\Commerce\Mezzio\Email\QueuedOrderEmails;
use Contenir\Commerce\Mezzio\Factory\CartHandlerFactory;
use Contenir\Commerce\Mezzio\Factory\CartOptionsFactory;
use Contenir\Commerce\Mezzio\Factory\CartResponsesFactory;
use Contenir\Commerce\Mezzio\Factory\CheckoutDetailsHandlerFactory;
use Contenir\Commerce\Mezzio\Factory\CheckoutOptionsFactory;
use Contenir\Commerce\Mezzio\Factory\CheckoutResponsesFactory;
use Contenir\Commerce\Mezzio\Factory\EmailLogFactory;
use Contenir\Commerce\Mezzio\Factory\OrderEmailListenerFactory;
use Contenir\Commerce\Mezzio\Factory\OrderEmailOptionsFactory;
use Contenir\Commerce\Mezzio\Factory\OrderEmailsFactory;
use Contenir\Commerce\Mezzio\Factory\OrderMailerFactory;
use Contenir\Commerce\Mezzio\Factory\PendingOrdersFactory;
use Contenir\Commerce\Mezzio\Factory\PlaceOrderHandlerFactory;
use Contenir\Commerce\Mezzio\Factory\QueuedOrderEmailsFactory;
use Contenir\Commerce\Mezzio\Factory\ReviewHandlerFactory;
use Contenir\Commerce\Mezzio\Factory\ReviewPageFactory;
use Contenir\Commerce\Mezzio\Factory\SessionCartFactory;
use Contenir\Commerce\Mezzio\Factory\SessionCheckoutFactory;
use Contenir\Commerce\Mezzio\Factory\SessionPaymentFactory;
use Contenir\Commerce\Mezzio\Factory\ThankYouHandlerFactory;
use Contenir\Commerce\Mezzio\Handler\CartHandler;
use Contenir\Commerce\Mezzio\Handler\CartResponses;
use Contenir\Commerce\Mezzio\Handler\CheckoutDetailsHandler;
use Contenir\Commerce\Mezzio\Handler\CheckoutResponses;
use Contenir\Commerce\Mezzio\Handler\PlaceOrderHandler;
use Contenir\Commerce\Mezzio\Handler\ReviewHandler;
use Contenir\Commerce\Mezzio\Handler\ThankYouHandler;

/**
 * The package's services and the "contenir-commerce" template namespace. The cart itself, its editor and its pricer,
 * and the order services, are contenir-commerce's, from its own ConfigProvider. Nothing changes on the site until it
 * routes a path to one of the handlers.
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
                CartHandler::class            => CartHandlerFactory::class,
                CartOptions::class            => CartOptionsFactory::class,
                CartResponses::class          => CartResponsesFactory::class,
                CheckoutDetailsHandler::class => CheckoutDetailsHandlerFactory::class,
                CheckoutOptions::class        => CheckoutOptionsFactory::class,
                CheckoutResponses::class      => CheckoutResponsesFactory::class,
                EmailLog::class               => EmailLogFactory::class,
                OrderEmailListener::class     => OrderEmailListenerFactory::class,
                OrderEmailOptions::class      => OrderEmailOptionsFactory::class,
                OrderEmails::class            => OrderEmailsFactory::class,
                OrderMailer::class            => OrderMailerFactory::class,
                PendingOrders::class          => PendingOrdersFactory::class,
                PlaceOrderHandler::class      => PlaceOrderHandlerFactory::class,
                QueuedOrderEmails::class      => QueuedOrderEmailsFactory::class,
                ReviewHandler::class          => ReviewHandlerFactory::class,
                ReviewPage::class             => ReviewPageFactory::class,
                SessionCart::class            => SessionCartFactory::class,
                SessionCheckout::class        => SessionCheckoutFactory::class,
                SessionPayment::class         => SessionPaymentFactory::class,
                ThankYouHandler::class        => ThankYouHandlerFactory::class,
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
