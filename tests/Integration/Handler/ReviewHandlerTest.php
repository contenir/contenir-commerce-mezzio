<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Integration\Handler;

use Contenir\Commerce\Mezzio\Checkout\ReviewPage;
use Contenir\Commerce\Mezzio\Handler\CartHandler;
use Contenir\Commerce\Mezzio\Handler\CheckoutDetailsHandler;
use Contenir\Commerce\Mezzio\Handler\ReviewHandler;
use Contenir\Commerce\Mezzio\Tests\TestAsset\Shipping\CountryShipping;
use Contenir\Commerce\Mezzio\Tests\Trait\CheckoutApplicationTrait;
use Laminas\Escaper\Escaper;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function sprintf;
use function str_contains;

/**
 * The review step, over a real container and the default template.
 */
#[Group('integration')]
#[Group('handler')]
final class ReviewHandlerTest extends TestCase
{
    use CheckoutApplicationTrait;

    #[Test]
    public function aBuyerWhoHasGivenNoDetailsIsSentToTheDetailsStep(): void
    {
        $this->putInCart($this->insertVariant());
        $response = $this->handle(ReviewHandler::class);

        static::assertSame([303, '/checkout'], [$response->getStatusCode(), $response->getHeaderLine('Location')]);
    }

    #[Test]
    public function aBuyerWithAnEmptyCartIsSentToTheCart(): void
    {
        $this->giveDetails();
        $response = $this->handle(ReviewHandler::class);

        static::assertSame([303, '/cart'], [$response->getStatusCode(), $response->getHeaderLine('Location')]);
    }

    #[Test]
    public function aCartThatCannotBeShippedToTheCountryShowsTheProblem(): void
    {
        $this->putInCart($this->insertVariant(title: 'Swan Bay'));
        $this->giveDetails(['delivery_country' => 'US']);
        $response = $this->handle(ReviewHandler::class);
        $page     = (string) $response->getBody();

        static::assertSame(
            [422, 'noindex', true, true, true],
            [
                $response->getStatusCode(),
                $response->getHeaderLine('X-Robots-Tag'),
                str_contains($page, 'Sorry, we cannot deliver these items to the country you chose.'),
                str_contains($page, '<li>Swan Bay</li>'),
                str_contains($page, 'Change the delivery address'),
            ],
        );
    }

    #[Test]
    public function aCartWhoseEveryItemHasGoneSendsTheBuyerBackToTheCart(): void
    {
        $this->putInCart(99);
        $this->giveDetails();
        $response = $this->handle(ReviewHandler::class);

        static::assertSame(
            [303, '/cart', null],
            [
                $response->getStatusCode(),
                $response->getHeaderLine('Location'),
                $this->session->get('contenir_commerce_cart'),
            ],
        );
    }

    #[Test]
    public function aLineThatCanNoLongerBeBoughtSendsTheBuyerBackToTheCart(): void
    {
        $this->putInCart($this->insertVariant(stock: 1), 2);
        $this->giveDetails();
        $response = $this->handle(ReviewHandler::class);

        static::assertSame([303, '/cart'], [$response->getStatusCode(), $response->getHeaderLine('Location')]);
    }

    #[Test]
    public function aLineWhoseItemHasGoneIsDroppedFromTheSession(): void
    {
        $variant = $this->insertVariant();
        $this->putInCart($variant);
        $this->putInCart(99);
        $this->giveDetails();
        $response = $this->handle(ReviewHandler::class);

        static::assertSame(
            [200, [['variant' => $variant, 'quantity' => 1]]],
            [$response->getStatusCode(), $this->session->get('contenir_commerce_cart')],
        );
    }

    #[Test]
    public function anEmptyVoucherCodeTakesTheVoucherOff(): void
    {
        $this->putInCart($this->insertVariant());
        $this->giveDetails();
        $this->handle(ReviewHandler::class, 'POST', ['voucher_code' => 'SAVE10', 'csrf' => $this->csrfToken()]);
        $this->handle(ReviewHandler::class, 'POST', ['voucher_code' => '  ', 'csrf' => $this->csrfToken()]);

        static::assertNull($this->checkoutValue('voucher'));
    }

    #[Test]
    public function anExpiredFormIsSaidBeforeAVoucherCodeThatCannotBeUsed(): void
    {
        $this->putInCart($this->insertVariant());
        $this->giveDetails();
        $this->session->set('contenir_commerce_checkout', [
            ...((array) $this->session->get('contenir_commerce_checkout')),
            'voucher' => 'NOPE',
        ]);
        $page = (string) $this->handle(ReviewHandler::class, 'POST', ['csrf' => 'forged'])->getBody();

        static::assertSame(
            [true, false],
            [
                str_contains($page, (new Escaper())->escapeHtml(ReviewPage::EXPIRED)),
                str_contains($page, (new Escaper())->escapeHtml('Sorry, that code is not valid.')),
            ],
        );
    }

    #[Test]
    public function anExportIsShownFreeOfGst(): void
    {
        $this->putInCart($this->insertVariant(price: 9_000));
        $this->giveDetails(['delivery_country' => 'NZ']);
        $page = (string) $this->handle(ReviewHandler::class)->getBody();

        static::assertSame(
            [true, true, true],
            [
                str_contains($page, 'GST-free export</th>'),
                str_contains($page, '<td>$0.00</td>'),
                str_contains($page, '<td>$115.00</td>'),
            ],
        );
    }

