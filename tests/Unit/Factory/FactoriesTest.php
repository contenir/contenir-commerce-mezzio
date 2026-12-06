<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Unit\Factory;

use Contenir\Commerce\Mezzio\Cart\Cart;
use Contenir\Commerce\Mezzio\Cart\CartEditor;
use Contenir\Commerce\Mezzio\Cart\CartOptions;
use Contenir\Commerce\Mezzio\Cart\CartPricer;
use Contenir\Commerce\Mezzio\Cart\CartProblem;
use Contenir\Commerce\Mezzio\Cart\CatalogueInterface;
use Contenir\Commerce\Mezzio\Cart\PricedCart;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Contenir\Commerce\Mezzio\Exception\InvalidServiceException;
use Contenir\Commerce\Mezzio\Factory\CartEditorFactory;
use Contenir\Commerce\Mezzio\Factory\CartHandlerFactory;
use Contenir\Commerce\Mezzio\Factory\CartOptionsFactory;
use Contenir\Commerce\Mezzio\Factory\CartPricerFactory;
use Contenir\Commerce\Mezzio\Factory\CartResponsesFactory;
use Contenir\Commerce\Mezzio\Factory\SessionCartFactory;
use Contenir\Commerce\Mezzio\Handler\CartResponses;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Catalogue\InMemoryCatalogue;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Container\ArrayContainer;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Factory\CatalogueFactory;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Template\RecordingTemplates;
use Contenir\Commerce\Money\Money;
use Laminas\Diactoros\ResponseFactory;
use Laminas\Diactoros\ServerRequest;
use Mezzio\Session\Session;
use Mezzio\Session\SessionInterface;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseFactoryInterface;
use stdClass;

use function array_keys;

#[Group('unit')]
final class FactoriesTest extends TestCase
{
    /**
     * @return array<string, array{array<mixed>, int}>
     */
    public static function configs(): array
    {
        return [
            'no config'                 => [[], 99],
            'a config that is no array' => [['config' => 'none'], 99],
            'a config'                  => [
                ['config' => ['contenir_commerce_mezzio' => ['cart' => ['max_quantity' => 3]]]],
                3,
            ],
        ];
    }

    #[Test]
    public function aServiceOfTheWrongTypeIsRefused(): void
    {
        $this->expectException(InvalidServiceException::class);
        $this->expectExceptionMessage(
            'Service "Contenir\\Commerce\\Mezzio\\Cart\\CatalogueInterface" must be a Contenir\\Commerce\\Mezzio\\Cart\\CatalogueInterface, stdClass given',
        );

        (new CartPricerFactory())(new ArrayContainer([CatalogueInterface::class => new stdClass()]));
    }

    #[Test]
    public function theEditorUsesTheCatalogueAndTheConfiguredMaximum(): void
    {
        $editor = (new CartEditorFactory())(new ArrayContainer([
            CatalogueInterface::class => new InMemoryCatalogue(CatalogueFactory::entry(7, stock: null)),
            CartOptions::class        => new CartOptions(maxQuantity: 2),
        ]));

        static::assertSame(
            [2, CartProblem::TooMany],
            [
                $editor->apply(Cart::empty(), ['item_variant_id' => '7', 'quantity' => '2']) instanceof Cart ? 2 : 0,
                $editor->apply(Cart::empty(), ['item_variant_id' => '7', 'quantity' => '3']),
            ],
        );
    }

    #[Test]
    public function theHandlerIsBuiltFromItsServices(): void
    {
        $templates = new RecordingTemplates();
        $catalogue = new InMemoryCatalogue();
        $handler   = (new CartHandlerFactory())(new ArrayContainer([
            SessionCart::class   => new SessionCart(),
            CartEditor::class    => new CartEditor($catalogue),
            CartPricer::class    => new CartPricer($catalogue),
            CartResponses::class => new CartResponses($templates, new ResponseFactory()),
        ]));
        $response = $handler->handle(
            (new ServerRequest(method: 'GET'))->withAttribute(SessionInterface::class, new Session([])),
        );

        static::assertSame([200, 'contenir-commerce::cart'], [$response->getStatusCode(), $templates->name]);
    }

    /**
     * @param array<mixed> $services
     */
    #[Test]
    #[DataProvider('configs')]
    public function theOptionsComeFromTheConfigWhenThereIsOne(array $services, int $expected): void
    {
        static::assertSame($expected, (new CartOptionsFactory())(new ArrayContainer($services))->maxQuantity);
    }

    #[Test]
    public function thePricerUsesTheCatalogue(): void
    {
        $pricer = (new CartPricerFactory())(new ArrayContainer([
            CatalogueInterface::class => new InMemoryCatalogue(CatalogueFactory::entry(7, price: 250)),
        ]));

        static::assertSame(500, $pricer->price(Cart::empty()->add(7, 2))->subtotal->amount);
    }

    #[Test]
    public function theResponsesUseTheConfiguredTemplate(): void
    {
        $templates = new RecordingTemplates();
        (new CartResponsesFactory())(new ArrayContainer([
            TemplateRendererInterface::class => $templates,
            ResponseFactoryInterface::class  => new ResponseFactory(),
            CartOptions::class               => new CartOptions(template: 'app::basket'),
        ]))
            ->page(new PricedCart(Cart::empty(), [], Money::zero()));

        static::assertSame('app::basket', $templates->name);
    }

    #[Test]
    public function theSessionCartUsesTheConfiguredKey(): void
    {
        $session = new Session([]);
        $cart    = (new SessionCartFactory())(new ArrayContainer([
            CartOptions::class => new CartOptions(sessionKey: 'basket'),
        ]));
        $cart->write($session, Cart::empty()->add(7, 1));

        static::assertSame(['basket'], array_keys($session->toArray()));
    }
}
