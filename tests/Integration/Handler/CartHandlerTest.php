<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Integration\Handler;

use Contenir\Commerce\Cart\CartEditor;
use Contenir\Commerce\Cart\CartPricer;
use Contenir\Commerce\Cart\PricedCart;
use Contenir\Commerce\Clock\SystemClock;
use Contenir\Commerce\Mezzio\Cart\CartProblem;
use Contenir\Commerce\Mezzio\Cart\SessionCart;
use Contenir\Commerce\Mezzio\Handler\CartHandler;
use Contenir\Commerce\Mezzio\Handler\CartResponses;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Shipping\FreeShipping;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Template\RecordingTemplates;
use Contenir\Commerce\Mezzio\Tests\Trait\SqliteDatabaseTrait;
use Contenir\Commerce\Model\Repository\ItemRepository;
use Contenir\Commerce\Model\Repository\ItemVariantRepository;
use Contenir\Commerce\Model\Repository\VoucherRepository;
use Contenir\Commerce\Money\TaxRate;
use Contenir\Commerce\Order\OrderPricing;
use Contenir\Commerce\Tax\HomeCountryTaxRule;
use Contenir\Db\Model\Type\TypeRegistry;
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
 * The handler with contenir-commerce's cart editor and pricer over its repositories on in-memory SQLite, and
 * mezzio-session's session. Variant 1 costs $90.00 with 10 in stock, variant 2 $45.00 with 5, and variant 3 is of an
 * unlisted item; the session holds two of variant 1.
 */
#[Group('integration')]
#[Group('handler')]
final class CartHandlerTest extends TestCase
{
    use SqliteDatabaseTrait;

    private RecordingTemplates $templates;

    private Session $session;

    /**
     * @return array<string, array{array<string, string>, list<array{variant: int, quantity: int}>}>
     */
    public static function acceptedChanges(): array
    {
        return [
            'adding a variant' => [
                ['item_variant_id' => '2', 'quantity' => '1'],
                [['variant' => 1, 'quantity' => 2], ['variant' => 2, 'quantity' => 1]],
            ],
            'adding to a line' => [['item_variant_id' => '1', 'quantity' => '3'], [['variant' => 1, 'quantity' => 5]]],
            'updating a line'  => [
                ['action' => 'update', 'item_variant_id' => '1', 'quantity' => '4'],
                [['variant' => 1, 'quantity' => 4]],
            ],
            'removing a line'  => [['action' => 'remove', 'item_variant_id' => '1'], []],
        ];
    }

    /**
     * @return array<string, array{array<string, string>, int, CartProblem}>
     */
    public static function refusedChanges(): array
    {
        return [
            'an unreadable change' => [['item_variant_id' => 'one'], 400, CartProblem::Invalid],
            'past the stock'       => [['item_variant_id' => '2', 'quantity' => '6'], 422, CartProblem::NotEnoughStock],
            'an unlisted item'     => [['item_variant_id' => '3'], 422, CartProblem::Unavailable],
            'past the most'        => [['item_variant_id' => '1', 'quantity' => '98'], 422, CartProblem::TooMany],
        ];
    }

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

    /**
     * @param array<string, string>                            $body
     * @param list<array{variant: int, quantity: int}> $expected
     */
    #[Test]
    #[DataProvider('acceptedChanges')]
    public function aChangeIsKeptAndTheBuyerSentBackToTheCart(array $body, array $expected): void
    {
        $response = $this->handler()->handle(
            $this->request('POST', $body)->withUri(
                (new ServerRequest())->getUri()
                    ->withPath('/shop/cart')
                    ->withQuery('from=print'),
            ),
        );

        static::assertSame(
            [303, '/shop/cart', $expected, null],
            [
                $response->getStatusCode(),
                $response->getHeaderLine('Location'),
                $this->session->get('contenir_commerce_cart', []),
                $this->templates->name,
            ],
        );
    }

    /**
     * @param array<string, string> $body
     */
    #[Test]
    #[DataProvider('refusedChanges')]
    public function aRefusedChangeShowsTheCartAsItWasWithTheProblem(
        array $body,
        int $status,
        CartProblem $problem,
    ): void {
        $response = $this->handler()->handle($this->request('POST', $body));

        static::assertSame(
            [$status, $problem, 18_000, false],
            [
                $response->getStatusCode(),
                $this->renderedProblem(),
                $this->renderedCart()->totals->items->amount,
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
                $this->renderedCart()->totals->items->amount,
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
                ['variant' => 1, 'quantity' => 2],
            ],
        ]);

        $this->handler()->handle($this->request('GET'));

        static::assertSame([['variant' => 1, 'quantity' => 2]], $this->session->get('contenir_commerce_cart'));
    }

    protected function setUp(): void
    {
        $this->setUpDatabase();
        $this->insertVariant(
            title: 'Headland, Dawn',
            price: 9_000,
            stock: 10,
        );
        $this->insertVariant(
            title: 'Swan Bay',
            price: 4_500,
            stock: 5,
        );
        $this->insertVariant(
            title: 'Withdrawn',
            status: 'unlisted',
        );
        $this->templates = new RecordingTemplates();
        $this->session   = new Session(['contenir_commerce_cart' => [['variant' => 1, 'quantity' => 2]]]);
    }

    private function handler(): CartHandler
    {
        $items    = new ItemRepository($this->em);
        $variants = new ItemVariantRepository($this->em, $this->adapter, TypeRegistry::withDefaults());

        return new CartHandler(
            new SessionCart(),
            new CartEditor($items, $variants),
            new CartPricer(
                $items,
                $variants,
                new OrderPricing(new FreeShipping(), new HomeCountryTaxRule(TaxRate::gst()), new SystemClock()),
                new VoucherRepository($this->em, $this->adapter, TypeRegistry::withDefaults()),
            ),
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
