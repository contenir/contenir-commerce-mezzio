<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Integration\Handler;

use Contenir\Commerce\Mezzio\Cart\CartEditor;
use Contenir\Commerce\Mezzio\Cart\CartPricer;
use Contenir\Commerce\Mezzio\Cart\CartProblem;
use Contenir\Commerce\Mezzio\Cart\PricedCart;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Contenir\Commerce\Mezzio\Handler\CartHandler;
use Contenir\Commerce\Mezzio\Handler\CartResponses;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Catalogue\InMemoryCatalogue;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Factory\CatalogueFactory;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Template\RecordingTemplates;
use Laminas\Diactoros\ResponseFactory;
use Laminas\Diactoros\ServerRequest;
use Mezzio\Session\Exception\SessionNotInitializedException;
use Mezzio\Session\Session;
use Mezzio\Session\SessionInterface;
use Mezzio\Session\SessionMiddleware;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;

/**
 * The handler with its real collaborators (session storage, editor, pricer and responses) over an in-memory
 * catalogue and mezzio-session's session.
 */
#[Group('integration')]
#[Group('handler')]
final class CartHandlerTest extends TestCase
{
    private RecordingTemplates $templates;

    private Session $session;

    /**
     * @return array<string, array{string}>
     */
    public static function showingMethods(): array
    {
        return [
            'GET'  => ['GET'],
            'HEAD' => ['HEAD'],
        ];
    }

    #[Test]
    public function aChangeIsKeptAndTheBuyerSentBackToTheCart(): void
    {
        $response = $this->handler()->handle(
            $this->request('POST', ['item_variant_id' => '9', 'quantity' => '1'])->withUri(
                (new ServerRequest())->getUri()
                    ->withPath('/shop/cart')
                    ->withQuery('from=print'),
            ),
        );

        static::assertSame(
            [303, '/shop/cart', [['variant' => 7, 'quantity' => 2], ['variant' => 9, 'quantity' => 1]], null],
            [
                $response->getStatusCode(),
                $response->getHeaderLine('Location'),
                $this->session->get('contenir_commerce_cart'),
                $this->templates->name,
            ],
        );
    }

    #[Test]
    public function aRefusedChangeShowsTheCartAsItWasWithTheProblem(): void
    {
        $response = $this->handler()->handle($this->request('POST', ['item_variant_id' => '9', 'quantity' => '6']));

        static::assertSame(
            [422, CartProblem::NotEnoughStock, 18_000, false],
            [
                $response->getStatusCode(),
                $this->renderedProblem(),
                $this->renderedCart()->subtotal->amount,
                $this->session->hasChanged(),
            ],
        );
    }

    #[Test]
    public function itFindsTheSessionUnderTheMiddlewaresOtherAttribute(): void
    {
        $request = (new ServerRequest(method: 'GET'))->withAttribute(
            SessionMiddleware::SESSION_ATTRIBUTE,
            $this->session,
        );

        static::assertSame(200, $this->handler()->handle($request)->getStatusCode());
    }

    #[Test]
    public function itNeedsTheSessionMiddleware(): void
    {
        $this->expectException(SessionNotInitializedException::class);

        $this->handler()->handle(new ServerRequest(method: 'GET'));
    }

    #[Test]
    #[DataProvider('showingMethods')]
    public function itShowsTheCartToAnyRequestButAPost(string $method): void
    {
        $response = $this->handler()->handle($this->request($method));

        static::assertSame(
            [200, 'text/html; charset=utf-8', '<p>the cart</p>', 'contenir-commerce::cart', 18_000, null, false],
            [
                $response->getStatusCode(),
                $response->getHeaderLine('Content-Type'),
                (string) $response->getBody(),
                $this->templates->name,
                $this->renderedCart()->subtotal->amount,
                $this->renderedProblem(),
                $this->session->hasChanged(),
            ],
        );
    }

    #[Test]
    public function linesWhoseVariantIsGoneAreDroppedFromTheSession(): void
    {
        $this->session = new Session([
            'contenir_commerce_cart' => [
                ['variant' => 404, 'quantity' => 1],
                ['variant' => 7, 'quantity' => 2],
            ],
        ]);

        $this->handler()->handle($this->request('GET'));

        static::assertSame([['variant' => 7, 'quantity' => 2]], $this->session->get('contenir_commerce_cart'));
    }

    protected function setUp(): void
    {
        $this->templates = new RecordingTemplates();
        $this->session   = new Session(['contenir_commerce_cart' => [['variant' => 7, 'quantity' => 2]]]);
    }

    private function handler(): CartHandler
    {
        $catalogue = new InMemoryCatalogue(
            CatalogueFactory::entry(7, price: 9_000, stock: 10),
            CatalogueFactory::entry(9, price: 4_500, stock: 5),
        );

        return new CartHandler(
            new SessionCart(),
            new CartEditor($catalogue),
            new CartPricer($catalogue),
            new CartResponses($this->templates, new ResponseFactory()),
        );
    }

    private function renderedCart(): PricedCart
    {
        $params = (array) $this->templates->params;

        return $params['cart'] instanceof PricedCart ? $params['cart'] : static::fail('No cart was rendered');
    }

    private function renderedProblem(): mixed
    {
        return ((array) $this->templates->params)['problem'] ?? null;
    }

    /**
     * @param array<string, string> $body
     */
    private function request(string $method, array $body = []): ServerRequestInterface
    {
        return (new ServerRequest(
            method: $method,
            uri: '/cart',
        ))->withParsedBody($body)
            ->withAttribute(SessionInterface::class, $this->session);
    }
}
