<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Integration\Handler;

use Contenir\Commerce\Mezzio\Handler\CheckoutDetailsHandler;
use Contenir\Commerce\Mezzio\Handler\PlaceOrderHandler;
use Contenir\Commerce\Mezzio\Handler\ReviewHandler;
use Contenir\Commerce\Mezzio\Handler\ThankYouHandler;
use Contenir\Commerce\Mezzio\Tests\Trait\CheckoutApplicationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function str_contains;

/**
 * The thank-you page, and the whole checkout that leads to it, over a real container and the default templates.
 */
#[Group('integration')]
#[Group('handler')]
final class ThankYouHandlerTest extends TestCase
{
    use CheckoutApplicationTrait;

    #[Test]
    public function aBuyerChecksOutAndIsThankedForTheirOrder(): void
    {
        $this->putInCart($this->insertVariant(
            title: 'Headland, Dawn',
            price: 9_000,
            stock: 2,
            label: 'A3',
        ));
        $this->handle(CheckoutDetailsHandler::class);
        $this->handle(CheckoutDetailsHandler::class, 'POST', [...self::details(), 'csrf' => $this->csrf()]);
        $this->handle(ReviewHandler::class);
        $this->handle(PlaceOrderHandler::class, 'POST', [
            'card_name'         => 'S Buyer',
            'card_number'       => '4111111111111111',
            'card_expiry_month' => '1',
            'card_expiry_year'  => '2099',
            'card_cvn'          => '123',
            'attempt'           => (string) $this->paymentAttempt(),
            'csrf'              => $this->csrf(),
        ]);
        $response = $this->handle(ThankYouHandler::class);
        $page     = (string) $response->getBody();
        $orderRef = (string) $this->orders()[0]['order_ref'];

        static::assertSame(
            [200, 'noindex', true, true, true, true],
            [
                $response->getStatusCode(),
                $response->getHeaderLine('X-Robots-Tag'),
                str_contains($page, "<strong>{$orderRef}</strong>"),
                str_contains($page, 'Headland, Dawn'),
                str_contains($page, '<span class="checkout__label">A3</span>'),
                str_contains($page, '<td>$105.00</td>'),
            ],
        );
    }

    #[Test]
    public function aBuyerWithNoPaidOrderIsSentToTheCart(): void
    {
        $response = $this->handle(ThankYouHandler::class);

        static::assertSame([303, '/cart'], [$response->getStatusCode(), $response->getHeaderLine('Location')]);
    }

    #[Test]
    public function anOrderThatIsNoLongerStoredIsNotShown(): void
    {
        $this->session->set('contenir_commerce_payment', ['completed' => 'a', 'order' => 'ORD-2026-0001']);
        $response = $this->handle(ThankYouHandler::class);

        static::assertSame([303, '/cart'], [$response->getStatusCode(), $response->getHeaderLine('Location')]);
    }

    protected function setUp(): void
    {
        $this->setUpApplication();
    }

    /**
     * The token the last page rendered put in its forms.
     */
    private function csrf(): string
    {
        return (string) $this->session->get('__csrf');
    }
}
