<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Trait;

use Contenir\Commerce\ConfigProvider as CommerceConfigProvider;
use Contenir\Commerce\Mezzio\ConfigProvider;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Payment\FakeDirectChargeGateway;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Shipping\CountryShipping;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Template\LaminasViewTemplates;
use Contenir\Commerce\Payment\DirectChargeGatewayInterface;
use Contenir\Commerce\Shipping\ShippingRateInterface;
use Contenir\Db\Model\ConfigProvider as DbModelConfigProvider;
use Laminas\Diactoros\ResponseFactory;
use Laminas\Diactoros\ServerRequest;
use Laminas\ServiceManager\ServiceManager;
use Mezzio\Csrf\ConfigProvider as CsrfConfigProvider;
use Mezzio\Csrf\SessionCsrfGuard;
use Mezzio\Session\Session;
use Mezzio\Session\SessionInterface;
use Mezzio\Session\SessionMiddleware;
use Mezzio\Template\TemplateRendererInterface;
use PDO;
use PhpDb\Adapter\AdapterInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\RequestHandlerInterface;

use function array_merge_recursive;
use function is_array;

/**
 * The shop as a site wires it: contenir-db-model's, contenir-commerce's, mezzio-csrf's and this package's config
 * providers in a real service manager over SQLite, the default templates rendered by laminas-view, a direct-charge
 * gateway that is told what to do, and shipping to Australia and New Zealand. Each request gets its own container and
 * entity manager, as under PHP-FPM; the session carries the cart and the checkout between them. Call
 * setUpApplication() from setUp().
 */
trait CheckoutApplicationTrait
{
    use SqliteDatabaseTrait;

    private FakeDirectChargeGateway $gateway;

    private Session $session;

    private CountryShipping $shipping;

    /**
     * Valid details form fields, delivering in Australia.
     *
     * @return array<string, string>
     */
    private static function details(): array
    {
        return [
            'name'               => 'Sam Buyer',
            'email'              => 'sam@example.com',
            'phone'              => '0400 000 000',
            'delivery_address_1' => '1 Example Street',
            'delivery_suburb'    => 'Exampleton',
            'delivery_state'     => 'VIC',
            'delivery_postcode'  => '3000',
            'delivery_country'   => 'AU',
            'billing_same'       => '1',
        ];
    }

    /**
     * A value the session's checkout holds, such as "voucher".
     */
    private function checkoutValue(string $name): mixed
    {
        $checkout = $this->session->get('contenir_commerce_checkout');

        return is_array($checkout) ? $checkout[$name] ?? null : null;
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed> $services Services the site adds, such as an event dispatcher.
     */
    private function container(array $config = [], array $services = []): ServiceManager
    {
        $provider     = new ConfigProvider();
        $dependencies = array_merge_recursive(
            (new DbModelConfigProvider())()['dependencies'],
            (new CommerceConfigProvider())()['dependencies'],
            (new CsrfConfigProvider())()['dependencies'],
            $provider->getDependencies(),
        );
        $dependencies['services'] = [
            'config'                            => [...(new DbModelConfigProvider())(), ...$config],
            AdapterInterface::class             => $this->adapter,
            ResponseFactoryInterface::class     => new ResponseFactory(),
            TemplateRendererInterface::class    => new LaminasViewTemplates($provider->getTemplates()['paths']),
            DirectChargeGatewayInterface::class => $this->gateway,
            ShippingRateInterface::class        => $this->shipping,
            ...$services,
        ];

        return new ServiceManager($dependencies);
    }

    /**
     * A CSRF token the session will accept once.
     */
    private function csrfToken(): string
    {
        return (new SessionCsrfGuard($this->session))->generateToken();
    }

    /**
     * Stores the delivery details in the session, as the details step does.
     *
     * @param array<string, string> $fields
     */
    private function giveDetails(array $fields = []): void
    {
        $this->session->set('contenir_commerce_checkout', ['details' => [...self::details(), ...$fields]]);
    }

    /**
     * Handles a request with a fresh container.
     *
     * @param class-string<RequestHandlerInterface> $handler
     * @param array<string, string>                 $body
     * @param array<string, mixed>                  $config
     * @param array<string, mixed>                  $services
     */
    private function handle(
        string $handler,
        string $method = 'GET',
        array $body = [],
        array $config = [],
        array $services = [],
    ): ResponseInterface {
        $request = (new ServerRequest(
            method: $method,
            uri: '/checkout',
        ))->withParsedBody($body)
            ->withAttribute(SessionMiddleware::SESSION_ATTRIBUTE, $this->session)
            ->withAttribute(SessionInterface::class, $this->session);
        $service = $this->container($config, $services)->get($handler);

        return $service instanceof RequestHandlerInterface
            ? $service->handle($request)
            : static::fail("The container has no {$handler}");
    }

    /**
     * Stores a voucher for a fixed amount off, returning its code.
     */
    private function insertVoucher(string $code = 'SAVE10', int $amount = 1_000): string
    {
        $this->pdo
            ->prepare('INSERT INTO commerce_voucher (code, discount_type, discount_value) VALUES (?, ?, ?)')
            ->execute([$code, 'amount', $amount]);

        return $code;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function orders(): array
    {
        $statement = $this->pdo->query('SELECT * FROM commerce_order ORDER BY order_id');

        return false === $statement ? [] : $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * The attempt token the session's payment holds, or null.
     */
    private function paymentAttempt(): mixed
    {
        $payment = $this->session->get('contenir_commerce_payment');

        return is_array($payment) ? $payment['attempt'] ?? null : null;
    }

    /**
     * Puts a quantity of a variant in the session's cart.
     */
    private function putInCart(int $itemVariantId, int $quantity = 1): void
    {
        $cart = $this->session->get('contenir_commerce_cart');
        $this->session->set('contenir_commerce_cart', [
            ...(is_array($cart) ? $cart : []),
            ['variant' => $itemVariantId, 'quantity' => $quantity],
        ]);
    }

    private function setUpApplication(): void
    {
        $this->setUpDatabase();
        $this->session  = new Session([]);
        $this->gateway  = new FakeDirectChargeGateway();
        $this->shipping = new CountryShipping();
    }
}
