<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Integration;

use Contenir\Commerce\ConfigProvider as CommerceConfigProvider;
use Contenir\Commerce\Mezzio\ConfigProvider;
use Contenir\Commerce\Mezzio\Handler\CartHandler;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Template\LaminasViewTemplates;
use Contenir\Commerce\Mezzio\Tests\Trait\SqliteDatabaseTrait;
use Contenir\Db\Model\ConfigProvider as DbModelConfigProvider;
use Laminas\Diactoros\ResponseFactory;
use Laminas\Diactoros\ServerRequest;
use Laminas\ServiceManager\ServiceManager;
use Mezzio\Session\Session;
use Mezzio\Session\SessionInterface;
use Mezzio\Template\TemplateRendererInterface;
use PhpDb\Adapter\AdapterInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;

use function array_merge_recursive;
use function str_contains;

/**
 * The cart page as a site wires it: contenir-db-model's, contenir-commerce's and this package's config providers in a
 * real service manager over SQLite, and the default template rendered by laminas-view. Each request gets its own container and
 * entity manager, as under PHP-FPM; the session carries the cart between them.
 */
#[Group('integration')]
#[Group('handler')]
final class ApplicationTest extends TestCase
{
    use SqliteDatabaseTrait;

    private Session $session;

    #[Test]
    public function aBuyerAddsToTheCartAndSeesItPriced(): void
    {
        $print = $this->insertVariant(
            title: 'Headland & Dawn',
            price: 4_500,
            stock: 10,
            label: 'A3',
        );
        $original = $this->insertVariant(
            title: 'Untitled',
            price: 185_000,
        );
        $this->post(['item_variant_id' => (string) $print, 'quantity' => '2']);
        $this->post(['item_variant_id' => (string) $original]);

        $page = (string) $this->get()->getBody();

        static::assertStringContainsString('Headland &amp; Dawn', $page);
        static::assertStringContainsString('<span class="cart__label">A3</span>', $page);
        static::assertStringContainsString('<td>$90.00</td>', $page);
        static::assertStringContainsString('<td>$1,940.00</td>', $page);
        static::assertStringContainsString('name="quantity" min="0" value="2"', $page);
    }

    #[Test]
    public function aBuyerEntersAVoucherCodeAndSeesItsDiscount(): void
    {
        $print = $this->insertVariant(price: 4_500);
        $this->pdo->exec(
            "INSERT INTO commerce_voucher (code, discount_type, discount_value) VALUES ('SAVE10', 'amount', 1000)",
        );
        $this->post(['item_variant_id' => (string) $print]);
        $this->post(['action' => 'voucher', 'voucher_code' => 'save10']);

        $page = (string) $this->get()->getBody();

        static::assertSame(
            [true, true, true, true, true],
            [
                str_contains($page, 'Discount (SAVE10)</th>'),
                str_contains($page, '<td>-$10.00</td>'),
                str_contains($page, '<td>$35.00</td>'),
                str_contains($page, '<input type="hidden" name="voucher_code" value="">'),
                str_contains($page, 'name="voucher_code" value="SAVE10"'),
            ],
        );
    }

    #[Test]
    public function aBuyerTakesTheVoucherCodeOff(): void
    {
        $print = $this->insertVariant(price: 4_500);
        $this->pdo->exec(
            "INSERT INTO commerce_voucher (code, discount_type, discount_value) VALUES ('SAVE10', 'amount', 1000)",
        );
        $this->post(['item_variant_id' => (string) $print]);
        $this->post(['action' => 'voucher', 'voucher_code' => 'SAVE10']);
        $this->post(['action' => 'voucher', 'voucher_code' => '']);

        static::assertStringNotContainsString('Discount (', (string) $this->get()->getBody());
    }

    #[Test]
    public function aBuyerUpdatesAndRemovesLines(): void
    {
        $print = $this->insertVariant(
            price: 4_500,
            stock: 10,
        );
        $original = $this->insertVariant(
            title: 'Untitled',
            price: 185_000,
        );
        $this->post(['item_variant_id' => (string) $print]);
        $this->post(['item_variant_id' => (string) $original]);
        $this->post(['action' => 'update', 'item_variant_id' => (string) $print, 'quantity' => '3']);
        $this->post(['action' => 'remove', 'item_variant_id' => (string) $original]);

        static::assertSame(
            [['variant' => $print, 'quantity' => 3]],
            $this->session->get('contenir_commerce_cart'),
        );
    }