    #[Test]
    public function aVoucherCodeEnteredOnTheCartIsShownOnTheReview(): void
    {
        $this->putInCart($this->insertVariant(price: 9_000));
        $this->insertVoucher('SAVE10', 1_000);
        $this->handle(CartHandler::class, 'POST', ['action' => 'voucher', 'voucher_code' => 'save10']);
        $this->handle(CheckoutDetailsHandler::class, 'POST', [...self::details(), 'csrf' => $this->csrfToken()]);
        $page = (string) $this->handle(ReviewHandler::class)->getBody();

        static::assertSame(
            [true, true, true],
            [
                str_contains($page, 'Discount (SAVE10)'),
                str_contains($page, '<td>-$10.00</td>'),
                str_contains($page, 'name="voucher_code" value="SAVE10"'),
            ],
        );
    }

    #[Test]
    public function aVoucherCodeIsKeptAndItsDiscountShown(): void
    {
        $this->putInCart($this->insertVariant(price: 9_000));
        $this->giveDetails();
        $this->insertVoucher('SAVE10', 1_000);
        $posted = $this->handle(
            ReviewHandler::class,
            'POST',
            ['voucher_code' => ' save10 ', 'csrf' => $this->csrfToken()],
        );
        $page = (string) $this->handle(ReviewHandler::class)->getBody();

        static::assertSame(
            [303, '/checkout/review', true, true, true],
            [
                $posted->getStatusCode(),
                $posted->getHeaderLine('Location'),
                str_contains($page, 'Discount (SAVE10)'),
                str_contains($page, '<td>-$10.00</td>'),
                str_contains($page, '<td>$95.00</td>'),
            ],
        );
    }

    #[Test]
    public function aVoucherCodeTakenOffOnTheCartIsGoneFromTheReview(): void
    {
        $this->putInCart($this->insertVariant(price: 9_000));
        $this->giveDetails();
        $this->insertVoucher('SAVE10', 1_000);
        $this->handle(ReviewHandler::class, 'POST', ['voucher_code' => 'SAVE10', 'csrf' => $this->csrfToken()]);
        $this->handle(CartHandler::class, 'POST', ['action' => 'voucher', 'voucher_code' => '']);

        static::assertStringNotContainsString('Discount (', (string) $this->handle(ReviewHandler::class)->getBody());
    }

    #[Test]
    public function aVoucherCodeThatCannotBeUsedIsForgottenAndTheReviewSaysWhy(): void
    {
        $this->putInCart($this->insertVariant(price: 9_000));
        $this->giveDetails();
        $this->handle(ReviewHandler::class, 'POST', ['voucher_code' => 'NOPE', 'csrf' => $this->csrfToken()]);
        $page = (string) $this->handle(ReviewHandler::class)->getBody();

        static::assertSame(
            [true, false, null],
            [
                str_contains($page, (new Escaper())->escapeHtml('Sorry, that code is not valid.')),
                str_contains($page, 'Discount ('),
                $this->checkoutValue('voucher'),
            ],
        );
    }

    #[Test]
    public function aVoucherCodeWithoutAValidCsrfTokenIsNotKept(): void
    {
        $this->putInCart($this->insertVariant());
        $this->giveDetails();
        $response = $this->handle(ReviewHandler::class, 'POST', ['voucher_code' => 'SAVE10', 'csrf' => 'forged']);

        static::assertSame(
            [400, true, null],
            [
                $response->getStatusCode(),
                str_contains((string) $response->getBody(), (new Escaper())->escapeHtml(ReviewPage::EXPIRED)),
                $this->checkoutValue('voucher'),
            ],
        );
    }

    #[Test]
    public function freeShippingIsShownAsFree(): void
    {
        $this->shipping = new CountryShipping(['AU' => 0]);
        $this->putInCart($this->insertVariant());
        $this->giveDetails();

        static::assertStringContainsString('<td>Free</td>', (string) $this->handle(ReviewHandler::class)->getBody());
    }

    #[Test]
    public function theReviewShowsTheCartPricedForTheDeliveryAddress(): void
    {
        $this->putInCart($this->insertVariant(
            title: 'Headland, Dawn',
            price: 9_000,
            stock: 5,
            label: 'A3',
        ), 2);
        $this->giveDetails();
        $response = $this->handle(ReviewHandler::class);
        $page     = (string) $response->getBody();

        static::assertSame(
            [200, 'noindex', 'no-store', true, true, true, true, true, true],
            [
                $response->getStatusCode(),
                $response->getHeaderLine('X-Robots-Tag'),
                $response->getHeaderLine('Cache-Control'),
                str_contains($page, '<span class="checkout__label">A3</span>'),
                str_contains($page, '<td>$15.00</td>'),
                str_contains($page, 'Includes GST</th>'),
                str_contains($page, '<td>$195.00</td>'),
                str_contains($page, sprintf('name="attempt" value="%s"', $this->paymentAttempt())),
                str_contains($page, sprintf('name="csrf" value="%s"', (string) $this->session->get('__csrf'))),
            ],
        );
    }

    #[Test]
    public function theStepsAreWhereTheConfigPutsThem(): void
    {
        $response = $this->handle(
            ReviewHandler::class,
            config: ['contenir_commerce_mezzio' => ['checkout' => ['cart_path' => '/shop/cart']]],
        );

        static::assertSame('/shop/cart', $response->getHeaderLine('Location'));
    }

    protected function setUp(): void
    {
        $this->setUpApplication();
    }
}