    #[Test]
    public function aLineThatCanNoLongerBeBoughtIsMarked(): void
    {
        $original = $this->insertVariant(stock: 1);
        $this->post(['item_variant_id' => (string) $original]);
        $this->pdo->exec("UPDATE item SET status = 'unlisted'");

        $page = (string) $this->get()->getBody();

        static::assertStringContainsString('cart__line--unavailable', $page);
        static::assertStringContainsString('<td>$0.00</td>', $page);
    }

    #[Test]
    public function anEmptyCartSaysSo(): void
    {
        static::assertStringContainsString('Your cart is empty.', (string) $this->get()->getBody());
    }

    #[Test]
    public function aRefusedChangeShowsTheProblem(): void
    {
        $original = $this->insertVariant(stock: 1);
        $response = $this->post(['item_variant_id' => (string) $original, 'quantity' => '2']);

        static::assertSame(422, $response->getStatusCode());
        static::assertStringContainsString('Sorry, there are not that many left.', (string) $response->getBody());
    }

    #[Test]
    public function aVoucherCodeThatCannotBeUsedIsSaidOnAnEmptyCart(): void
    {
        $this->post(['action' => 'voucher', 'voucher_code' => 'NOPE']);

        static::assertStringContainsString('Sorry, that code is not valid.', (string) $this->get()->getBody());
    }

    #[Test]
    public function aVoucherCodeThatCannotBeUsedIsSaidOnce(): void
    {
        $this->post(['item_variant_id' => (string) $this->insertVariant()]);
        $this->post(['action' => 'voucher', 'voucher_code' => 'NOPE']);

        static::assertSame(
            [true, false],
            [
                str_contains((string) $this->get()->getBody(), 'Sorry, that code is not valid.'),
                str_contains((string) $this->get()->getBody(), 'Sorry, that code is not valid.'),
            ],
        );
    }

    #[Test]
    public function theMostUnitsOfALineComeFromTheConfig(): void
    {
        $untracked = $this->insertVariant(stock: null);

        static::assertSame(
            [303, 422],
            [
                $this->post(['item_variant_id' => (string) $untracked, 'quantity' => '5'])->getStatusCode(),
                $this->post(['item_variant_id' => (string) $untracked, 'quantity' => '1'])->getStatusCode(),
            ],
        );
    }

    protected function setUp(): void
    {
        $this->setUpDatabase();
        $this->session = new Session([]);
    }

    private function get(): ResponseInterface
    {
        return $this->handler()->handle(
            (new ServerRequest(
                method: 'GET',
                uri: '/cart',
            ))->withAttribute(SessionInterface::class, $this->session),
        );
    }

    private function handler(): CartHandler
    {
        $provider     = new ConfigProvider();
        $dependencies = array_merge_recursive(
            (new DbModelConfigProvider())()['dependencies'],
            (new CommerceConfigProvider())()['dependencies'],
            $provider->getDependencies(),
        );
        $dependencies['services'] = [
            'config'                         => [
                ...(new DbModelConfigProvider())(),
                'contenir_commerce' => ['cart_max_quantity' => 5],
            ],
            AdapterInterface::class          => $this->adapter,
            ResponseFactoryInterface::class  => new ResponseFactory(),
            TemplateRendererInterface::class => new LaminasViewTemplates($provider->getTemplates()['paths']),
        ];
        $handler = (new ServiceManager($dependencies))->get(CartHandler::class);

        return $handler instanceof CartHandler ? $handler : static::fail('The container has no cart handler');
    }

    /**
     * @param array<string, string> $body
     */
    private function post(array $body): ResponseInterface
    {
        return $this->handler()->handle(
            (new ServerRequest(
                method: 'POST',
                uri: '/cart',
            ))->withParsedBody($body)
                ->withAttribute(SessionInterface::class, $this->session),
        );
    }
}
